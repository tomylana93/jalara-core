<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Inertia\Inertia;
use Laravel\Fortify\Http\Responses\LogoutResponse as FortifyLogoutResponse;
use Symfony\Component\HttpFoundation\Response;

final class LogoutResponse extends FortifyLogoutResponse
{
    public function toResponse(mixed $request): Response
    {
        Inertia::clearHistory();

        return parent::toResponse($request);
    }
}
