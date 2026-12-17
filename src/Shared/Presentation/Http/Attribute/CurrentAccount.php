<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\Attribute;

use Attribute;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;

/** Marks an argument that receives the authenticated domain account. */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class CurrentAccount extends ValueResolver
{
    /** Selects the resolver for the authenticated account. */
    public function __construct()
    {
        parent::__construct('current_account');
    }
}
