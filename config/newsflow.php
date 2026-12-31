<?php

return [
    // কার্ড বানানোর পদ্ধতি: 'chrome' (Chrome লাগে) অথবা 'imagick' (shared hosting-এ চলে)
    'renderer' => env('CARD_RENDERER', 'chrome'),
    'chrome_path' => env('CHROME_PATH', ''),
    'chrome_no_sandbox' => env('CHROME_NO_SANDBOX', false),
    'allow_private_urls' => env('FEED_ALLOW_PRIVATE', false),

    // ফিড/ছবির URL-এ শুধু এই পোর্টগুলো চলবে (কমা দিয়ে লিখুন)
    'allowed_ports' => array_map('intval', explode(',', (string) env('NF_ALLOWED_PORTS', '80,443'))),

    // প্রতি ইউজারের সর্বোচ্চ সাইট (০ দিলে সীমা নেই; অ্যাডমিনের জন্য সীমা নেই)
    'max_sites_per_user' => (int) env('NF_MAX_SITES', 5),

    // অস্থায়ী (temp mail) ইমেইল ডোমেইন। নতুন পেলে এখানে যোগ করুন
    'blocked_email_domains' => [
        'mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com', 'temp-mail.org',
        'yopmail.com', 'trashmail.com', 'sharklasers.com', 'getnada.com', 'dispostable.com', 'maildrop.cc',
    ],
    'card_width' => 1080,
    'card_height' => 1200,
    'daily_height' => 1350,
    'max_new_per_check' => 1,
    'connector_same_host' => env('CONNECTOR_SAME_HOST', true),

    // ব্যর্থ পোস্ট আবার চেষ্টার বিরতি (সেকেন্ডে): ১ মিনিট, ৫ মিনিট, ১৫ মিনিট
    'retry_delays' => [60, 300, 900],

    'facebook' => [
        'app_id' => env('FB_APP_ID'),
        'config_id' => env('FB_CONFIG_ID'),
        'app_secret' => env('FB_APP_SECRET'),
        'graph_version' => env('FB_GRAPH_VERSION', 'v25.0'),
        // `pages_manage_posts`-এর সঙ্গে `pages_read_engagement` ও `pages_show_list` একসাথে লাগে
        // আর কমেন্ট করতে লাগে `pages_manage_engagement`
        'scopes' => [
            'pages_show_list',
            'pages_read_engagement',
            'pages_manage_posts',
            'pages_manage_engagement',
        ],
    ],

     'weather_key' => env('WEATHER_API_KEY', ''),   // Open-Meteo-র paid key (খালি থাকলে ফ্রি সার্ভার)
     'default_font' => 'solaimanlipi',
     'fonts' => [
        'solaimanlipi' => ['label' => 'SolaimanLipi', 'file' => 'SolaimanLipi.ttf'],
        'noto_sans' => ['label' => 'Noto Sans Bengali', 'file' => 'noto-sans-bengali.ttf'],
        'noto_serif' => ['label' => 'Noto Serif Bengali (serif)', 'file' => 'noto-serif-bengali.ttf'],
        'anek' => ['label' => 'Anek Bangla', 'file' => 'anek-bangla.ttf'],
        'baloo' => ['label' => 'Baloo Da 2 (rounded)', 'file' => 'baloo-da-2.ttf'],
    ],

    // Imagick রেন্ডারারের জন্য আলাদা Bold ও Regular ফন্ট (variable ফন্টে Imagick weight বাছতে পারে না)
    // কত দিনের পুরনো কার্ড নিজে থেকে মুছবে; ০ মানে বন্ধ
    'cleanup_days' => (int) env('NF_CLEANUP_DAYS', 0),

    'imagick_fonts' => [
        'solaimanlipi' => ['bold' => 'SolaimanLipi.ttf', 'regular' => 'SolaimanLipi.ttf'],
        'noto_sans' => ['bold' => 'noto-sans-bengali-bold.ttf', 'regular' => 'noto-sans-bengali-regular.ttf'],
        'noto_serif' => ['bold' => 'noto-serif-bengali-bold.ttf', 'regular' => 'noto-serif-bengali-regular.ttf'],
    ],

    'contact_email' => env('NF_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS', '')),
];
