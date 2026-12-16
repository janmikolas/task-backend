<?php

declare(strict_types=1);

namespace App\Auth\Domain\Repository;

use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Exception\UsernameAlreadyTaken;

/**
 * Defines account persistence for registration.
 */
interface UserRepository
{
    /**
     * Stores a new account and assigns its identifier.
     *
     * @throws UsernameAlreadyTaken
     */
    public function add(User $user): void;
}
