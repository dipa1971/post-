<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\AccountPurger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    public function show()
    {
        return view('account');
    }

    // মোছার অনুরোধ: সাথে সাথে মোছা হয় না, অপেক্ষার সময় শেষে accounts:purge মুছবে।
    // এর মধ্যে আবার লগইন করলে অনুরোধ বাতিল হয়।
    public function destroy(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);

        $user = $request->user();

        // একমাত্র অ্যাডমিন নিজেকে মুছে সিস্টেম আটকে ফেলতে পারবে না
        if ($user->isAdmin()) {
            return back()->withErrors(['password' => __('An admin account cannot be deleted here.')]);
        }

        $user->forceFill(['deletion_requested_at' => now()])->save();

        AuditLog::create([
            'user_id' => $user->id, 'action' => 'account_deletion_requested',
            'detail' => 'user #' . $user->id, 'ip' => $request->ip(),
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('ok', __('Your deletion request was received. Your data will be deleted permanently in :days days. Sign in again before then to cancel.', [
            'days' => AccountPurger::GRACE_DAYS,
        ]));
    }
}
