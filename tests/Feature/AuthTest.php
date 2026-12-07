<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {

        $response = $this->postJson('/api/auth/signup', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role' => 'runner',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'name' => 'John Doe',
        ]);
    }

    public function test_user_can_login_without_session(): void
    {
        $user = User::factory()->create([
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/auth/signin', [
            'email' => 'john@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_remember_me(): void
    {
        $user = User::factory()->create([
            'email' => 'remember@example.com',
            'password' => bcrypt('password123'),
            'remember_token' => null,
        ]);

        $response = $this->withHeaders(['Referer' => 'http://localhost:8000'])
            ->postJson('/api/auth/signin', [
                'email' => 'remember@example.com',
                'password' => 'password123',
                'remember' => true,
            ]);

        $response->assertStatus(200);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_user_can_access_session_with_stateful_auth(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')
            ->withHeaders(['Referer' => 'http://localhost:8000'])
            ->getJson('/api/auth/session');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Get Session Success',
            ]);
    }

    public function test_user_can_signout(): void
    {
        $user = User::factory()->create();

        // 1. Lakukan request logout sebagai user
        $response = $this->actingAs($user, 'web')
            ->withHeaders(['Referer' => 'http://localhost:8000'])
            ->postJson('/api/auth/signout');

        // 2. Assert respon JSON
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Logout berhasil',
            ]);
        // 3. Assert user sudah menjadi guest (logout berhasil)
        $this->assertGuest('web');
    }

    public function test_redirect_to_google(): void
    {
        Socialite::fake('google');

        $response = $this->get('/api/auth/google');
        $response->assertRedirect();
    }

    public function test_google_callback_creates_new_user_and_account(): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-123456');
        $googleUser->shouldReceive('getName')->andReturn('Google User');
        $googleUser->shouldReceive('getEmail')->andReturn('google@example.com');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

        Socialite::shouldReceive('driver->user')->andReturn($googleUser);

        $response = $this->get('/api/auth/google/callback');

        $response->assertRedirect(route('runner'))
            ->assertSessionHas('message', 'Google login successful');

        $this->assertDatabaseHas('users', [
            'email' => 'google@example.com',
            'name' => 'Google User',
        ]);

        $this->assertDatabaseHas('accounts', [
            'provider' => 'google',
            'provider_account_id' => 'google-123456',
        ]);

        $this->assertAuthenticated();
    }

    public function test_google_callback_links_to_existing_user(): void
    {
        $existingUser = User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-7890');
        $googleUser->shouldReceive('getEmail')->andReturn('existing@example.com');
        $googleUser->shouldReceive('getName')->andReturn('Existing User');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

        Socialite::shouldReceive('driver->user')->andReturn($googleUser);

        $response = $this->get('/api/auth/google/callback');

        $response->assertRedirect(route('runner'))
            ->assertSessionHas('message', 'Google login successful');

        $this->assertDatabaseHas('accounts', [
            'user_id' => $existingUser->id,
            'provider' => 'google',
            'provider_account_id' => 'google-7890',
        ]);

        $this->assertAuthenticatedAs($existingUser);
    }

    public function test_google_callback_rejects_existing_admin_and_superadmin(): void
    {
        foreach ([UserRole::Admin->value, UserRole::SuperAdmin->value] as $role) {
            $email = "{$role}@example.com";
            $existingUser = User::factory()->create([
                'email' => $email,
                'role' => $role,
            ]);

            $googleUser = Mockery::mock(SocialiteUser::class);
            $googleUser->shouldReceive('getId')->andReturn("google-{$role}");
            $googleUser->shouldReceive('getEmail')->andReturn($email);
            $googleUser->shouldReceive('getName')->andReturn("Google {$role}");
            $googleUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

            Socialite::shouldReceive('driver->user')->andReturn($googleUser);

            $response = $this->get('/api/auth/google/callback');

            $response->assertRedirect(route('login'))
                ->assertSessionHas('error');

            $this->get(route('login'))
                ->assertOk()
                ->assertSee('Akun Admin atau Super Admin tidak dapat login menggunakan Google.');

            $this->assertDatabaseMissing('accounts', [
                'user_id' => $existingUser->id,
                'provider' => 'google',
            ]);
            $this->assertGuest('web');
        }
    }

    public function test_forgot_password_fails_for_google_oauth_user(): void
    {
        $user = User::factory()->create([
            'email' => 'googleuser@example.com',
            'password' => null,
        ]);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Akun ini terdaftar menggunakan Google Login. Silakan masuk menggunakan Google.',
            ]);
    }

    public function test_user_can_reset_password_via_api(): void
    {
        $user = User::factory()->create([
            'email' => 'regularuser@example.com',
            'password' => Hash::make('old-password'),
        ]);

        $token = Password::createToken($user);

        $response = $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Password berhasil diubah',
            ]);

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_forgot_password_sends_reset_password_notification_email(): void
    {
        // 1. Fake Notification agar email dilarikan ke memory test
        Notification::fake();

        // 2. Buat user biasa (memiliki password)
        $user = User::factory()->create([
            'email' => 'testuser@example.com',
            'password' => Hash::make('password123'),
        ]);

        // 3. Panggil endpoint forgot-password
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => $user->email,
        ]);

        // 4. Assert response JSON berhasil
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Link reset password berhasil dikirim',
            ]);

        // 5. Assert bahwa Notifikasi ResetPassword BENAR-BENAR terkirim ke user tersebut
        Notification::assertSentTo(
            [$user],
            QueuedResetPassword::class,
            function ($notification, $channels) {
                // Kamu juga bisa memeriksa konten token di dalam notifikasi
                return ! empty($notification->token);
            }
        );
    }

    public function test_google_callback_attaches_session_payload_cookie_when_using_cookie_driver(): void
    {
        config(['session.driver' => 'cookie']);
        $this->app['session']->forgetDrivers();

        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-cookie-driver');
        $googleUser->shouldReceive('getName')->andReturn('Cookie Driver User');
        $googleUser->shouldReceive('getEmail')->andReturn('cookiedriver@example.com');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

        Socialite::shouldReceive('driver->user')->andReturn($googleUser);

        $response = $this->get('/api/auth/google/callback');

        $response->assertRedirect(route('runner'));

        $cookieNames = array_map(
            fn ($cookie) => $cookie->getName(),
            $response->headers->getCookies()
        );

        $sessionCookieName = config('session.cookie');
        $this->assertContains($sessionCookieName, $cookieNames);

        $payloadCookies = array_values(array_filter(
            $cookieNames,
            fn (string $name): bool => $name !== $sessionCookieName
        ));
        $this->assertNotEmpty($payloadCookies, 'Cookie driver should attach the queued session payload cookie to the response.');
    }
}
