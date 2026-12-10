<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Notifications\AccountPendingApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $user = $request->user();

        return redirect()->intended($user->isAdmin() ? route('admin.index') : route('dashboard'));
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $idPhotoPath = $request->file('valid_id_photo')->store('identity-documents', 'local');

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'],
            'valid_id_photo_path' => $idPhotoPath,
            'email' => $validated['email'],
            'security_question' => $validated['security_question'],
            'security_answer' => $validated['security_answer'],
            'password' => $validated['password'],
            'role' => 'resident',
            'account_status' => 'pending',
        ]);

        Notification::send(User::admins()->get(), new AccountPendingApproval($user));

        return redirect()->route('login')->with('account_pending', true);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}
