<?php

namespace App\Presentation\Http\Controllers;

use App\BLL\Exceptions\AuthorizationException;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Services\AuthService;
use App\Presentation\Http\Controllers\Concerns\ResolvesActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController
{
    use ResolvesActor;

    public function __construct(private readonly AuthService $auth) {}

    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('auth_user_id')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'يرجى إدخال اسم المستخدم.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        try {
            $user = $this->auth->attemptLogin($validated['username'], $validated['password']);
            $request->session()->regenerate();
            $request->session()->put('auth_user_id', $user->userId);

            return redirect()->route('dashboard')->with('success', "مرحباً بك، {$user->fullName}");
        } catch (BusinessRuleException|AuthorizationException $e) {
            return back()->withInput(['username' => $validated['username']])->with('error', $e->getMessage());
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('auth_user_id');
        if ($userId && ($user = $this->auth->getActiveUserById((int) $userId))) {
            $this->auth->recordLogout($user);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }
}
