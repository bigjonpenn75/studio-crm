<?php

namespace Tests\Feature;

use App\Models\TrustedDevice;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MfaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['mfa.enabled' => true, 'services.clicksend.username' => 'u', 'services.clicksend.api_key' => 'k']);
        Http::fake(['rest.clicksend.com/*' => Http::response(['data' => ['messages' => [['status' => 'SUCCESS']]]])]);
    }

    private function sentCode(): string
    {
        $body = Http::recorded()->last()[0]->data()['messages'][0]['body'];
        preg_match('/\d{6}/', $body, $m);

        return $m[0];
    }

    public function test_login_requires_a_texted_code_and_then_trusts_the_browser(): void
    {
        $user = $this->admin();
        $user->update(['phone' => '07700 900123']);

        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'password']);
        $this->get('/dashboard')->assertRedirect('/verify');
        $this->get('/verify')->assertOk()->assertSee('0123</strong>', false);

        Http::assertSent(fn ($r) => $r['messages'][0]['to'] === '+447700900123' && str_contains($r['messages'][0]['body'], 'login code'));

        $this->post('/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $response = $this->post('/verify', ['code' => $this->sentCode(), 'trust' => '1'])->assertRedirect('/');
        $this->get('/dashboard')->assertOk();

        // The browser is now trusted: a fresh session with the cookie skips the code.
        $cookie = $response->getCookie(config('mfa.cookie'));
        $this->assertNotNull($cookie);
        $this->assertSame(1, TrustedDevice::count());
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, TrustedDevice::first()->expires_at->timestamp, 5);

        $this->post('/logout');
        $this->withCookie(config('mfa.cookie'), $cookie->getValue())
            ->post('/login', ['email' => 'admin@example.test', 'password' => 'password']);
        $this->withCookie(config('mfa.cookie'), $cookie->getValue())->get('/dashboard')->assertOk();
        $this->assertNotNull(TrustedDevice::first()->last_used_at);
    }

    public function test_expired_trust_asks_again(): void
    {
        $user = $this->admin();
        $user->update(['phone' => '07700900123']);
        $user->trustedDevices()->create(['token_hash' => hash('sha256', 'old'), 'expires_at' => now()->subDay()]);

        $this->withCookie(config('mfa.cookie'), 'old')->post('/login', ['email' => 'admin@example.test', 'password' => 'password']);
        $this->withCookie(config('mfa.cookie'), 'old')->get('/dashboard')->assertRedirect('/verify');
    }

    public function test_user_without_a_mobile_is_told_to_see_an_admin(): void
    {
        $this->admin()->update(['phone' => null]);
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'password']);
        $this->get('/verify')->assertOk()->assertSee('no mobile number on your account');
        Http::assertNothingSent();
    }

    public function test_mfa_can_be_switched_off(): void
    {
        config(['mfa.enabled' => false]);
        $this->admin();
        $this->post('/login', ['email' => 'admin@example.test', 'password' => 'password']);
        $this->get('/dashboard')->assertOk();
        Http::assertNothingSent();
    }
}
