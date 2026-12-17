<?php

declare(strict_types=1);

namespace App\Workspace\Presentation\Http\Request;

use App\Shared\Presentation\Http\Request\JsonRequest;
use App\Workspace\Domain\WorkspaceMemberRole;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Maps membership requests to the workspace role they assign.
 */
final class WorkspaceMemberRequest
{
    public const string USERNAME_PATTERN = '[a-zA-Z0-9._-]{3,30}';

    /** Reads an optional exact username to filter the member list. */
    public static function usernameFilter(Request $request): ?string
    {
        $username = $request->query->has('username') ? $request->query->getString('username') : null;

        if ($username !== null && preg_match('/\A' . self::USERNAME_PATTERN . '\z/', $username) !== 1) {
            throw new BadRequestHttpException('Select a member by their registered username.');
        }

        return $username;
    }

    /**
     * Uses the viewer role when adding a member without a body.
     */
    public static function forAddition(Request $request): WorkspaceMemberRole
    {
        return $request->getContent() === '' ? WorkspaceMemberRole::Viewer : self::role($request);
    }

    /**
     * Reads an explicitly assignable workspace role from the JSON body.
     */
    public static function role(Request $request): WorkspaceMemberRole
    {
        $fields = JsonRequest::read($request, 'Send the workspace role as application/json.');
        $value = $fields['role'] ?? null;
        $role = is_string($value) ? WorkspaceMemberRole::tryFrom($value) : null;

        if (count($fields) !== 1 || $role === null) {
            throw new BadRequestHttpException('Choose viewer or editor as the workspace role.');
        }

        return $role;
    }
}
