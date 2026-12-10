<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(ForgotPasswordRequest $request): RedirectResponse
    {
        $request->session()->put('password_reset_email', $request->validated('email'));

        return redirect()->route('password.reset');
    }

    public function resetForm(Request $request): View|RedirectResponse
    {
        $user = $this->resetUser($request);

        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'Enter your account email first.']);
        }

        return view('auth.reset-password', [
            'email' => $user->email,
            'question' => $user->securityQuestionText(),
        ]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $user = $request->resetUser();

        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'Enter your account email first.']);
        }

        $user->forceFill(['password' => $request->validated('password')]);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->forget('password_reset_email');

        return redirect()->route('login')->with('success', 'Your password has been reset. Sign in with your new password.');
    }

    private function resetUser(Request $request): ?User
    {
        $email = $request->session()->get('password_reset_email');

        return $email ? User::where('email', $email)->first() : null;
    }
}
