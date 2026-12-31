<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\License;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TrialLicenceTest extends TestCase
{
    use RefreshDatabase;

    // ---------- ট্রায়াল ----------

    public function test_new_site_gets_a_seven_day_trial(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/sites', ['name' => 'Daily Test', 'url' => 'https://dailytest.example'])
            ->assertRedirect();

        $site = $user->sites()->first();

        $this->assertNotNull($site);
        $this->assertSame(7, $site->trialDaysLeft());
        $this->assertTrue($site->isUsable());
        $this->assertFalse($site->hasLicence());
    }

    public function test_changing_the_web_address_does_not_start_a_new_trial(): void
    {
        $user = $this->makeUser();
        $site = $this->makeSite($user, ['trial_ends_at' => now()->addDay()]);
        $before = $site->trial_ends_at->timestamp;

        $this->actingAs($user)->put("/sites/{$site->id}/settings", [
            'name' => $site->name,
            'url' => 'https://brand-new-address.example',
        ])->assertRedirect();

        $site->refresh();

        $this->assertSame('https://brand-new-address.example', $site->url);
        $this->assertSame($before, $site->trial_ends_at->timestamp);
    }

    public function test_deleting_and_re_adding_a_site_does_not_give_a_second_trial(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->post('/sites', ['name' => 'A', 'url' => 'https://again.example']);
        $first = $user->sites()->first();

        // ট্রায়াল শেষ হয়ে গেছে ধরে নিই, তারপর সাইট মুছে আবার যোগ করি
        DB::table('trial_claims')->update(['trial_ends_at' => now()->subDay()]);
        $this->delete("/sites/{$first->id}");

        $this->post('/sites', ['name' => 'A', 'url' => 'https://again.example']);
        $second = $user->sites()->first();

        $this->assertNotNull($second);
        $this->assertFalse($second->isUsable());
        $this->assertSame(0, $second->trialDaysLeft());
    }

    public function test_another_user_cannot_claim_a_trial_for_a_used_domain(): void
    {
        $first = $this->makeUser();
        $this->actingAs($first)->post('/sites', ['name' => 'A', 'url' => 'https://shared-domain.example']);
        $site = $first->sites()->first();
        $this->delete("/sites/{$site->id}");

        $second = $this->makeUser();
        $this->actingAs($second)->post('/sites', ['name' => 'B', 'url' => 'https://www.shared-domain.example']);

        $this->assertFalse($second->sites()->first()->isUsable());
    }

    public function test_an_email_gets_only_one_trial(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->post('/sites', ['name' => 'One', 'url' => 'https://one-site.example']);
        $this->post('/sites', ['name' => 'Two', 'url' => 'https://two-site.example']);

        $this->assertTrue($user->sites()->where('name', 'One')->first()->isUsable());
        $this->assertFalse($user->sites()->where('name', 'Two')->first()->isUsable());
    }

    // ---------- মেয়াদ শেষ ----------

    public function test_expired_site_is_not_usable_and_connector_gets_402(): void
    {
        Queue::fake();
        $site = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->subHour()]);

        $this->assertFalse($site->isUsable());

        $this->signedPost($site, '/api/v1/articles', ['url' => 'https://' . $site->domain() . '/n/1', 'title' => 't'])
            ->assertStatus(402);

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_suspended_site_is_not_usable_even_with_time_left(): void
    {
        $site = $this->makeSite($this->makeUser(), ['status' => 'suspended']);

        $this->assertFalse($site->isUsable());
    }

    public function test_expiry_keeps_the_customer_data(): void
    {
        $site = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->subDay()]);

        $this->assertFalse($site->isUsable());
        $this->assertDatabaseHas('sites', ['id' => $site->id]);
    }

    // ---------- লাইসেন্স ----------

    public function test_admin_issues_a_licence_to_an_expired_site(): void
    {
        $admin = $this->makeUser('admin');
        $site = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->subDays(2)]);

        $this->actingAs($admin)->post("/admin/sites/{$site->id}/licence", [
            'days' => 30,
            'payment_note' => 'bKash TRX123',
        ])->assertRedirect();

        $site->refresh();

        $this->assertTrue($site->hasLicence());
        $this->assertTrue($site->isUsable());
        $this->assertSame(30, $site->trialDaysLeft());

        $license = License::first();
        $this->assertMatchesRegularExpression('/^NF-[A-Z0-9]{4}(-[A-Z0-9]{4}){3}$/', $license->license_key);
        $this->assertSame('bKash TRX123', $license->payment_note);
        $this->assertSame($admin->id, $license->issued_by);
    }

    public function test_extending_adds_days_after_the_current_end(): void
    {
        $admin = $this->makeUser('admin');
        $site = $this->makeSite($this->makeUser(), ['trial_ends_at' => now()->addDays(3)]);

        $this->actingAs($admin)->post("/admin/sites/{$site->id}/licence", ['days' => 30]);

        // ৩ দিন বাকি + ৩০ দিন = প্রায় ৩৩ দিন
        $this->assertSame(33, $site->fresh()->trialDaysLeft());
    }

    public function test_licence_issue_writes_an_audit_log_row(): void
    {
        $admin = $this->makeUser('admin');
        $site = $this->makeSite($this->makeUser());

        $this->actingAs($admin)->post("/admin/sites/{$site->id}/licence", ['days' => 10, 'payment_note' => 'Nagad 9']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'licence_issued',
            'site_id' => $site->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_licence_form_validates_days(): void
    {
        $admin = $this->makeUser('admin');
        $site = $this->makeSite($this->makeUser());

        $this->actingAs($admin)->post("/admin/sites/{$site->id}/licence", ['days' => 0])->assertSessionHasErrors('days');
        $this->actingAs($admin)->post("/admin/sites/{$site->id}/licence", ['days' => 99999])->assertSessionHasErrors('days');
        $this->assertDatabaseCount('licenses', 0);
    }

    public function test_suspend_and_activate_toggle_and_are_audited(): void
    {
        $admin = $this->makeUser('admin');
        $site = $this->makeSite($this->makeUser());

        $this->actingAs($admin)->post("/admin/sites/{$site->id}/toggle");
        $this->assertSame('suspended', $site->fresh()->status);
        $this->assertFalse($site->fresh()->isUsable());

        $this->post("/admin/sites/{$site->id}/toggle");
        $this->assertSame('active', $site->fresh()->status);

        $this->assertSame(1, AuditLog::where('action', 'site_suspended')->count());
        $this->assertSame(1, AuditLog::where('action', 'site_activated')->count());
    }
}
