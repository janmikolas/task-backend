<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\Response;

use App\Auth\Domain\Entity\User;
use LogicException;

/**
 * Maps an account to the public attributes returned by the authentication API.
 */
final class UserResponse
{
    /**
     * Returns the public data for a persisted account.
     *
     * @return array{id: int, username: string}
     */
    public static function fromUser(User $user): array
    {
        $id = $user->getId();

        if ($id === null) {
            throw new LogicException('A user must be persisted before it can be returned from the API.');
        }

        return [
            'id' => $id,
            'username' => $user->getUserIdentifier(),
        ];
    }
}
