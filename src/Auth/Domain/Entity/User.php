<?php

declare(strict_types=1);

namespace App\Auth\Domain\Entity;

use App\Auth\Domain\Exception\InvalidRegistration;
use LogicException;

use function preg_match;

/**
 * A user account that owns private data.
 */
final class User
{
    /**
     * Internal account identifier.
     */
    private ?int $id = null;

    /**
     * Hash stored for authentication.
     */
    private string $password = '';

    /**
     * Creates an account with the selected username.
     */
    public function __construct(private readonly string $username)
    {
        if (preg_match('/\A[a-zA-Z0-9._-]{3,30}\z/', $username) !== 1) {
            throw new InvalidRegistration(
                'Use 3 to 30 letters, digits, dots, underscores or hyphens for the username.',
            );
        }
    }

    /**
     * Returns the identifier assigned when the account is saved.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Returns the identifier for an operation that requires a persisted account.
     */
    public function persistedId(): int
    {
        return $this->id ?? throw new LogicException('A persisted account must have an identifier.');
    }

    /**
     * Returns the account's username.
     *
     * @return non-empty-string
     */
    public function getUserIdentifier(): string
    {
        if ($this->username === '') {
            throw new LogicException('A user must have a username.');
        }

        return $this->username;
    }

    /**
     * Returns the stored password hash.
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * Stores the hash of the account password.
     */
    public function setPasswordHash(string $hash): void
    {
        $this->password = $hash;
    }
}
