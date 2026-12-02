<?php

// (2026-11-22) Enquiries from the public website (www.mobiz.ae) -> POST /website-lead
return [
    // who gets the email for each enquiry (comma-separated)
    'lead_email' => env('WEBSITE_LEAD_EMAIL', 'info@mobiz.ae'),
    // the company (store) in this ERP whose CRM > Leads receives the enquiries; empty = email + website_leads only
    'lead_store_id' => env('WEBSITE_LEAD_STORE_ID'),
    // the user the lead is created by / assigned to in that company (empty = the company's shop admin)
    'lead_user_id' => env('WEBSITE_LEAD_USER_ID'),
];
