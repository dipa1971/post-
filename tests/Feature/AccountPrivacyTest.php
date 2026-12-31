<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AccountPurger;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountPrivacyTest extends TestCase
{
    use RefreshDatabase;

    // ---------- পাসওয়ার্ড রিসেট ----------

    public function test_reset_link_is_sent_for_a_registered_email(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('ok');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_message_and_no_mail(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('ok');

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = $this->makeUser();

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_reset_fails_with_a_bad_token(): void
    {
        $user = $this->makeUser();

        $this->post('/reset-password', [
            'token' => 'bad-token',
            'email' => $user->email,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_short_password_is_refused_on_reset(): void
    {
        $user = $this->makeUser();

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])->assertSessionHasErrors('password');
    }

    // ---------- মোছার অনুরোধ (অপেক্ষার সময়সহ) ----------

    public function test_deletion_request_keeps_data_and_logs_the_user_out(): void
    {
        $user = $this->makeUser();
        $site = $this->makeSite($user);

        $this->actingAs($user)->delete('/account', ['password' => 'password'])->assertRedirect('/login');

        $this->assertNotNull($user->fresh()->deletion_requested_at);
        $this->assertDatabaseHas('sites', ['id' => $site->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_deletion_requested']);
        $this->assertGuest();
    }

    public function test_site_is_paused_while_deletion_is_pending(): void
    {
        $user = $this->makeUser();
        $site = $this->makeSite($user);
        $this->assertTrue($site->isUsable());

        $user->forceFill(['deletion_requested_at' => now()])->save();

        $this->assertFalse($site->fresh()->isUsable());
    }

    public function test_signing_in_again_cancels_the_deletion(): void
    {
        $user = $this->makeUser();
        $site = $this->makeSite($user);
        $user->forceFill(['deletion_requested_at' => now()->subDays(2)])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertNull($user->fresh()->deletion_requested_at);
        $this->assertTrue($site->fresh()->isUsable());
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_deletion_cancelled']);
    }

    public function test_purge_deletes_accounts_after_the_waiting_period(): void
    {
        $user = $this->makeUser();
        $site = $this->makeSite($user);
        Storage::disk('public')->put("cards/{$site->id}/a.jpg", 'x');
        $user->forceFill(['deletion_requested_at' => now()->subDays(AccountPurger::GRACE_DAYS + 1)])->save();

        $this->artisan('accounts:purge')->assertSuccessful();

        $this->assertNull(User::find($user->id));
        $this->assertDatabaseMissing('sites', ['id' => $site->id]);
        Storage::disk('public')->assertMissing("cards/{$site->id}/a.jpg");
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_deleted']);
    }

    public function test_purge_leaves_accounts_still_inside_the_waiting_period(): void
    {
        $user = $this->makeUser();
        $this->makeSite($user);
        $user->forceFill(['deletion_requested_at' => now()->subDays(3)])->save();

        $this->artisan('accounts:purge')->assertSuccessful();

        $this->assertNotNull(User::find($user->id));
    }

    public function test_purge_never_touches_normal_accounts_or_admins(): void
    {
        $normal = $this->makeUser();
        $admin = $this->makeUser('admin');
        $admin->forceFill(['deletion_requested_at' => now()->subDays(30)])->save();

        $this->artisan('accounts:purge')->assertSuccessful();

        $this->assertNotNull(User::find($normal->id));
        $this->assertNotNull(User::find($admin->id));
    }

    public function test_deletion_needs_the_correct_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->delete('/account', ['password' => 'wrong'])->assertSessionHasErrors('password');

        $this->assertNull($user->fresh()->deletion_requested_at);
    }

    public function test_admin_account_cannot_be_deleted_here(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->delete('/account', ['password' => 'password'])->assertSessionHasErrors('password');

        $this->assertNull($admin->fresh()->deletion_requested_at);
    }

    // ---------- আইনি পাতা ----------

    public function test_privacy_page_lists_facebook_permissions(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('pages_manage_posts')->assertSee('pages_manage_engagement');
    }

    public function test_terms_page_opens(): void
    {
        $this->get('/terms')->assertOk();
    }
}
