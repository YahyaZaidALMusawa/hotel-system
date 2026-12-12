<?php

namespace App\Presentation\Http\Middleware;

use App\BLL\DTOs\UserDTO;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        /** @var UserDTO|null $user */
        $user = $request->attributes->get('currentUser');

        if (! $user || ! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'ليس لديك الصلاحية للوصول إلى هذا المورد.'], 403);
            }

            return redirect()
                ->route('dashboard')
                ->with('error', 'ليس لديك الصلاحية الكافية لتنفيذ هذا الإجراء.');
        }

        return $next($request);
    }
}
