<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function privacy()
    {
        $bn = app()->getLocale() === 'bn';
        $mail = (string) config('newsflow.contact_email');

        $sections = $bn ? [
            ['আমরা কারা', "NewsFlow একটি ওয়েব সেবা। এটি গ্রাহকের প্রকাশিত খবর থেকে সোশ্যাল কার্ড বানিয়ে গ্রাহকের ফেসবুক পেজ ও টেলিগ্রাম চ্যানেলে পোস্ট করে। যোগাযোগ: {$mail}"],
            ['আমরা কী তথ্য সংগ্রহ করি', [
                'অ্যাকাউন্টের তথ্য: নাম, ইমেইল ও পাসওয়ার্ড (পাসওয়ার্ড এনক্রিপ্টেড হ্যাশ আকারে থাকে)।',
                'সাইটের তথ্য: সাইটের নাম, ঠিকানা, ফিড ঠিকানা, জেলা, লোগো ও আইকন।',
                'ফেসবুক পেজের নাম, পেজ আইডি ও পেজ অ্যাক্সেস টোকেন; টেলিগ্রাম বট টোকেন ও চ্যানেলের নাম। টোকেনগুলো এনক্রিপ্ট করে রাখা হয়।',
                'গ্রাহকের ফিড থেকে নেওয়া খবরের শিরোনাম, লিংক, সারসংক্ষেপ ও ছবি, তৈরি হওয়া কার্ড এবং কার্যকলাপের লগ।',
            ]],
            ['ফেসবুকের অনুমতি', [
                'আমরা কখনো আপনার ফেসবুক পাসওয়ার্ড চাই না। সংযোগ হয় ফেসবুকের নিজস্ব লগইনের মাধ্যমে।',
                'pages_show_list: আপনার পরিচালিত পেজগুলোর তালিকা দেখিয়ে একটি বাছাই করতে দেওয়ার জন্য।',
                'pages_manage_posts: বাছাই করা পেজে কার্ডের ছবি পোস্ট করার জন্য।',
                'pages_manage_engagement: পোস্টের প্রথম কমেন্টে খবরের লিংক বসানোর জন্য।',
                'pages_read_engagement: পেজে পোস্ট করার জন্য ফেসবুক এই অনুমতিটিও একসাথে চায়।',
                'আমরা আপনার ব্যক্তিগত প্রোফাইলের তথ্য বা পেজের মেসেজ পড়ি না।',
            ]],
            ['তথ্য কীভাবে ব্যবহার করি', 'তথ্য শুধু সেবা চালানোর জন্য ব্যবহার হয়: খবর শনাক্ত করা, কার্ড বানানো, পোস্ট করা, মেয়াদের বার্তা পাঠানো ও নিরাপত্তা রক্ষা। আমরা তথ্য বিক্রি করি না।'],
            ['তথ্য কার সাথে ভাগ হয়', 'কার্ড প্রকাশের জন্য ফেসবুক ও টেলিগ্রামের API-তে তথ্য পাঠানো হয়। আবহাওয়ার কার্ডের জন্য আবহাওয়া সেবাদাতাকে (Open-Meteo) শুধু জেলার অক্ষাংশ-দ্রাঘিমাংশ পাঠানো হয়, কোনো ব্যক্তিগত তথ্য নয়। এর বাইরে আইনি বাধ্যবাধকতা ছাড়া কারও সাথে তথ্য ভাগ করা হয় না।'],
            ['নিরাপত্তা', 'টোকেন ডাটাবেসে এনক্রিপ্টেড থাকে, সংযোগ HTTPS-এ চলে, প্যানেলে লগইন ছাড়া ঢোকা যায় না, আর অপারেটরের প্রতিটি কাজ লগ হয়।'],
            ['তথ্য সংরক্ষণ ও মুছে ফেলা', [
                'আপনি যেকোনো সময় প্যানেলের "সংযোগ" পাতা থেকে ফেসবুক সংযোগ বিচ্ছিন্ন করতে পারেন।',
                'তথ্য মুছতে: লগইন করে "আমার অ্যাকাউন্ট" পাতায় গিয়ে "অ্যাকাউন্ট মুছে ফেলুন" চাপুন। এতে আপনার সাইট, টোকেন, কার্ড, খবরের রেকর্ড ও লগ স্থায়ীভাবে মুছে যায়। লগইন করতে না পারলে {$mail} ঠিকানায় অনুরোধ পাঠান।',
                'একমাত্র ব্যতিক্রম: বিনামূল্যের ট্রায়াল যেন বারবার নেওয়া না যায়, তাই ইমেইল ও ডোমেইনের একটি একমুখী হ্যাশ (SHA-256) রাখা হয়, যা থেকে আসল ইমেইল বা ডোমেইন ফেরত পাওয়া যায় না।',
                'ফেসবুকের দিক থেকেও অ্যাপের অনুমতি সরাতে চাইলে ফেসবুক সেটিংসের "Business Integrations" থেকে NewsFlow সরিয়ে দিন।',
            ]],
            ['পরিবর্তন', 'এই নীতি বদলালে এই পাতায় নতুন তারিখসহ প্রকাশ করা হবে।'],
        ] : [
            ['Who we are', "NewsFlow is a web service that turns published news articles into social cards and posts them to its customers' Facebook Pages and Telegram channels. Contact: {$mail}"],
            ['Information we collect', [
                'Account data: name, email and password (stored only as an encrypted hash).',
                'Site data: site name, address, feed address, district, logo and icon.',
                'Facebook Page name, Page ID and Page access token; Telegram bot token and channel name. Tokens are stored encrypted.',
                "Article titles, links, excerpts and images read from the customer's feed, the cards we create, and activity logs.",
            ]],
            ['Facebook permissions', [
                'We never ask for your Facebook password. Connection happens through the official Facebook login.',
                'pages_show_list: to list the Pages you manage so you can choose one.',
                'pages_manage_posts: to publish the card image to the Page you chose.',
                'pages_manage_engagement: to add the article link as the first comment on the post.',
                'pages_read_engagement: Facebook requires this together with the permissions above to publish to a Page.',
                'We do not read your personal profile data or your Page messages.',
            ]],
            ['How we use information', 'Only to run the service: detecting articles, creating cards, posting, sending licence notices and keeping the platform secure. We do not sell your data.'],
            ['Who we share it with', 'Cards and captions are sent to the Facebook and Telegram APIs to be published. For weather cards, only the latitude and longitude of the chosen district are sent to the weather provider (Open-Meteo), never personal data. We share nothing else unless the law requires it.'],
            ['Security', 'Tokens are encrypted in the database, connections use HTTPS, the panel requires login, and every operator action is logged.'],
            ['Retention and deletion', [
                'You can disconnect Facebook at any time from the Connections page.',
                'To delete your data: sign in, open "My account" and choose "Delete my account". This permanently removes your sites, tokens, cards, article records and logs. If you cannot sign in, email us at ' . $mail . '.',
                'One exception: to stop the free trial from being claimed repeatedly, we keep a one-way hash (SHA-256) of the email and domain. The original email or domain cannot be recovered from it.',
                'To remove the app on the Facebook side too, delete NewsFlow under "Business Integrations" in your Facebook settings.',
            ]],
            ['Changes', 'If we change this policy, the new version will be published here with a new date.'],
        ];

        return view('pages.legal', ['title' => __('Privacy Policy'), 'sections' => $sections]);
    }

    public function terms()
    {
        $bn = app()->getLocale() === 'bn';

        $sections = $bn ? [
            ['সেবা', 'NewsFlow আপনার সাইটের নতুন খবর শনাক্ত করে কার্ড বানায় এবং আপনার ফেসবুক পেজ ও টেলিগ্রাম চ্যানেলে পোস্ট করে।'],
            ['ট্রায়াল ও লাইসেন্স', [
                'প্রতিটি নতুন সাইট ৭ দিনের বিনামূল্যের ট্রায়াল পায়। একই ইমেইল বা একই ওয়েবসাইট ডোমেইন একবারই ট্রায়াল পায়।',
                'পেমেন্ট যাচাইয়ের পর অপারেটর প্রতিটি সাইটের জন্য আলাদা লাইসেন্স দেন। একটি লাইসেন্স একটি সাইটের জন্য।',
                'মেয়াদ শেষ হলে কার্ড তৈরি ও পোস্ট বন্ধ হয়, কিন্তু আপনার তথ্য সংরক্ষিত থাকে।',
            ]],
            ['আপনার দায়িত্ব', [
                'যে সাইট, পেজ ও চ্যানেল যুক্ত করবেন, সেগুলোর ওপর আপনার বৈধ অধিকার থাকতে হবে।',
                'পোস্ট করা খবর, ছবি ও ক্যাপশনের দায় আপনার। আপনি কপিরাইট, প্রযোজ্য আইন এবং ফেসবুক ও টেলিগ্রামের নীতি মেনে চলবেন।',
                'আপনার অ্যাকাউন্টের পাসওয়ার্ড ও সাইটের গোপন কী নিরাপদ রাখবেন।',
            ]],
            ['নিষিদ্ধ ব্যবহার', 'বেআইনি, বিভ্রান্তিকর, ঘৃণা বা সহিংসতা ছড়ানো কনটেন্ট প্রচার, অন্যের পেজ বা সাইট অনুমতি ছাড়া যুক্ত করা, এবং সেবাকে অতিরিক্ত চাপ দেওয়া বা বিঘ্নিত করা নিষিদ্ধ। লঙ্ঘন হলে আমরা সাইট স্থগিত করতে পারি।'],
            ['তৃতীয় পক্ষের সেবা', 'পোস্টিং ফেসবুক ও টেলিগ্রামের ওপর নির্ভর করে। তাদের নীতি, অনুমোদন বা API বদলালে সেবা সাময়িক ব্যাহত হতে পারে।'],
            ['দায়ের সীমা', 'সেবা "যেমন আছে" ভিত্তিতে দেওয়া হয়। অবিচ্ছিন্ন বা ত্রুটিহীন চলার নিশ্চয়তা নেই। আইনে অনুমোদিত সীমার মধ্যে, পরোক্ষ ক্ষতির দায় আমরা নিই না।'],
            ['সমাপ্তি', 'আপনি যেকোনো সময় অ্যাকাউন্ট মুছতে পারেন। শর্ত ভাঙলে আমরা সেবা বন্ধ করতে পারি।'],
            ['পরিবর্তন ও প্রযোজ্য আইন', 'শর্ত বদলালে এই পাতায় প্রকাশ করা হবে। এই শর্ত বাংলাদেশের আইন অনুযায়ী পরিচালিত হবে।'],
        ] : [
            ['The service', 'NewsFlow detects new articles on your site, creates cards and posts them to your Facebook Page and Telegram channel.'],
            ['Trial and licence', [
                'Every new site gets a 7-day free trial. Each email and each website domain can claim a trial once.',
                'After payment is verified, an operator issues a separate licence for each site. One licence covers one site.',
                'When access expires, card creation and posting stop, but your data is kept.',
            ]],
            ['Your responsibilities', [
                'You must have the right to connect the sites, Pages and channels you add.',
                "You are responsible for the articles, images and captions that are posted. You must follow copyright law, applicable law, and Facebook's and Telegram's policies.",
                'Keep your password and site secret key safe.',
            ]],
            ['Prohibited use', 'Promoting illegal, misleading, hateful or violent content; connecting Pages or sites without permission; and overloading or disrupting the service are not allowed. We may suspend a site that breaks these terms.'],
            ['Third-party services', 'Posting depends on Facebook and Telegram. Changes to their policies, approvals or APIs can interrupt the service temporarily.'],
            ['Limitation of liability', 'The service is provided "as is" without a guarantee of uninterrupted or error-free operation. To the extent the law allows, we are not liable for indirect losses.'],
            ['Termination', 'You may delete your account at any time. We may stop the service if these terms are broken.'],
            ['Changes and governing law', 'Changes to these terms will be published on this page. These terms are governed by the laws of Bangladesh.'],
        ];

        return view('pages.legal', ['title' => __('Terms of Use'), 'sections' => $sections]);
    }
}
