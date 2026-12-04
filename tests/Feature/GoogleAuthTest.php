<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'https://yourbarang.example.test/auth/google/callback',
        ]);
        Http::preventStrayRequests();
    }

    public function test_google_can_create_and_sign_in_to_the_same_account_by_subject(): void
    {
        $this->get(route('login'))->assertSee('Lanjutkan dengan Google');
        $this->get(route('register'))->assertSee('Lanjutkan dengan Google');
        $this->mockGoogle();

        $this->get(route('reports.create'))->assertRedirect(route('login'));
        $callback = $this->googleCallback($this->get(route('google.redirect')));
        $verifier = session('google_oauth.verifier');
        $this->get($callback)->assertRedirect(route('reports.create'));

        $user = User::where('google_sub', '1234567')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('contoh@example.test', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->isAdmin());
        Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'authorization_code' && $request['code_verifier'] === $verifier
            && $request['redirect_uri'] === config('services.google.redirect'));
        Http::assertSent(fn (Request $request) => $request->url() === 'https://openidconnect.googleapis.com/v1/userinfo'
            && $request->hasHeader('Authorization', 'Bearer test-access-token'));

        $this->post(route('logout'))->assertRedirect(route('reports.index'));
        $this->mockGoogle(['email' => 'alamat-baru@example.test']);
        $this->get($this->googleCallback($this->get(route('google.redirect'))))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_existing_account_requires_password_before_google_can_be_linked(): void
    {
        $user = User::factory()->create(['email' => 'contoh@example.test', 'password' => 'kata-sandi-demo']);
        $user->forceFill(['role' => 'admin'])->save();
        $this->mockGoogle();

        $this->get($this->googleCallback($this->get(route('google.redirect'))))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_sub);

        $this->actingAs($user)->from(route('dashboard'))->post(route('google.link'), ['password' => 'salah'])
            ->assertRedirect(route('dashboard'))->assertSessionHasErrors('password');
        $this->mockGoogle(['email' => 'email-lain@example.test']);
        $this->get($this->googleCallback($this->post(route('google.link'), ['password' => 'kata-sandi-demo'])))
            ->assertRedirect(route('dashboard'))->assertSessionHasErrors('google');
        $this->assertNull($user->fresh()->google_sub);

        $this->mockGoogle();
        $this->get($this->googleCallback($this->post(route('google.link'), ['password' => 'kata-sandi-demo'])))
            ->assertRedirect(route('dashboard'))->assertSessionHas('notice');
        $this->assertSame('1234567', $user->fresh()->google_sub);
        $this->assertTrue($user->fresh()->isAdmin());
        $this->get(route('dashboard'))->assertSee('Akun Google sudah terhubung.');

        $this->post(route('logout'));
        $this->get($this->googleCallback($this->get(route('google.redirect'))))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_expired_and_replayed_states_do_not_contact_google(): void
    {
        $response = $this->get(route('google.redirect'));
        $callback = $this->googleCallback($response);
        $this->get(route('google.callback', ['state' => 'incorrect', 'code' => 'test-code']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->get(route('google.callback', ['state' => session('google_oauth.state'), 'error' => 'access_denied']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->get($callback)->assertRedirect(route('login'))->assertSessionHasErrors('google');

        $callback = $this->googleCallback($this->get(route('google.redirect')));
        $this->travel(11)->minutes();
        $this->get($callback)->assertRedirect(route('login'))->assertSessionHasErrors('google');
        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_unverified_and_unavailable_google_responses_leave_the_guest_signed_out(): void
    {
        $this->mockGoogle(['email_verified' => false]);
        $this->get($this->googleCallback($this->get(route('google.redirect'))))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        Http::swap((new Factory)->preventStrayRequests());
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response([], 503)]);
        $this->get($this->googleCallback($this->get(route('google.redirect'))))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_disabled_google_leaves_the_password_form_available(): void
    {
        config(['services.google.client_secret' => null]);

        $this->get(route('login'))->assertOk()->assertDontSee('Lanjutkan dengan Google')->assertSee('Kata sandi');
        $this->get(route('google.redirect'))->assertNotFound();
        $this->get(route('google.callback'))->assertNotFound();
    }

    private function googleCallback(TestResponse $response): string
    {
        $response->assertRedirect();
        $url = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->assertSame('S256', $params['code_challenge_method']);
        $this->assertSame(session('google_oauth.state'), $params['state']);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', session('google_oauth.verifier'), true)), '+/', '-_'), '=');
        $this->assertSame($challenge, $params['code_challenge']);

        return route('google.callback', ['state' => $params['state'], 'code' => 'test-code']);
    }

    private function mockGoogle(array $overrides = []): void
    {
        Http::swap((new Factory)->preventStrayRequests());
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-access-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response($overrides + [
                'sub' => '1234567',
                'email' => 'contoh@example.test',
                'email_verified' => true,
                'name' => 'Pengguna Contoh',
            ]),
        ]);
    }
}
