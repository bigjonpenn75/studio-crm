<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_admin_logs_in_with_email_and_lands_on_the_dashboard(): void
    {
        $this->admin();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_wrong_password_and_inactive_users_are_refused(): void
    {
        $admin = $this->admin();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        $admin->update(['active' => false]);
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_artist_lands_on_their_diary_and_cannot_open_the_crm(): void
    {
        $this->artistUser();
        $this->post('/login', ['email' => 'artist@example.test', 'password' => 'password']);
        $this->get('/')->assertRedirect('/portal');
        $this->get('/portal')->assertOk()->assertSee('Alex Ink');
        $this->get('/dashboard')->assertRedirect('/portal');
        $this->get('/artists')->assertRedirect('/portal');
        $this->get('/users')->assertRedirect('/portal');
    }

    public function test_artist_login_without_a_profile_gets_a_clear_refusal(): void
    {
        $this->actingAs(User::factory()->artist()->create());
        $this->get('/')->assertForbidden();
        $this->get('/portal')->assertForbidden();
    }

    public function test_front_desk_uses_the_crm_but_not_admin_pages_or_the_artist_app(): void
    {
        $this->actingAs($this->frontDesk());
        $this->get('/dashboard')->assertOk();
        $this->get('/artists')->assertOk();
        $this->get('/users')->assertForbidden();
        $this->get('/settings')->assertForbidden();
        $this->get('/portal')->assertForbidden();
    }

    public function test_an_owner_who_also_tattoos_can_use_both(): void
    {
        $admin = $this->admin();
        Artist::factory()->create(['user_id' => $admin->id]);
        $this->actingAs($admin);
        $this->get('/dashboard')->assertOk()->assertSee('My diary');
        $this->get('/portal')->assertOk();
    }
}
