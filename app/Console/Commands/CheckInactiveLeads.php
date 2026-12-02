<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LeadReminder;use 
Carbon\Carbon;
use App\Models\Lead;

class CheckInactiveLeads extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
     protected $signature = 'check:inactive-leads';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check leads without activity for 7 days and send notifications';

   public function handle()
{
    $sevenDaysAgo = Carbon::now()->subDays(7);

    // Get leads with NO activity in last 7 days
    $leads = Lead::whereDoesntHave('activities', function ($query) use ($sevenDaysAgo) {
        $query->where('activity_date', '>=', $sevenDaysAgo);
    })->get();
foreach ($leads as $lead) {

    $exists = LeadReminder::where('lead_id', $lead->id)
        ->whereDate('created_at', now()->toDateString())
        ->exists();

    if (!$exists) {
        LeadReminder::create([
            'lead_id' => $lead->id,
            'title' => 'Lead Reminder',
            'message' => "No activity for '{$lead->name}' in 7 days",
            'user_id' => $lead->assigned_to ?? $lead->user_id,
            'store_id' => $lead->store_id,
        ]);
    }

    }

    return 0;
}
}
