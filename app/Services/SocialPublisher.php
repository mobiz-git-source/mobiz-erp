<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Social publishing for project management (2026-11-10).
 *
 * Publishes pm_social_posts to the client's connected accounts:
 *   Facebook Page — text / link, photo, several photos, video
 *   Instagram (business / creator, linked to a Page) — image, carousel, reel, story
 * Runs from `php artisan pm:social-publish` (cron, every minute) and from the
 * "Publish now" button. Instagram videos are processed by Meta first: the
 * container is created, the target waits in "processing", and a later run
 * publishes it when Meta reports FINISHED.
 *
 * Media must be reachable by Meta over HTTPS. Uploaded files are served by a
 * signed, expiring URL (route pm.social.media) and deleted a day after the
 * post is out — the agency's own server stays the place where files live.
 */
class SocialPublisher
{
    private const G = 'https://graph.facebook.com/';
    private const MAX_ATTEMPTS = 3;

    /** publish everything due; returns [done, failed, waiting] counts */
    public static function runDue(int $limit = 20, ?int $storeId = null): array
    {
        $lock = Cache::lock('pm-social-run' . ($storeId ? '-' . $storeId : ''), 300);
        if (!$lock->get()) return [0, 0, 0];
        $out = [0, 0, 0];
        try {
            $targets = DB::table('pm_social_targets AS t')
                ->join('pm_social_posts AS p', 'p.id', '=', 't.post_id')
                ->whereIn('p.status', ['scheduled', 'publishing'])
                ->where('p.scheduled_at', '<=', now())
                ->whereIn('t.status', ['pending', 'processing'])
                ->where(fn ($q) => $q->whereNull('t.next_try_at')->orWhere('t.next_try_at', '<=', now()))
                ->when($storeId, fn ($q) => $q->where('p.store_id', $storeId))
                ->orderBy('p.scheduled_at')->limit($limit)
                ->get(['t.id']);
            foreach ($targets as $t) {
                $r = self::publishTarget((int) $t->id);
                $out[$r === 'published' ? 0 : ($r === 'failed' ? 1 : 2)]++;
            }
        } finally {
            $lock->release();
        }
        return $out;
    }

    /** publish (or continue publishing) one target; returns its new status */
    public static function publishTarget(int $targetId): string
    {
        $t = DB::table('pm_social_targets')->find($targetId);
        if (!$t || in_array($t->status, ['published', 'cancelled'], true)) return $t->status ?? 'missing';
        $post = DB::table('pm_social_posts')->find($t->post_id);
        $acc = DB::table('pm_social_accounts')->find($t->account_id);
        DB::table('pm_social_posts')->where('id', $post->id)->where('status', 'scheduled')->update(['status' => 'publishing', 'updated_at' => now()]);

        try {
            if (!$acc || $acc->status === 'disconnected') throw new \Exception('The account is no longer connected.');
            $token = self::token($acc);
            if (!$token) throw new \Exception('No access token for this account — reconnect it.');
            $media = self::media($post);

            [$state, $data] = $acc->platform === 'instagram'
                ? self::instagram($t, $acc, $post, $media, $token)
                : self::facebook($acc, $post, $media, $token);

            if ($state === 'processing') {
                DB::table('pm_social_targets')->where('id', $t->id)->update([
                    'status' => 'processing', 'container_id' => $data['container_id'], 'error' => null,
                    'next_try_at' => now()->addMinute(), 'updated_at' => now(),
                ]);
            } else {
                DB::table('pm_social_targets')->where('id', $t->id)->update([
                    'status' => 'published', 'external_id' => $data['id'], 'permalink' => $data['permalink'] ?? null,
                    'error' => null, 'published_at' => now(), 'next_try_at' => null, 'updated_at' => now(),
                ]);
                if ($acc->status === 'error') DB::table('pm_social_accounts')->where('id', $acc->id)->update(['status' => 'active', 'last_error' => null]);
            }
        } catch (\Throwable $e) {
            $attempts = (int) $t->attempts + 1;
            $final = $attempts >= self::MAX_ATTEMPTS || self::isPermanent($e->getMessage());
            DB::table('pm_social_targets')->where('id', $t->id)->update([
                'status' => $final ? 'failed' : 'pending', 'attempts' => $attempts, 'container_id' => $final ? null : $t->container_id,
                'error' => \Illuminate\Support\Str::limit($e->getMessage(), 1000),
                'next_try_at' => $final ? null : now()->addMinutes(5 * $attempts), 'updated_at' => now(),
            ]);
            if (self::isAuthError($e->getMessage()) && $acc) {
                DB::table('pm_social_accounts')->where('id', $acc->id)->update(['status' => 'error', 'last_error' => \Illuminate\Support\Str::limit($e->getMessage(), 500)]);
            }
            Log::error('Social publish failed (target ' . $t->id . '): ' . $e->getMessage());
        }
        self::finishPost((int) $post->id);
        return (string) DB::table('pm_social_targets')->where('id', $t->id)->value('status');
    }

    /** post status from its targets */
    public static function finishPost(int $postId): void
    {
        $s = DB::table('pm_social_targets')->where('post_id', $postId)->where('status', '<>', 'cancelled')->pluck('status');
        if ($s->isEmpty()) return;
        $status = $s->every(fn ($x) => $x === 'published') ? 'published'
            : ($s->contains(fn ($x) => in_array($x, ['pending', 'processing'], true)) ? 'publishing'
            : ($s->contains('published') ? 'partly' : 'failed'));
        $post = DB::table('pm_social_posts')->find($postId);
        DB::table('pm_social_posts')->where('id', $postId)->whereNotIn('status', ['cancelled', 'draft'])->update(['status' => $status, 'updated_at' => now()]);
        // first time it is fully out: note it on the deliverable's history
        if ($post && $post->deliverable_id && in_array($status, ['published', 'partly'], true) && !in_array($post->status, ['published', 'partly'], true)) {
            $links = DB::table('pm_social_targets AS t')->join('pm_social_accounts AS a', 'a.id', '=', 't.account_id')
                ->where('t.post_id', $postId)->where('t.status', 'published')->get(['a.platform', 'a.name', 't.permalink'])
                ->map(fn ($r) => ucfirst($r->platform) . ' (' . $r->name . ')' . ($r->permalink ? ': ' . $r->permalink : ''))->implode("\n");
            DB::table('pm_stage_log')->insert([
                'store_id' => $post->store_id, 'deliverable_id' => $post->deliverable_id, 'action' => 'posted',
                'note' => 'Published' . ($status === 'partly' ? ' (some accounts failed)' : '') . ":\n" . $links, 'created_at' => now(),
            ]);
        }
    }

    // ------------------------------------------------------------------
    // FACEBOOK PAGE
    // ------------------------------------------------------------------
    private static function facebook($acc, $post, array $media, string $token): array
    {
        $page = $acc->external_id;
        $caption = (string) $post->caption;
        $images = array_values(array_filter($media, fn ($m) => $m['type'] === 'image'));
        $videos = array_values(array_filter($media, fn ($m) => $m['type'] === 'video'));

        if ($videos) {   // one video (reel / feed video)
            $r = self::call('post', $page . '/videos', ['file_url' => $videos[0]['public_url'], 'description' => $caption], $token, 300);
            return ['done', ['id' => $r['id'], 'permalink' => 'https://www.facebook.com/' . $page . '/videos/' . $r['id']]];
        }
        if (count($images) === 1) {
            $r = self::call('post', $page . '/photos', ['url' => $images[0]['public_url'], 'caption' => $caption, 'published' => 'true'], $token, 120);
            $id = $r['post_id'] ?? $r['id'];
        } elseif (count($images) > 1) {   // several photos in one post
            $attached = [];
            foreach ($images as $img) {
                $r = self::call('post', $page . '/photos', ['url' => $img['public_url'], 'published' => 'false'], $token, 120);
                $attached[] = json_encode(['media_fbid' => $r['id']]);
            }
            $params = ['message' => $caption];
            foreach ($attached as $i => $a) $params["attached_media[$i]"] = $a;
            $r = self::call('post', $page . '/feed', $params, $token);
            $id = $r['id'];
        } else {   // text / link
            $params = ['message' => $caption];
            if ($post->link_url) $params['link'] = $post->link_url;
            $r = self::call('post', $page . '/feed', $params, $token);
            $id = $r['id'];
        }
        $perma = null;
        try { $perma = self::call('get', $id, ['fields' => 'permalink_url'], $token)['permalink_url'] ?? null; } catch (\Throwable $e) {}
        return ['done', ['id' => $id, 'permalink' => $perma ?: 'https://www.facebook.com/' . $id]];
    }

    // ------------------------------------------------------------------
    // INSTAGRAM (content publishing API)
    // ------------------------------------------------------------------
    private static function instagram($t, $acc, $post, array $media, string $token): array
    {
        $ig = $acc->external_id;
        $container = $t->container_id;

        if (!$container) {
            if (!$media) throw new \Exception('Instagram needs at least one image or video.');
            $caption = (string) $post->caption;
            if ($post->post_type === 'story') {
                $m = $media[0];
                $container = self::call('post', $ig . '/media', ['media_type' => 'STORIES', ($m['type'] === 'video' ? 'video_url' : 'image_url') => $m['public_url']], $token)['id'];
            } elseif (count($media) > 1) {   // carousel (2–10 items)
                $children = [];
                foreach (array_slice($media, 0, 10) as $m) {
                    $children[] = self::call('post', $ig . '/media', $m['type'] === 'video'
                        ? ['media_type' => 'VIDEO', 'video_url' => $m['public_url'], 'is_carousel_item' => 'true']
                        : ['image_url' => $m['public_url'], 'is_carousel_item' => 'true'], $token)['id'];
                }
                $container = self::call('post', $ig . '/media', ['media_type' => 'CAROUSEL', 'children' => implode(',', $children), 'caption' => $caption], $token)['id'];
            } elseif ($media[0]['type'] === 'video') {
                $container = self::call('post', $ig . '/media', ['media_type' => 'REELS', 'video_url' => $media[0]['public_url'], 'caption' => $caption, 'share_to_feed' => 'true'], $token)['id'];
            } else {
                $container = self::call('post', $ig . '/media', ['image_url' => $media[0]['public_url'], 'caption' => $caption], $token)['id'];
            }
        }

        $st = self::call('get', $container, ['fields' => 'status_code,status'], $token);
        $code = $st['status_code'] ?? 'FINISHED';
        if ($code === 'ERROR' || $code === 'EXPIRED') throw new \Exception('Instagram could not process the media: ' . ($st['status'] ?? $code));
        if ($code !== 'FINISHED' && $code !== 'PUBLISHED') return ['processing', ['container_id' => $container]];

        $id = self::call('post', $ig . '/media_publish', ['creation_id' => $container], $token)['id'];
        $perma = null;
        try { $perma = self::call('get', $id, ['fields' => 'permalink'], $token)['permalink'] ?? null; } catch (\Throwable $e) {}
        return ['done', ['id' => $id, 'permalink' => $perma]];
    }

    // ------------------------------------------------------------------
    // STATS — likes / comments / shares for posts of the last N days
    // ------------------------------------------------------------------
    public static function refreshStats(int $days = 30, int $limit = 100): int
    {
        $rows = DB::table('pm_social_targets AS t')->join('pm_social_accounts AS a', 'a.id', '=', 't.account_id')
            ->where('t.status', 'published')->where('t.published_at', '>=', now()->subDays((int) ($days)))
            ->where(fn ($q) => $q->whereNull('t.stats_at')->orWhere('t.stats_at', '<=', now()->subHours(6)))
            ->orderBy('t.stats_at')->limit($limit)->get(['t.*', 'a.platform', 'a.access_token', 'a.id AS acc_id']);
        $n = 0;
        foreach ($rows as $r) {
            $token = self::decrypt($r->access_token);
            if (!$token || !$r->external_id) continue;
            try {
                if ($r->platform === 'instagram') {
                    $d = self::call('get', $r->external_id, ['fields' => 'like_count,comments_count'], $token);
                    $upd = ['likes' => $d['like_count'] ?? null, 'comments' => $d['comments_count'] ?? null];
                } else {
                    $d = self::call('get', $r->external_id, ['fields' => 'reactions.summary(total_count).limit(0),comments.summary(total_count).limit(0),shares'], $token);
                    $upd = ['likes' => $d['reactions']['summary']['total_count'] ?? null, 'comments' => $d['comments']['summary']['total_count'] ?? null, 'shares' => $d['shares']['count'] ?? 0];
                }
                DB::table('pm_social_targets')->where('id', $r->id)->update($upd + ['stats_at' => now()]);
                $n++;
            } catch (\Throwable $e) {
                DB::table('pm_social_targets')->where('id', $r->id)->update(['stats_at' => now()]);   // try again later, no log spam
            }
        }
        return $n;
    }

    /** delete uploaded files of posts that are out (1 day) or dead (failed / cancelled for 14 days) */
    public static function purgeMedia(): int
    {
        $posts = DB::table('pm_social_posts')->whereNull('media_purged_at')
            ->where(fn ($q) => $q->where(fn ($x) => $x->whereIn('status', ['published'])->where('updated_at', '<=', now()->subDay()))
                                 ->orWhere(fn ($x) => $x->whereIn('status', ['failed', 'cancelled', 'partly'])->where('updated_at', '<=', now()->subDays(14))))
            ->limit(200)->get(['id', 'store_id']);
        foreach ($posts as $p) {
            Storage::disk('local')->deleteDirectory('social/' . $p->store_id . '/' . $p->id);
            DB::table('pm_social_posts')->where('id', $p->id)->update(['media_purged_at' => now()]);
        }
        return $posts->count();
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------
    /** media list with a public_url Meta can fetch */
    public static function media($post): array
    {
        $list = json_decode((string) $post->media, true) ?: [];
        return array_values(array_map(function ($m) use ($post) {
            $m['public_url'] = !empty($m['url']) ? $m['url'] : URL::temporarySignedRoute('pm.social.media', now()->addDays(2), ['post' => $post->id, 'name' => $m['name']]);
            return $m;
        }, $list));
    }

    public static function token($acc): ?string
    {
        return self::decrypt($acc->access_token);
    }

    public static function decrypt($v): ?string
    {
        if (empty($v)) return null;
        try { return Crypt::decryptString($v); } catch (\Throwable $e) { return null; }
    }

    /** Graph API call; throws with Meta's own message */
    public static function call(string $method, string $path, array $params, string $token, int $timeout = 60): array
    {
        $req = Http::timeout($timeout)->asForm();
        $params['access_token'] = $token;
        $res = $method === 'get' ? $req->get(self::G . ltrim($path, '/'), $params) : $req->post(self::G . ltrim($path, '/'), $params);
        $json = $res->json() ?: [];
        if ($res->failed() || isset($json['error'])) {
            $e = $json['error'] ?? [];
            throw new \Exception(trim(($e['error_user_msg'] ?? $e['message'] ?? ('HTTP ' . $res->status())) . (isset($e['code']) ? ' [code ' . $e['code'] . (isset($e['error_subcode']) ? '/' . $e['error_subcode'] : '') . ']' : '')));
        }
        return $json;
    }

    private static function isAuthError(string $m): bool
    {
        return (bool) preg_match('/\[code (190|102|10|200)\b|access token|permission/i', $m);
    }

    private static function isPermanent(string $m): bool
    {
        // bad media / format / permission problems will not fix themselves on retry
        return (bool) preg_match('/\[code (100|190|10|200|36003|2207\d*)\b|aspect ratio|not supported|invalid parameter|permission/i', $m);
    }
}
