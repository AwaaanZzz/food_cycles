<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
        ]);
    }

    private function fakeGoogleUser(string $id = 'google-123', string $email = 'siti@gmail.com', bool $verified = true): void
    {
        $googleUser = (new SocialiteUser())->map([
            'id' => $id,
            'name' => 'Siti Aminah',
            'email' => $email,
            'avatar' => 'https://lh3.googleusercontent.com/a/photo',
        ])->setRaw(['email_verified' => $verified]);

        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_login_and_register_pages_show_google_button(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk dengan Google')->assertSee(route('auth.google'));
        $this->get(route('register'))->assertOk()->assertSee('Daftar dengan Google');
    }

    public function test_redirect_goes_to_google(): void
    {
        $this->get(route('auth.google'))->assertRedirectContains('accounts.google.com');
    }

    public function test_new_google_user_gets_verified_account_and_is_logged_in(): void
    {
        $this->fakeGoogleUser();

        $this->get(route('auth.google.callback', ['code' => 'abc']))->assertRedirect(route('dashboard'));

        $user = User::where('email', 'siti@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('Siti Aminah', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->hasPassword());

        // Google-only user can set a first password without a current one
        $this->post(route('profile.password'), ['password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('rahasia123', $user->fresh()->password));
    }

    public function test_existing_email_account_is_linked_not_duplicated(): void
    {
        $existing = User::factory()->create(['email' => 'siti@gmail.com', 'email_verified_at' => null]);
        $this->fakeGoogleUser();

        $this->get(route('auth.google.callback', ['code' => 'abc']))->assertRedirect(route('dashboard'));

        $this->assertSame(1, User::where('email', 'siti@gmail.com')->count());
        $this->assertAuthenticatedAs($existing);
        $this->assertSame('google-123', $existing->fresh()->google_id);
        $this->assertTrue($existing->fresh()->hasPassword());
        $this->assertNotNull($existing->fresh()->email_verified_at);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->fakeGoogleUser(verified: false);

        $this->get(route('auth.google.callback', ['code' => 'abc']))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_cancelled_consent_and_missing_config_redirect_back_to_login(): void
    {
        $this->get(route('auth.google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))->assertSessionHas('error');

        config(['services.google.client_id' => null]);
        $this->get(route('auth.google'))->assertRedirect(route('login'))->assertSessionHas('error');
    }

    public function test_google_only_user_can_delete_account_without_password(): void
    {
        $user = User::factory()->create(['password' => null, 'google_id' => 'g-1']);

        $this->actingAs($user)->delete(route('profile.destroy'), ['delete_confirm' => 'HAPUS'])
            ->assertRedirect(route('home'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
