<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReconciliationDiscrepancyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $results, public string $note = '', public array $slow = [], public int $slowMore = 0)
    {
    }

    public function build()
    {
        $storeCount = count($this->results);
        $slowCount = count($this->slow);
        $subject = $storeCount
            ? "⚠ Reconciliation Mismatch Detected — {$storeCount} store(s) affected" . ($slowCount ? " · {$slowCount} slow page(s)" : '')
            : ($slowCount ? "Slow pages in the last hour — {$slowCount} page(s)" : 'Reconciliation alert: test');

        return $this
            ->subject($subject)
            ->view('emails.reconciliation-discrepancy')
            ->with(['results' => $this->results, 'note' => $this->note, 'slow' => $this->slow, 'slowMore' => $this->slowMore]);
    }
}
