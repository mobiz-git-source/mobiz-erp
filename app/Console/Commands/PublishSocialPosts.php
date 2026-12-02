<?php

namespace App\Console\Commands;

use App\Services\SocialPublisher;
use Illuminate\Console\Command;

/**
 * Publishes scheduled social posts (project management). Run every minute:
 *   * * * * * cd /var/www/erp && php artisan pm:social-publish >> /dev/null 2>&1
 */
class PublishSocialPosts extends Command
{
    protected $signature = 'pm:social-publish {--limit=30} {--stats : also refresh likes / comments}';
    protected $description = 'Publish due social posts, continue Instagram videos in processing, refresh stats and remove used uploads';

    public function handle(): int
    {
        \Illuminate\Support\Facades\Cache::put('pm-social-cron', now()->toDateTimeString(), 180);   // pages stop doing the work themselves
        [$done, $failed, $waiting] = SocialPublisher::runDue((int) $this->option('limit'));
        $stats = 0;
        // stats every 30 minutes (or on request); uploads cleanup at the same time
        if ($this->option('stats') || (int) now()->format('i') % 30 === 0) {
            $stats = SocialPublisher::refreshStats();
            SocialPublisher::purgeMedia();
        }
        if ($done || $failed || $waiting || $stats) {
            $this->line("published {$done}, failed {$failed}, processing {$waiting}, stats {$stats}");
        }
        return self::SUCCESS;
    }
}
