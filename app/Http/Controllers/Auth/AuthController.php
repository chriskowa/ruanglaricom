<?php

namespace App\Http\Controllers\Auth;

use App\Services\OtpService;
use App\Helpers\WhatsApp;
use App\Http\Controllers\Controller;
use App\Models\MembershipTransaction;
use App\Models\Notification;
use App\Models\OtpToken;
use App\Models\Package;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $recaptchaSecret = config('services.recaptcha.secret_key') ?: (env('RECAPTCHA_SECRET_KEY_v3') ?: env('RECAPTCHA_SECRET_KEY'));
        $requireRecaptcha = (bool) $recaptchaSecret && ! app()->environment('local', 'testing');

        $request->validate([
            'email' => 'required|string',
            'password' => 'required',
            'g-recaptcha-response' => [$requireRecaptcha ? 'required' : 'nullable', function ($attribute, $value, $fail) use ($requireRecaptcha, $request, $recaptchaSecret) {
                if (! $requireRecaptcha) {
                    return;
                }

                if (! $value) {
                    $fail('Silakan verifikasi reCAPTCHA terlebih dahulu.');

                    return;
                }

                $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $recaptchaSecret,
                    'response' => $value,
                    'remoteip' => $request->ip(),
                ]);

                $body = $response->json();

                if (! ($body['success'] ?? false)) {
                    $errorCodes = isset($body['error-codes']) ? implode(', ', $body['error-codes']) : 'no-codes';
                    Log::error('reCAPTCHA verification failed', ['body' => $body]);
                    $fail('Verifikasi reCAPTCHA gagal ('. $errorCodes .'). Silakan coba lagi.');

                    return;
                }

                if (isset($body['score']) && $body['score'] < 0.3) {
                    $fail('Verifikasi keamanan gagal (terdeteksi sebagai bot).');
                }
            }],
        ]);

        $loginValue = $request->input('email');

        $credentialsField = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $credentialsField => $loginValue,
            'password' => $request->input('password'),
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();

                if ($user->role === 'eo') {
                    $pendingMsg = 'Akun Event Organizer Anda sedang menunggu verifikasi dan persetujuan tim Admin RuangLari. Anda akan menerima pemberitahuan setelah akun disetujui.';
                    if ($request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'pending_approval' => true,
                            'message' => $pendingMsg,
                        ], 403);
                    }

                    return redirect()->route('login')
                        ->with('eo_pending_approval', [
                            'name' => $user->name,
                            'email' => $user->email,
                        ]);
                }

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun belum terverifikasi. Silakan masukkan kode OTP.',
                    ], 403);
                }

                return redirect()->route('pacer.otp', ['user' => $user->id])
                    ->with('success', 'Akun belum terverifikasi. Silakan masukkan kode OTP yang dikirim.');
            }

            $dashboard = match ($user->role) {
                'admin' => route('admin.dashboard'),
                'coach' => route('coach.dashboard'),
                'runner' => route('runner.dashboard'),
                'eo' => route('eo.dashboard'),
                default => route('runner.dashboard'),
            };

            $redirectTarget = null;
            if ($request->filled('redirect')) {
                $target = $request->input('redirect');
                if (\Illuminate\Support\Str::startsWith($target, '/') || \Illuminate\Support\Str::startsWith($target, url('/'))) {
                    $redirectTarget = $target;
                }
            }

            if (session()->has('pending_program_data')) {
                $redirectTarget = route('programs.realistic');
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Login berhasil',
                    'user' => $user,
                    'redirect_url' => $redirectTarget ?: $dashboard,
                ]);
            }

            if ($redirectTarget) {
                return redirect()->to($redirectTarget);
            }

            return redirect()->intended($dashboard);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 422);
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function requestPhoneOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        $rawPhone = preg_replace('/\D+/', '', $request->input('phone'));
        
        // Generate both 08... and 628... formats
        $phone62 = $rawPhone;
        $phone0 = $rawPhone;

        if (str_starts_with($rawPhone, '0')) {
            $phone62 = '62' . substr($rawPhone, 1);
        } elseif (str_starts_with($rawPhone, '62')) {
            $phone0 = '0' . substr($rawPhone, 2);
        } else {
            $phone62 = '62' . $rawPhone;
            $phone0 = '0' . $rawPhone;
        }

        $user = User::where(function ($query) use ($phone62, $phone0) {
            $query->where('phone', $phone62)
                  ->orWhere('phone', $phone0);
        })->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp tidak terdaftar.',
            ], 404);
        }

        if ($user->role === 'eo' && ! $user->is_active) {
            return response()->json([
                'success' => false,
                'pending_approval' => true,
                'message' => 'Akun Event Organizer Anda sedang menunggu persetujuan tim Admin RuangLari. Anda dapat login setelah akun disetujui.',
            ], 403);
        }

        try {
            // Generate and send OTP using OtpService
            $this->otpService->generateAndSend($user);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP berhasil dikirim ke nomor WhatsApp Anda.',
            'user_id' => $user->id,
        ]);
    }

    public function verifyPhoneOtp(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'code' => 'required|string|size:6',
        ]);

        $user = User::findOrFail($request->input('user_id'));

        if ($user->role === 'eo' && ! $user->is_active) {
            return response()->json([
                'success' => false,
                'pending_approval' => true,
                'message' => 'Akun Event Organizer Anda sedang menunggu persetujuan tim Admin RuangLari. Anda dapat login setelah akun disetujui.',
            ], 403);
        }

        if (!$this->otpService->verify($user, $request->input('code'))) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP tidak valid atau kedaluwarsa.',
            ], 422);
        }

        // Activate user if not active
        if (!$user->is_active) {
            $user->update(['is_active' => true]);
        }

        Auth::login($user, $request->boolean('remember', true));
        $request->session()->regenerate();

        $dashboard = match ($user->role) {
            'admin' => route('admin.dashboard'),
            'coach' => route('coach.dashboard'),
            'runner' => route('runner.dashboard'),
            'eo' => route('eo.dashboard'),
            default => route('runner.dashboard'),
        };

        $redirectTarget = null;
        if ($request->filled('redirect')) {
            $target = $request->input('redirect');
            if (\Illuminate\Support\Str::startsWith($target, '/') || \Illuminate\Support\Str::startsWith($target, url('/'))) {
                $redirectTarget = $target;
            }
        }

        if (session()->has('pending_program_data')) {
            $redirectTarget = route('programs.realistic');
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'redirect_url' => $redirectTarget ?: $dashboard,
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Logout berhasil'
            ]);
        }

        return redirect()->route('login');
    }

    public function showRegister(Request $request, $role = 'runner')
    {
        $role = $request->get('role', $role);

        return view('auth.register', ['role' => $role]);
    }

    public function register(Request $request)
    {
        $recaptchaSecret = env('RECAPTCHA_SECRET_KEY_v3') ?: env('RECAPTCHA_SECRET_KEY');
        $requireRecaptcha = (bool) $recaptchaSecret && ! app()->environment('local', 'testing');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:coach,runner,eo', // Admin tidak bisa didaftar via form
            'package_tier' => 'nullable|string',
            'g-recaptcha-response' => [$requireRecaptcha ? 'required' : 'nullable', function ($attribute, $value, $fail) use ($requireRecaptcha, $recaptchaSecret) {
                if (! $requireRecaptcha) {
                    return;
                }

                if (! $value) {
                    $fail('Silakan verifikasi reCAPTCHA terlebih dahulu.');

                    return;
                }

                $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $recaptchaSecret,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

                $body = $response->json();
                
                // Debug log (remove later)
                Log::info('reCAPTCHA v3 register response:', ['body' => $body, 'ip' => request()->ip()]);

                if (! ($body['success'] ?? false)) {
                    $errorCodes = isset($body['error-codes']) ? implode(', ', $body['error-codes']) : 'no-codes';
                    Log::error('reCAPTCHA registration failed', ['body' => $body]);
                    $fail('Verifikasi reCAPTCHA gagal ('. $errorCodes .'). Silakan coba lagi.');

                    return;
                }

                if (isset($body['score']) && $body['score'] < 0.3) {
                    $fail('Verifikasi keamanan gagal (terdeteksi sebagai bot).');
                }
            }],
        ]);

        $phone = preg_replace('/\D+/', '', $validated['phone']);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (! str_starts_with($phone, '62')) {
            $phone = '62'.$phone;
        }

        if (User::where('phone', $phone)->exists()) {
            return back()
                ->withErrors(['phone' => 'Nomor WhatsApp sudah terdaftar.'])
                ->withInput();
        }

        $package = null;
        $membershipStatus = 'active';
        $membershipExpiresAt = null;

        if ($validated['role'] === 'eo' && ! empty($validated['package_tier'])) {
            $package = Package::where('slug', $validated['package_tier'])->first();
            if ($package && $package->price == 0) {
                $membershipStatus = 'active';
                $membershipExpiresAt = now()->addDays($package->duration_days);
            }
        }

        $isEoRegistration = $validated['role'] === 'eo';

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $phone,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $isEoRegistration ? false : ! env('LOGIN_OTP_ENABLED', true),
            'referral_code' => $this->generateReferralCode(),
            'package_tier' => 'basic',
            'current_package_id' => $package?->id,
            'membership_status' => $membershipStatus,
            'membership_expires_at' => $membershipExpiresAt,
        ]);

        if ($package && $package->price > 0) {
            MembershipTransaction::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'amount' => $package->price,
                'total_amount' => $package->price,
                'status' => 'pending',
            ]);
        }

        $wallet = Wallet::create([
            'user_id' => $user->id,
            'balance' => 0,
            'locked_balance' => 0,
        ]);

        $user->update(['wallet_id' => $wallet->id]);

        if ($isEoRegistration) {
            $this->notifyAdminsNewEo($user);

            $pendingPayload = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ];

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'pending_approval' => true,
                    'message' => 'Pendaftaran Event Organizer diterima dan sedang menunggu verifikasi tim Admin RuangLari.',
                    'user' => $pendingPayload,
                ], 201);
            }

            return redirect()
                ->route('register', ['role' => 'eo'])
                ->with('eo_pending_approval', $pendingPayload);
        }

        if (! env('LOGIN_OTP_ENABLED', true)) {
            Auth::login($user);
            $dashboard = match ($user->role) {
                'admin' => route('admin.dashboard'),
                'coach' => route('coach.dashboard'),
                'runner' => route('runner.dashboard'),
                'eo' => route('eo.dashboard'),
                default => route('runner.dashboard'),
            };

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Registrasi berhasil',
                    'user' => $user,
                    'redirect_url' => $dashboard,
                ]);
            }

            return redirect()->route(match ($user->role) {
                'admin' => 'admin.dashboard',
                'coach' => 'coach.dashboard',
                'runner' => 'runner.dashboard',
                'eo' => 'eo.dashboard',
                default => 'runner.dashboard',
            });
        }

        $this->otpService->generateAndSend($user);
        $otpChannel = env('OTP_CHANNEL', 'whatsapp');
        $successMsg = $otpChannel === 'email' ? 'Kami telah mengirim OTP ke Email Anda.' : 'Kami telah mengirim OTP ke WhatsApp Anda.';

        return redirect()->route('pacer.otp', ['user' => $user->id])->with('success', $successMsg);
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $status = \Illuminate\Support\Facades\Password::sendResetLink(
            $request->only('email')
        );

        return $status === \Illuminate\Support\Facades\Password::RESET_LINK_SENT
            ? back()->with('status', 'Link reset password telah dikirim ke email Anda!')
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword($token)
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = \Illuminate\Support\Facades\Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => \Illuminate\Support\Facades\Hash::make($password)
                ])->setRememberToken(\Illuminate\Support\Str::random(60));

                $user->save();

                event(new \Illuminate\Auth\Events\PasswordReset($user));
            }
        );

        if ($status === \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Password Anda berhasil direset! Silakan login dengan password baru.');
        }

        return back()->withErrors(['email' => __($status)]);
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->with('error', 'Login via Google gagal. Silakan coba lagi.');
        }

        $user = User::where('email', $googleUser->getEmail())->first();
        $googleAvatar = $googleUser->getAvatar();

        if (! $user) {
            // Create new user
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'password' => Hash::make(\Illuminate\Support\Str::random(16)), // Random password
                'role' => 'runner', // Default role
                'is_active' => true,
                'avatar' => $googleAvatar,
                'referral_code' => $this->generateReferralCode(),
            ]);

            // Create wallet for user
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'locked_balance' => 0,
            ]);

            $user->update(['wallet_id' => $wallet->id]);
        } else {
            if (! $user->avatar && $googleAvatar) {
                $user->update(['avatar' => $googleAvatar]);
            }
        }

        Auth::login($user);

        // Redirect ke intended URL atau dashboard berdasarkan role
        if (session()->has('pending_program_data')) {
            return redirect()->route('programs.realistic');
        }

        $dashboard = match ($user->role) {
            'admin' => route('admin.dashboard'),
            'coach' => route('coach.dashboard'),
            'runner' => route('runner.dashboard'),
            'eo' => route('eo.dashboard'),
            default => route('runner.dashboard'),
        };

        return redirect()->intended($dashboard);
    }

    public function redirectToStrava()
    {
        $config = \App\Models\Admin\StravaConfig::first();
        $clientId = $config->client_id ?? env('STRAVA_CLIENT_ID');

        if (! $clientId) {
            return redirect()->route('login')->with('error', 'Integrasi Strava belum dikonfigurasi.');
        }

        $redirectUri = route('auth.strava.callback');
        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'approval_prompt' => 'auto',
            'scope' => 'read,activity:read_all',
        ]);

        return redirect('https://www.strava.com/oauth/authorize?'.$query);
    }

    public function handleStravaCallback(Request $request)
    {
        $code = $request->query('code');
        if (! $code) {
            return redirect()->route('login')->with('error', 'Login via Strava gagal atau dibatalkan.');
        }

        $config = \App\Models\Admin\StravaConfig::first();
        $clientId = $config->client_id ?? env('STRAVA_CLIENT_ID');
        $clientSecret = $config->client_secret ?? env('STRAVA_CLIENT_SECRET');

        if (! $clientId || ! $clientSecret) {
            return redirect()->route('login')->with('error', 'Integrasi Strava belum dikonfigurasi.');
        }

        $response = Http::withoutVerifying()->post('https://www.strava.com/oauth/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
        ]);

        if ($response->failed()) {
            return redirect()->route('login')->with('error', 'Gagal mendapatkan otentikasi dari Strava.');
        }

        $tokenData = $response->json();
        $athlete = data_get($tokenData, 'athlete', []);
        $stravaId = data_get($athlete, 'id');

        if (! $stravaId) {
            return redirect()->route('login')->with('error', 'Data profil Strava tidak ditemukan.');
        }

        $user = User::where('strava_id', $stravaId)->first();

        if (! $user && ! empty(data_get($athlete, 'email'))) {
            $user = User::where('email', data_get($athlete, 'email'))->first();
        }

        $stravaAvatar = data_get($athlete, 'profile') ?: data_get($athlete, 'profile_medium');
        if ($stravaAvatar === 'avatar/athlete/large.png' || $stravaAvatar === 'avatar/athlete/medium.png') {
            $stravaAvatar = null;
        }

        if (! $user) {
            $firstName = data_get($athlete, 'firstname', 'Runner');
            $lastName = data_get($athlete, 'lastname', '');
            $name = trim($firstName . ' ' . $lastName);
            $email = data_get($athlete, 'email') ?: "strava_{$stravaId}@ruanglari.com";

            $username = \Illuminate\Support\Str::slug($name);
            $count = 1;
            while (User::where('username', $username)->exists()) {
                $username = \Illuminate\Support\Str::slug($name) . $count++;
            }

            $user = User::create([
                'name' => $name ?: 'Runner ' . $stravaId,
                'email' => $email,
                'username' => $username,
                'password' => Hash::make(\Illuminate\Support\Str::random(16)),
                'role' => 'runner',
                'is_active' => true,
                'avatar' => $stravaAvatar,
                'strava_id' => $stravaId,
                'referral_code' => $this->generateReferralCode(),
            ]);

            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'locked_balance' => 0,
            ]);

            $user->update(['wallet_id' => $wallet->id]);
        } else {
            if (! $user->avatar && $stravaAvatar) {
                $user->update(['avatar' => $stravaAvatar]);
            }
        }

        $user->update([
            'strava_id' => $stravaId,
            'strava_access_token' => data_get($tokenData, 'access_token'),
            'strava_refresh_token' => data_get($tokenData, 'refresh_token'),
            'strava_expires_at' => now()->addSeconds((int) data_get($tokenData, 'expires_in', 0)),
        ]);

        Auth::login($user);

        if (session()->has('pending_program_data')) {
            return redirect()->route('programs.realistic');
        }

        $dashboard = match ($user->role) {
            'admin' => route('admin.dashboard'),
            'coach' => route('coach.dashboard'),
            'runner' => route('runner.dashboard'),
            'eo' => route('eo.dashboard'),
            default => route('runner.dashboard'),
        };

        return redirect()->intended($dashboard);
    }

    private function generateReferralCode(): string
    {
        do {
            $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }

    public function autoLogin(Request $request, User $user)
    {
        // Log in the user
        Auth::login($user);

        // Regenerate session
        $request->session()->regenerate();

        // Determine fallback dashboard by role
        $roleDashboards = [
            'admin' => route('admin.dashboard'),
            'eo' => route('eo.dashboard'),
            'coach' => route('coach.dashboard'),
            'runner' => route('runner.dashboard'),
        ];
        $fallback = $roleDashboards[$user->role] ?? route('runner.dashboard');

        // Redirect to intended or fallback dashboard
        $redirectUrl = $request->get('redirect', $fallback);

        return redirect($redirectUrl)->with('success', 'Berhasil masuk sebagai ' . $user->name . ' via link token.');
    }

    private function notifyAdminsNewEo(User $eoUser): void
    {
        $admins = User::query()->where('role', 'admin')->get();
        if ($admins->isEmpty()) {
            return;
        }

        $reviewUrl = route('admin.users.index', ['role' => 'eo', 'status' => 'inactive']);
        $now = now();
        $rows = [];

        foreach ($admins as $admin) {
            $rows[] = [
                'user_id' => $admin->id,
                'type' => 'eo_registration',
                'title' => 'Pendaftaran Event Organizer Baru',
                'message' => $eoUser->name.' ('.$eoUser->email.') mendaftar sebagai Event Organizer dan menunggu verifikasi admin.',
                'reference_type' => User::class,
                'reference_id' => $eoUser->id,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        try {
            Notification::insert($rows);
        } catch (\Throwable $e) {
            Log::error('Failed creating EO registration admin notifications: '.$e->getMessage());
        }

        foreach ($admins as $admin) {
            if (! empty($admin->email)) {
                try {
                    $body = "Halo Admin,\n\n"
                        ."Ada pendaftaran akun Event Organizer baru yang membutuhkan verifikasi dan persetujuan Anda:\n"
                        ."- Nama: {$eoUser->name}\n"
                        ."- Email: {$eoUser->email}\n"
                        ."- WhatsApp: {$eoUser->phone}\n\n"
                        ."Silakan tinjau dan aktifkan akun melalui halaman Admin Users:\n{$reviewUrl}";
                    Mail::raw($body, function ($message) use ($admin, $eoUser) {
                        $message->to($admin->email)
                            ->subject('[RuangLari] Persetujuan Event Organizer Baru: '.$eoUser->name);
                    });
                } catch (\Throwable $e) {
                    Log::error('Failed sending EO registration email to admin: '.$e->getMessage());
                }
            }

            if (! empty($admin->phone)) {
                try {
                    $waMsg = "*[RuangLari] Pendaftaran Event Organizer Baru*\n\n"
                        ."Nama: *{$eoUser->name}*\n"
                        ."Email: {$eoUser->email}\n"
                        ."WhatsApp: {$eoUser->phone}\n\n"
                        ."Silakan tinjau & setujui akun EO di:\n{$reviewUrl}";
                    WhatsApp::send($admin->phone, $waMsg);
                } catch (\Throwable $e) {
                    Log::error('Failed sending EO registration WhatsApp to admin: '.$e->getMessage());
                }
            }
        }
    }
}
