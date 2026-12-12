<?php

namespace App\Presentation\Http\Middleware;

use App\BLL\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticated
{
    public function __construct(private readonly AuthService $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->session()->get('auth_user_id');

        if (! $userId) {
            return $request->expectsJson()
                ? response()->json(['message' => 'يرجى تسجيل الدخول أولاً.'], 401)
                : redirect()->route('login');
        }

        $user = $this->auth->getActiveUserById((int) $userId);
        if (! $user) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'انتهت الجلسة أو تم إيقاف الحساب.'], 401)
                : redirect()->route('login')->withErrors(['username' => 'انتهت الجلسة أو تم إيقاف الحساب.']);
        }

        $request->attributes->set('currentUser', $user);
        View::share('currentUser', $user);

        return $next($request);
    }
}
