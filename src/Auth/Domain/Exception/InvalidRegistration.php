<?php

declare(strict_types=1);

namespace App\Auth\Domain\Exception;

use DomainException;

/**
 * Indicates that the registration credentials violate an account rule.
 */
final class InvalidRegistration extends DomainException
{
}
