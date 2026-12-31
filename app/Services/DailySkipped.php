<?php

namespace App\Services;

// আজকের জন্য পোস্ট বাদ দেওয়ার কারণ (যেমন জেলা দেওয়া নেই)। এতে আর রিট্রাই হয় না।
class DailySkipped extends \RuntimeException
{
}
