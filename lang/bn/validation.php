<?php

// বাংলা ভাষায় ভ্যালিডেশন (ফর্ম যাচাই) এরর বার্তা
// :attribute জায়গায় নিচের 'attributes' তালিকার নামটা বসে।

return [
    'required' => ':attribute দিতে হবে।',
    'string' => ':attribute অবশ্যই লেখা হতে হবে।',
    'email' => ':attribute একটি সঠিক ইমেইল ঠিকানা হতে হবে।',
    'url' => ':attribute একটি সঠিক ঠিকানা (লিংক) হতে হবে।',
    'unique' => 'এই :attribute আগেই ব্যবহার করা হয়েছে।',
    'confirmed' => ':attribute দুই ঘরে মিলছে না।',
    'in' => 'বাছাই করা :attribute সঠিক নয়।',
    'regex' => ':attribute-এর ধরন সঠিক নয়।',
    'image' => ':attribute অবশ্যই একটি ছবি হতে হবে।',
    'mimes' => ':attribute অবশ্যই :values ধরনের ফাইল হতে হবে।',
    'uploaded' => ':attribute আপলোড করা যায়নি।',
    'boolean' => ':attribute হ্যাঁ বা না হতে হবে।',

    'max' => [
        'string' => ':attribute সর্বোচ্চ :max অক্ষরের হতে পারবে।',
        'file' => ':attribute সর্বোচ্চ :max কিলোবাইটের হতে পারবে।',
        'numeric' => ':attribute :max-এর বেশি হতে পারবে না।',
    ],
    'min' => [
        'string' => ':attribute কমপক্ষে :min অক্ষরের হতে হবে।',
        'file' => ':attribute কমপক্ষে :min কিলোবাইটের হতে হবে।',
        'numeric' => ':attribute কমপক্ষে :min হতে হবে।',
    ],

        'password' => [
        'letters' => ':attribute-এ অন্তত একটি অক্ষর (letter) থাকতে হবে।',
        'numbers' => ':attribute-এ অন্তত একটি সংখ্যা থাকতে হবে।',
        'mixed' => ':attribute-এ অন্তত একটি বড় ও একটি ছোট হাতের অক্ষর থাকতে হবে।',
        'symbols' => ':attribute-এ অন্তত একটি চিহ্ন (যেমন @ বা #) থাকতে হবে।',
        'uncompromised' => 'এই :attribute আগে ডেটা ফাঁসে এসেছে। অন্য একটি দিন।',
    ],

    'attributes' => [
        'name' => 'নাম',
        'email' => 'ইমেইল',
        'password' => 'পাসওয়ার্ড',
        'password_confirmation' => 'পাসওয়ার্ড নিশ্চিতকরণ',
        'url' => 'সাইটের ঠিকানা',
        'feed_url' => 'ফিডের ঠিকানা',
        'district' => 'জেলা',
        'logo' => 'লোগো',
        'icon' => 'আইকন',
        'design' => 'ডিজাইন',
        'card_photo_tag' => 'ছবির ট্যাগ',
        'caption_mode' => 'ক্যাপশনের ধরন',
        'caption_template' => 'ক্যাপশনের ছাঁচ',
        'hashtags' => 'হ্যাশট্যাগ',
        'telegram_token' => 'টেলিগ্রাম বট টোকেন',
        'telegram_chat' => 'টেলিগ্রাম চ্যানেল',
        'page_id' => 'ফেসবুক পেজ',
        'module' => 'সিস্টেম',
    ],
];
