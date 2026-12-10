<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdatePreferencesRequest;
use App\Http\Requests\Auth\UpdateSecurityQuestionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit');
    }

    public function updatePreferences(UpdatePreferencesRequest $request): RedirectResponse
    {
        $request->user()->update([
            'default_is_anonymous' => $request->boolean('default_is_anonymous'),
            'default_wants_sms_updates' => $request->boolean('default_wants_sms_updates'),
            'notify_status_changes' => $request->boolean('notify_status_changes'),
            'notify_replies' => $request->boolean('notify_replies'),
        ]);

        return back()->with('success', 'Preferences saved.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill(['password' => $request->validated('password')]);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->regenerate();

        return back()->with('success', 'Your password has been updated.');
    }

    public function updateSecurityQuestion(UpdateSecurityQuestionRequest $request): RedirectResponse
    {
        $request->user()->update([
            'security_question' => $request->validated('security_question'),
            'security_answer' => $request->validated('security_answer'),
        ]);

        return back()->with('success', 'Security question updated.');
    }
}
