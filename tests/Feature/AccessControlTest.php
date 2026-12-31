<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/dashboard', '/account', '/admin', '/admin/audit', '/admin/queue'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_guests_cannot_post_to_admin_actions(): void
    {
        $site = $this->makeSite($this->makeUser());

        $this->post("/admin/sites/{$site->id}/licence", ['days' => 30])->assertRedirect('/login');
        $this->post("/admin/sites/{$site->id}/toggle")->assertRedirect('/login');
    }

    public function test_customer_gets_403_on_every_admin_page(): void
    {
        $customer = $this->makeUser('customer');
        $site = $this->makeSite($customer);

        $this->actingAs($customer);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/audit')->assertForbidden();
        $this->get('/admin/queue')->assertForbidden();
        $this->post("/admin/sites/{$site->id}/licence", ['days' => 30])->assertForbidden();
        $this->post("/admin/sites/{$site->id}/toggle")->assertForbidden();
    }

    public function test_customer_cannot_issue_himself_a_licence(): void
    {
        $customer = $this->makeUser('customer');
        $site = $this->makeSite($customer);

        $this->actingAs($customer)->post("/admin/sites/{$site->id}/licence", ['days' => 365])->assertForbidden();

        $this->assertDatabaseCount('licenses', 0);
        $this->assertNull($site->fresh()->licence_ends_at);
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $this->actingAs($this->makeUser('admin'));

        $this->get('/admin')->assertOk();
        $this->get('/admin/audit')->assertOk();
        $this->get('/admin/queue')->assertOk();
    }

    public function test_customer_cannot_open_another_customers_site(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $site = $this->makeSite($owner);

        $this->actingAs($other);

        $this->get("/sites/{$site->id}")->assertForbidden();
        $this->get("/sites/{$site->id}/log")->assertForbidden();
        $this->get("/sites/{$site->id}/settings")->assertForbidden();
        $this->get("/sites/{$site->id}/connections")->assertForbidden();
        $this->delete("/sites/{$site->id}")->assertForbidden();

        $this->assertDatabaseHas('sites', ['id' => $site->id]);
    }

    public function test_owner_can_open_own_site(): void
    {
        $owner = $this->makeUser();
        $site = $this->makeSite($owner);

        $this->actingAs($owner)->get("/sites/{$site->id}/settings")->assertOk();
    }

    public function test_unverified_user_cannot_use_the_panel(): void
    {
        $user = $this->makeUser('customer', ['email_verified_at' => null]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/email/verify');
    }

    public function test_legal_pages_are_public(): void
    {
        $this->get('/privacy')->assertOk();
        $this->get('/terms')->assertOk();
    }
}
