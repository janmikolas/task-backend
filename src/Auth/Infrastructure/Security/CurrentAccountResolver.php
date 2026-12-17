<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Security;

use App\Auth\Domain\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsTargetedValueResolver;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Supplies the domain account for an authenticated request. */
#[AsTargetedValueResolver('current_account')]
final readonly class CurrentAccountResolver implements ValueResolverInterface
{
    /** Receives the security token storage for the current request. */
    public function __construct(private TokenStorageInterface $tokens)
    {
    }

    /**
     * Extracts the account from the authenticated security user.
     *
     * @return array{User}
     */
    public function resolve(Request $request, ArgumentMetadata $argument): array
    {
        $user = $this->tokens->getToken()?->getUser();

        if (!$user instanceof SymfonyUser) {
            throw new AccessDeniedException('The request does not have an authenticated account.');
        }

        return [$user->account];
    }
}
