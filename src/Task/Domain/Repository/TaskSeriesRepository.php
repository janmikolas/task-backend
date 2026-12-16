<?php

declare(strict_types=1);

namespace App\Task\Domain\Repository;

use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskSeriesName;

/**
 * Lists and manages a workspace's task numbering series.
 */
interface TaskSeriesRepository
{
    /**
     * Lists series available to a workspace member, with the default series first.
     *
     * @return list<array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}>|null
     */
    public function listForMember(int $userId, string $workspaceUuid): ?array;

    /**
     * Adds a series with its own prefix and unpadded numbers.
     *
     * @return array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}|null
     */
    public function createForOwner(
        int $ownerId,
        string $workspaceUuid,
        TaskSeriesPrefix $prefix,
        TaskSeriesName $name,
    ): ?array;

    /**
     * Renames an existing series in the owner's workspace.
     *
     * @return array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}|null
     */
    public function renameForOwner(
        int $ownerId,
        string $workspaceUuid,
        string $seriesUuid,
        TaskSeriesName $name,
    ): ?array;
}
