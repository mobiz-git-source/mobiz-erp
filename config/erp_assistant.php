<?php

// (2026-11-17) in-app help assistant (MobizErpController@assistant_ask, App\Services\ErpAssistant)
return [
    // Google AI Studio key (free tier). Without it the assistant still answers from the help guide.
    'gemini_key'   => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-flash-latest'),
    // Mobiz support WhatsApp number, digits with country code (e.g. 9715XXXXXXXX)
    'support_whatsapp' => env('MOBIZ_SUPPORT_WHATSAPP', ''),
    // questions per user per hour (protects the free quota)
    'per_hour' => (int) env('ERP_ASSISTANT_PER_HOUR', 30),
];
