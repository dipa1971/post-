<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenceReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_day_reminder_is_sent_once(): void
    {
        $site = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->addHours(60)]);

        $this->artisan('licences:remind')->assertSuccessful();

        $site->refresh();
        $this->assertNotNull($site->reminded_3d_at);
        $this->assertNull($site->reminded_1d_at);
        $this->assertSame(1, ActivityLog::where('site_id', $site->id)->where('level', 'warn')->count());

        // দ্বিতীয়বার চালালে আর পাঠাবে না
        $this->artisan('licences:remind')->assertSuccessful();
        $this->assertSame(1, ActivityLog::where('site_id', $site->id)->where('level', 'warn')->count());
    }

    public function test_one_day_reminder_is_sent_after_the_three_day_one(): void
    {
        $site = $this->makeSite($this->makeUser(), [
            'trial_ends_at' => now()->addHours(12),
            'reminded_3d_at' => now()->subDays(2),
        ]);

        $this->artisan('licences:remind')->assertSuccessful();

        $this->assertNotNull($site->fresh()->reminded_1d_at);
    }

    public function test_no_reminder_when_more_than_three_days_left(): void
    {
        $site = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->addDays(10)]);

        $this->artisan('licences:remind')->assertSuccessful();

        $this->assertNull($site->fresh()->reminded_3d_at);
        $this->assertSame(0, ActivityLog::count());
    }

    public function test_no_reminder_for_expired_or_suspended_sites(): void
    {
        $expired = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->subHour()]);
        $suspended = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->addHours(10), 'status' => 'suspended']);

        $this->artisan('licences:remind')->assertSuccessful();

        $this->assertNull($expired->fresh()->reminded_3d_at);
        $this->assertNull($suspended->fresh()->reminded_1d_at);
    }

    public function test_renewing_a_licence_resets_the_reminders(): void
    {
        $admin = $this->makeUser('admin');
        $site = $this->makeSite($this->makeUser(), [
            'trial_ends_at' => now()->addHours(10),
            'reminded_3d_at' => now()->subDay(),
            'reminded_1d_at' => now(),
        ]);

        $this->actingAs($admin)->post("/admin/sites/{$site->id}/licence", ['days' => 30]);

        $site->refresh();
        $this->assertNull($site->reminded_3d_at);
        $this->assertNull($site->reminded_1d_at);
    }
}
