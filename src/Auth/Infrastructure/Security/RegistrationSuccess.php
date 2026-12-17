<?php

declare(strict_types=1);

namespace App\Auth\Infrastructure\Security;

use App\Auth\Domain\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Security\Http\Authentication\AuthenticationSuccessHandler;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;

/** Issues the configured authentication cookie for a newly registered account. */
final readonly class RegistrationSuccess
{
    /** Receives the same JWT success handler used by password login. */
    public function __construct(
        #[Autowire(service: 'lexik_jwt_authentication.handler.authentication_success')]
        private AuthenticationSuccessHandler $authentication,
    ) {
    }

    /**
     * Signs in the account and attaches its public data to the response.
     *
     * @param array{id: int, username: string} $data
     */
    public function __invoke(User $user, array $data): Response
    {
        return $this->authentication->handleAuthenticationSuccess(new SymfonyUser($user), data: $data);
    }
}
