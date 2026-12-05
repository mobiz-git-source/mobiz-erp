<?php

namespace App\Http\Controllers;

use App\Models\ClientLink;
use App\Models\Quotation;
use App\Models\QuotationAuditLog;
use App\Models\QuotationResponse;
use App\Models\QuotationSend;
use App\Models\Store;
use App\Services\TrademarkRenewal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * (2026-12-05) The proposal reaches the client and comes back:
 *  - send(): email the proposal PDF from the quotation, with the client's status link; an invisible image records
 *    when the email is opened (open());
 *  - on the client's status page (no login) the client opens the proposal (pdf()) and accepts or declines it
 *    (answer()): the quotation's client answer is set, the history records who and from where, the team is notified.
 */
class ClientProposalController extends Controller
{
    private const OPEN_STATUS = 'Approved - internal';

    public function send(Request $request, $id)
    {
        $sid = (int) Auth::user()->store_id;
        $q = Quotation::with(['customer', 'contactPerson'])->where('store_id', $sid)->findOrFail($id);
        if ($q->status !== self::OPEN_STATUS) return back()->with('error', 'Only an approved quotation can be sent to the client.');
        $v = $request->validate(['to' => 'required|string|max:500', 'cc' => 'nullable|string|max:500', 'subject' => 'required|string|max:255', 'message' => 'nullable|string|max:5000']);
        $split = fn ($s) => collect(preg_split('/[\s,;]+/', (string) $s))->map(fn ($e) => trim($e))->filter()->unique()->values();
        $to = $split($v['to']); $cc = $split($v['cc'] ?? '');
        $bad = $to->merge($cc)->reject(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
        if (!$to->count() || $bad->count()) return back()->with('error', 'Check the email address(es): ' . ($bad->implode(', ') ?: 'none given'));
        try {
            [$mailer, $ms] = TrademarkRenewal::mailer($sid);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        $store = Store::find($sid);
        $company = $store->invoice_company_name ?: ($store->name ?? '');
        $link = ClientLink::forCustomer($sid, (int) $q->customer_id, (int) Auth::id());
        if (!$link->active) { $link->active = true; $link->save(); }
        $send = QuotationSend::create(['store_id' => $sid, 'quotation_id' => $q->id, 'token' => Str::random(40), 'sent_to' => $to->merge($cc)->implode(', '),
            'subject' => $v['subject'], 'user_id' => (int) Auth::id()]);
        $pdf = app(MobizErpController::class)->quotation_proposalPdf($q)->output();
        $data = ['q' => $q, 'company' => $company, 'store' => $store, 'body' => $v['message'] ?? '', 'link' => $link->url() . '#q' . $q->id,
                 'pixel' => route('proposal.open', $send->token), 'sender' => Auth::user()];
        try {
            Mail::mailer($mailer)->send('emails.proposal', $data, function ($m) use ($to, $cc, $v, $ms, $company, $pdf, $q) {
                $m->to($to->all())->subject($v['subject'])->from($ms->from_address, $ms->from_name ?: $company);
                if ($cc->count()) $m->cc($cc->all());
                if (Auth::user()->email) $m->replyTo(Auth::user()->email, Auth::user()->name);
                $m->attachData($pdf, 'Proposal_' . $q->quotation_no . '.pdf', ['mime' => 'application/pdf']);
            });
        } catch (\Throwable $e) {
            $send->delete();
            return back()->with('error', 'The email could not be sent: ' . $e->getMessage());
        }
        $old = $q->customer_status;
        if (in_array($old, [null, '', 'Not Sent'], true)) { $q->customer_status = 'Sent'; $q->save(); }
        QuotationAuditLog::create(['quotation_id' => $q->id, 'user_id' => Auth::id(), 'store_id' => $sid, 'field_name' => 'Proposal emailed',
            'old_value' => $old, 'new_value' => 'Sent to ' . $send->sent_to]);
        return back()->with('success', 'Proposal emailed to ' . $send->sent_to . '. You will see here when it is opened and when the client answers.');
    }

    /** the invisible image in the email: counts the opens */
    public function open($token)
    {
        if (preg_match('/^[A-Za-z0-9]{40}$/', (string) $token)) {
            $s = QuotationSend::where('token', $token)->first();
            if ($s) {
                $s->open_count = (int) $s->open_count + 1; $s->last_opened_at = now();
                if (!$s->first_opened_at) $s->first_opened_at = now();
                $s->save();
            }
        }
        return response(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 200,
            ['Content-Type' => 'image/gif', 'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']);
    }

    private function linkQuote($token, $qid): array
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', (string) $token), 404);
        $l = ClientLink::where('token', $token)->where('active', 1)->firstOrFail();
        $q = Quotation::where('store_id', $l->store_id)->where('customer_id', $l->customer_id)->findOrFail($qid);
        abort_unless(in_array($q->status, [self::OPEN_STATUS], true), 404);
        return [$l, $q];
    }

    public function pdf($token, $qid)
    {
        [, $q] = $this->linkQuote($token, $qid);
        return app(MobizErpController::class)->quotation_proposalPdf($q)->stream('Proposal_' . $q->quotation_no . '.pdf');
    }

    public function answer(Request $request, $token, $qid)
    {
        [$l, $q] = $this->linkQuote($token, $qid);
        $v = $request->validate(['decision' => 'required|in:accept,decline', 'name' => 'required|string|min:2|max:150', 'note' => 'nullable|string|max:2000',
            'agree' => 'accepted_if:decision,accept'], ['agree.accepted_if' => 'Tick the box to accept the proposal and its terms.']);
        if (in_array($q->customer_status, ['Approved', 'Rejected'], true)) {
            return redirect()->to(url('client/' . $token) . '#q' . $q->id)->with('client_msg', 'This proposal was already answered.');
        }
        $accept = $v['decision'] === 'accept';
        DB::transaction(function () use ($q, $v, $l, $accept, $request) {
            QuotationResponse::create(['store_id' => $q->store_id, 'quotation_id' => $q->id, 'customer_id' => $l->customer_id, 'decision' => $accept ? 'accepted' : 'declined',
                'name' => trim($v['name']), 'note' => $v['note'] ?? null, 'ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 250, ''), 'created_at' => now()]);
            $old = $q->customer_status;
            $q->customer_status = $accept ? 'Approved' : 'Rejected';
            $q->save();
            QuotationAuditLog::create(['quotation_id' => $q->id, 'user_id' => $q->user_id, 'store_id' => $q->store_id, 'field_name' => 'Client answer (online)',
                'old_value' => $old, 'new_value' => ($accept ? 'Accepted' : 'Declined') . ' by ' . trim($v['name']) . ($v['note'] ?? null ? ' - ' . $v['note'] : '') . ' (IP ' . $request->ip() . ')']);
        });
        try {
            \App\Services\NotificationService::create([
                'user_id' => $q->user_id, 'type' => $accept ? 'quotation_client_accepted' : 'quotation_client_declined',
                'title' => $accept ? 'Client accepted the proposal' : 'Client declined the proposal',
                'message' => 'Quotation ' . $q->quotation_no . ' was ' . ($accept ? 'accepted' : 'declined') . ' online by ' . trim($v['name']) . '.' . ($accept ? ' Create the job when ready.' : ''),
                'data' => ['quotation_id' => $q->id, 'quotation_no' => $q->quotation_no, 'navigation' => ['type' => 'quotation', 'id' => $q->id, 'route' => 'quotations.edit']],
                'related_id' => $q->id, 'related_type' => 'Quotation', 'store_id' => $q->store_id,
            ]);
        } catch (\Throwable $e) { \Log::warning('Proposal answer notification failed: ' . $e->getMessage()); }
        return redirect()->to(url('client/' . $token) . '#q' . $q->id)
            ->with('client_msg', $accept ? 'Thank you, the proposal is accepted. We will be in touch to start the work.' : 'Thank you for letting us know.');
    }
}
