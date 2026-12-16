<?php

declare(strict_types=1);

namespace App\Tests\Workspace;

use App\Workspace\Application\CommandHandler\CreatePersonalWorkspaceHandler;
use App\Workspace\Domain\Repository\WorkspaceRepository;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the configuration required to provision a personal workspace.
 */
final class CreatePersonalWorkspaceHandlerTest extends TestCase
{
    /**
     * Rejects invalid task numbering defaults before creating a workspace.
     */
    #[DataProvider('invalidKeyConfiguration')]
    public function testRejectsInvalidTaskKeyConfiguration(string $prefix, int $digitCount): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Task keys require a prefix and a positive digit count.');

        new CreatePersonalWorkspaceHandler(self::createStub(WorkspaceRepository::class), $prefix, $digitCount);
    }

    /**
     * Provides invalid values for the two task key settings.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function invalidKeyConfiguration(): iterable
    {
        yield 'blank prefix' => [' ', 1];
        yield 'zero digits' => ['TASK-', 0];
    }
}
