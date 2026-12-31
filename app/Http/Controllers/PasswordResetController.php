<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email|max:255']);

        Password::sendResetLink($request->only('email'));

        // ইমেইল নিবন্ধিত থাকুক বা না থাকুক, একই বার্তা (কে সদস্য তা যেন বোঝা না যায়)
        return back()->with('ok', __('If that email is registered, a password reset link has been sent.'));
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:255',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            // রিসেট লিংক ইনবক্সে এসেছে মানেই ইমেইল ঠিক
            if (!$user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect('/login')->with('ok', __('Your password was changed. Please sign in.'));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __('This reset link is invalid or has expired.')]);
    }
}
