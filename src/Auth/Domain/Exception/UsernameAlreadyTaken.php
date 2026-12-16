<?php

declare(strict_types=1);

namespace App\Auth\Domain\Exception;

use DomainException;

/**
 * Indicates that an account already exists for the requested username.
 */
final class UsernameAlreadyTaken extends DomainException
{
}
