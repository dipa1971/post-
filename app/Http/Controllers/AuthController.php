<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TrialGuard;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // ---------- নিবন্ধন ----------

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        // ইমেইল ছোট হাতের করে নিই, যাতে Abc@x.com আর abc@x.com এক হয়
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => [
                'required',
                // rfc = ঠিকানার গড়ন ঠিক কি না, dns = ওই ডোমেইনে সত্যিই মেইল সার্ভার আছে কি না
                'email:rfc,dns',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (TrialGuard::isDisposable($value)) {
                        $fail(__('Temporary email addresses are not allowed.'));

                        return;
                    }

                    // শুধু যাচাই-করা অ্যাকাউন্টই একটা ইমেইলকে আটকে রাখে।
                    // যাচাই-না-করা অ্যাকাউন্ট নিচে মুছে নতুন করে বানানো হয়।
                    $taken = User::whereNotNull('email_verified_at')
                        ->where(function ($q) use ($value) {
                            $q->where('email', $value)
                              ->orWhere('email_normalized', TrialGuard::normalizeEmail($value));
                        })
                        ->exists();

                    if ($taken) {
                        $fail(__('This email is already registered.'));
                    }
                },
            ],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'email.email' => __('Please enter a real email address that can receive mail.'),
        ]);

        $normalized = TrialGuard::normalizeEmail($data['email']);

        try {
            $user = DB::transaction(function () use ($data, $normalized) {
                // কেউ আগে এই ইমেইল দিয়ে খুলে যাচাই করেনি (ভুল টাইপ, বা অন্যের ইমেইল দিয়ে খোলা)।
                // সেই আধখোলা অ্যাকাউন্ট মুছে আসল মালিককে নতুন করে খুলতে দিই।
                User::whereNull('email_verified_at')
                    ->where('created_at', '<', now()->subMinutes(15))
                    ->where(function ($q) use ($data, $normalized) {
                        $q->where('email', $data['email'])->orWhere('email_normalized', $normalized);
                    })
                    ->whereDoesntHave('sites')
                    ->delete();

                return User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'email_normalized' => $normalized,
                    'password' => Hash::make($data['password']),
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withInput($request->only('name', 'email'))
                ->withErrors(['email' => __('This email is already registered.')]);
        }

        // এখানে Auth::login() নেই: ইমেইল যাচাই না হওয়া পর্যন্ত কেউ ভেতরে ঢুকতে পারবে না
        $result = $this->sendVerification($user);
        session(['pending_email' => $user->email]);

        $redirect = redirect()->route('verification.notice');

        return $result === 'failed'
            ? $redirect->with('warn', __('We could not send the email right now. Press “Resend” in a minute.'))
            : $redirect;
    }

    // ---------- লগইন ----------

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim($data['email']));

        // একই ইমেইল + একই আইপি থেকে মিনিটে ৫ বারের বেশি ভুল চেষ্টা নয় (পাসওয়ার্ড আন্দাজ আটকানো)
        $key = 'login:' . sha1($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()
                ->withErrors(['email' => __('Too many sign-in attempts. Try again in :seconds seconds.', [
                    'seconds' => RateLimiter::availableIn($key),
                ])])
                ->onlyInput('email');
        }

        // শুধু ইমেইল-পাসওয়ার্ড মেলাই, এখনো লগইন করাই না
        if (!Auth::validate(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors(['email' => __('Incorrect email or password.')])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);

        $user = User::where('email', $email)->first();

        // পাসওয়ার্ড ঠিক, কিন্তু ইমেইল যাচাই হয়নি: ঢুকতে দিই না, নতুন লিংক পাঠিয়ে যাচাইয়ের পাতায় নিই
        if (!$user->hasVerifiedEmail()) {
            session(['pending_email' => $user->email]);

            $message = $this->sendVerification($user) === 'sent'
                ? __('Your email is not verified yet. We sent a new link, so check your inbox.')
                : __('Your email is not verified yet. Please check your inbox for the link.');

            return redirect()->route('verification.notice')->with('warn', $message);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->forget('pending_email');

        $response = redirect()->intended('/dashboard');

        // মোছার অনুরোধ দেওয়া থাকলে আবার লগইনেই তা বাতিল
        if ($user->deletion_requested_at !== null) {
            $user->forceFill(['deletion_requested_at' => null])->save();

            \App\Models\AuditLog::create([
                'user_id' => $user->id, 'action' => 'account_deletion_cancelled',
                'detail' => 'user #' . $user->id, 'ip' => $request->ip(),
            ]);

            $response->with('ok', __('Welcome back! Your account deletion request was cancelled.'));
        }

        return $response;
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    // ---------- ইমেইল যাচাই ----------

    // "ইনবক্স দেখুন" পাতা। লগইন না থাকলেও খোলে, কারণ নতুন ব্যবহারকারী তখনো ঢোকেননি
    public function verifyNotice(Request $request)
    {
        if ($user = $request->user()) {
            if ($user->hasVerifiedEmail()) {
                return redirect('/dashboard');
            }

            // কোনোভাবে যাচাই ছাড়া লগইন হয়ে থাকলে বের করে দিই, তারপর এই পাতা দেখাই
            $email = $user->email;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            session(['pending_email' => $email]);
        }

        $email = session('pending_email');

        if (!$email) {
            return redirect('/login');
        }

        return view('auth.verify-email', ['email' => $email]);
    }

    // ইমেইলের লিংকে ক্লিক করলে এখানে আসে। 'signed' মিডলওয়্যার লিংকের জালিয়াতি ও মেয়াদ দেখে।
    // শুধু ক্লিকে যাচাই হয় না: অন্য কেউ আপনার ইমেইলে অ্যাকাউন্ট খুলে রাখলে সে যেন ঢুকতে না পারে
    public function verifyEmail(Request $request, int $id, string $hash)
    {
        $user = $this->userFromLink($id, $hash);

        if ($user->hasVerifiedEmail()) {
            return redirect('/login')->with('ok', __('Your email is already verified. Sign in to continue.'));
        }

        return view('auth.confirm-email', ['email' => $user->email, 'action' => $request->fullUrl()]);
    }

    // লিংক + অ্যাকাউন্টের পাসওয়ার্ড, দুটোই মিললে তবে যাচাই
    public function confirmEmail(Request $request, int $id, string $hash)
    {
        $user = $this->userFromLink($id, $hash);

        if (!$user->hasVerifiedEmail()) {
            $data = $request->validate(['password' => 'required|string']);
            $key = 'verify-pass:' . $user->id;

            if (RateLimiter::tooManyAttempts($key, 5)) {
                return back()->withErrors(['password' => __('Too many sign-in attempts. Try again in :seconds seconds.', [
                    'seconds' => RateLimiter::availableIn($key),
                ])]);
            }

            if (!Hash::check($data['password'], $user->password)) {
                RateLimiter::hit($key, 60);

                return back()->withErrors(['password' => __('Incorrect password.')]);
            }

            RateLimiter::clear($key);
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect('/login')->with('ok', __('Your email is verified. Sign in to continue.'));
    }

    private function userFromLink(int $id, string $hash): User
    {
        $user = User::find($id);

        abort_unless($user && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        return $user;
    }

    public function resendVerification(Request $request)
    {
        // ঠিকানা ফর্ম থেকে নিই না, সেশন থেকে নিই। তাই কেউ অন্যের ইমেইলে মেইল পাঠাতে পারে না
        $email = session('pending_email');
        $user = $email ? User::where('email', $email)->first() : null;

        if (!$user) {
            return redirect('/login');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect('/login')->with('ok', __('Your email is already verified. Sign in to continue.'));
        }

        return match ($this->sendVerification($user)) {
            'sent' => redirect()->route('verification.notice')->with('ok', __('Verification link sent. Check your inbox.')),
            'throttled' => redirect()->route('verification.notice')->with('warn', __('Too many emails requested. Please wait a while and try again.')),
            default => redirect()->route('verification.notice')->with('warn', __('Could not send the email. Please try again later.')),
        };
    }

    // যাচাইয়ের মেইল পাঠায়। প্রতি ইমেইলে ঘণ্টায় সর্বোচ্চ ৫টা, যাতে কেউ অন্যের ইনবক্স ভরে দিতে না পারে।
    // ফেরত দেয়: sent (গেছে) | throttled (সীমা পার) | failed (মেইল সেটআপে সমস্যা)
    private function sendVerification(User $user): string
    {
        $key = 'verify-mail:' . sha1(strtolower($user->email));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return 'throttled';
        }

        RateLimiter::hit($key, 3600);

        try {
            $user->sendEmailVerificationNotification();

            return 'sent';
        } catch (\Throwable $e) {
            report($e);

            return 'failed';
        }
    }
}
