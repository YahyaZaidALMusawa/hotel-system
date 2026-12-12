<?php

namespace App\Presentation\Http\Controllers\Concerns;

use App\BLL\DTOs\UserDTO;
use App\BLL\Exceptions\AuthorizationException;
use App\BLL\Exceptions\BusinessRuleException;
use App\BLL\Exceptions\EntityNotFoundException;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait ResolvesActor
{
    protected function actor(Request $request): UserDTO
    {
        /** @var UserDTO $user */
        $user = $request->attributes->get('currentUser');

        return $user;
    }

    protected function handleAction(Closure $action, string $successMessage, ?string $redirectRoute = null, array $routeParams = []): RedirectResponse
    {
        try {
            $action();

            $redirect = $redirectRoute
                ? redirect()->route($redirectRoute, $routeParams)
                : back();

            return $redirect->with('success', $successMessage);
        } catch (BusinessRuleException|AuthorizationException|EntityNotFoundException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
