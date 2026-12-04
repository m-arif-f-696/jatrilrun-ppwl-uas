<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Account;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Socialite;
use RuntimeException;

class AuthService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private OrganizerService $organizerService
    ) {}

    public function register(array $data): User
    {
        // check email if already exist
        if (User::where('email', $data['email'])->exists()) {
            throw new HttpResponseException(response([
                'message' => 'Email already exists',
            ], 400));
        }

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);
        $user->password = Hash::make($data['password']);
        $user->role = UserRole::Runner->value;
        $user->save();

        event(new Registered($user));

        return $user;
    }

    public function verifyEmail(string $id, string $hash): array
    {
        $user = User::findOrFail($id);

        // 1. Validasi keabsahan hash
        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            throw new HttpResponseException(response([
                'message' => 'Link verifikasi tidak valid atau telah kedaluwarsa.',
            ], 400));
        }

        // 2. Cek apakah sudah diverifikasi sebelumnya
        if ($user->hasVerifiedEmail()) {
            throw new HttpResponseException(response([
                'message' => 'Email sudah terverifikasi sebelumnya.',
            ], 400));
        }

        // 3. Tandai email sebagai terverifikasi (isi timestamp email_verified_at)
        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return ['message' => 'Email berhasil diverifikasi!'];
    }

    public function login(array $credentials): User
    {
        $remember = (bool) ($credentials['remember'] ?? false);
        unset($credentials['remember']);

        if (! Auth::attempt($credentials, $remember)) {
            throw new HttpResponseException(response([
                'message' => 'Email or password is wrong',
            ], 401));
        }

        $user = Auth::user();

        // Jika email belum diverifikasi, tolak login
        if (! $user->hasVerifiedEmail()) {
            Auth::logout();

            // Invalidate session & regenerate CSRF token jika menggunakan web session
            if (request()->hasSession()) {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }
            throw new HttpResponseException(response([
                'message' => 'Email belum diverifikasi. Silakan cek email Anda untuk tautan verifikasi.',
            ], 403));
        }
        // Regenerate Session ID untuk mencegah serangan Session Fixation jika request memiliki session
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        if ($user->role == UserRole::Admin->value && request()->hasSession()) {
            $isOrganizerAdmin = $this->organizerService->checkAdminInOrganizer($user->id);
            request()->session()->put('is_organizer_admin', $isOrganizerAdmin);
        }

        return $user;
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();

        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }

    public function handleGoogleCallback(): User
    {
        // 1. Ambil data pengguna dari Google via Socialite (stateless untuk API)
        $googleUser = Socialite::driver('google')->user();

        // 2. Cek apakah akun Google ini sudah pernah terikat di tabel accounts
        $account = Account::where('provider', 'google')
            ->where('provider_account_id', $googleUser->getId())
            ->first();

        if ($account) {
            $user = $account->user;
            $this->ensureGoogleLoginAllowed($user);
        } else {
            // 3. Jika akun belum terikat, cek apakah email user sudah terdaftar di database
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                $this->ensureGoogleLoginAllowed($user);
            } else {
                // Buat user baru jika belum ada
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'password' => null, // Nullable karena login via OAuth
                    'role' => UserRole::Runner->value,
                    'profile_status' => false,
                    'email_verified_at' => now(),
                    'avatar' => $googleUser->getAvatar(),
                ]);
            }

            // 4. Catat tautan ke tabel accounts
            Account::create([
                'user_id' => $user->id,
                'provider' => 'google',
                'provider_account_id' => $googleUser->getId(),
            ]);
        }

        // 5. Buat Session / Cookie Login
        Auth::login($user);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return $user;
    }

    private function ensureGoogleLoginAllowed(User $user): void
    {
        if (in_array($user->role, [UserRole::Admin->value, UserRole::SuperAdmin->value], true)) {
            throw new RuntimeException('Akun Admin atau Super Admin tidak dapat login menggunakan Google.');
        }
    }

    public function sendResetLinkEmail(string $email)
    {

        $user = User::where('email', $email)->first();

        // 1. Jika email tidak terdaftar
        if (! $user) {
            return throw new HttpResponseException(response([
                'message' => 'Email ini tidak terdaftar dalam sistem kami.',
            ], 404));
        }

        // 2. Jika user mendaftar via Google dan belum memiliki password
        if (is_null($user->password)) {
            throw new HttpResponseException(response([
                'message' => 'Akun ini terdaftar menggunakan Google Login. Silakan masuk menggunakan Google.',
            ], 422));
        }

        // 3. Kirimkan email reset password
        $status = Password::sendResetLink([
            'email' => $email,
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return $status; // success
        }

        return throw new HttpResponseException(response([
            'message' => 'Failed to send reset link',
        ], 400));
    }

    public function resetPassword(array $credentials)
    {
        $status = Password::reset(
            $credentials,
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $status;
        }

        return throw new HttpResponseException(response([
            'message' => 'Gagal mereset password',
        ], 400));

    }
}
