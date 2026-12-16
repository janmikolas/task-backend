<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\Request;

use App\Auth\Application\Command\RegisterUserCommand;
use App\Shared\Presentation\Http\Request\JsonRequest;
use Symfony\Component\HttpFoundation\Request;

/**
 * Maps JSON credentials to the input of account registration.
 */
final class CredentialsRequest
{
    public const string JSON_REQUIRED = 'Send credentials as application/json.';

    /**
     * Maps missing or non-string values to empty credentials for validation by registration.
     */
    public static function forRegistration(Request $request): RegisterUserCommand
    {
        $credentials = JsonRequest::read($request, self::JSON_REQUIRED);
        $username = $credentials['username'] ?? null;
        $password = $credentials['password'] ?? null;

        return new RegisterUserCommand(
            is_string($username) ? $username : '',
            is_string($password) ? $password : '',
        );
    }
}
