<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives the @laravel/passkeys JSON client its documented JSON redirect contract
 * and sends browser-form ceremonies to the Customer OS entrypoint as well.
 */
final class CustomerPasskeyLoginResponse implements PasskeyLoginResponseContract
{
    public function toResponse($request): Response
    {
        $redirect = url('/account');

        if ($request instanceof Request && $request->wantsJson()) {
            return new JsonResponse(['redirect' => $redirect]);
        }

        return new RedirectResponse($redirect);
    }
}
