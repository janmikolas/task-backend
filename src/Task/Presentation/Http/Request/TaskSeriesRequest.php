<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Request;

use App\Shared\Presentation\Http\Request\JsonRequest;
use App\Task\Application\Command\CreateTaskSeriesCommand;
use App\Task\Application\Command\RenameTaskSeriesCommand;
use App\Task\Domain\TaskSeriesPrefix;
use App\Task\Domain\ValueObject\TaskSeriesName;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Validates task series request bodies at the HTTP boundary.
 */
final class TaskSeriesRequest
{
    private const string JSON_REQUIRED = 'Send the task series as application/json.';

    /**
     * Maps the prefix and optional display name to the creation command.
     */
    public static function forCreation(Request $request, int $ownerId, string $workspaceUuid): CreateTaskSeriesCommand
    {
        $fields = JsonRequest::read($request, self::JSON_REQUIRED);
        $allowedFields = [
            'prefix' => true,
            'name' => true,
        ];

        if (array_diff_key($fields, $allowedFields) !== []) {
            throw new BadRequestHttpException('Supply a task series prefix and an optional name.');
        }

        $code = $fields['prefix'] ?? null;
        $prefix = new TaskSeriesPrefix(is_string($code) ? $code : '');
        $name = array_key_exists('name', $fields) ? self::readName($fields['name']) : null;

        return new CreateTaskSeriesCommand($ownerId, $workspaceUuid, $prefix, $name);
    }

    /**
     * Maps the required display name to the rename command.
     */
    public static function forRename(
        Request $request,
        int $ownerId,
        string $workspaceUuid,
        string $seriesUuid,
    ): RenameTaskSeriesCommand {
        $fields = JsonRequest::read($request, self::JSON_REQUIRED);

        if (count($fields) !== 1) {
            throw new BadRequestHttpException('Supply the task series name.');
        }

        return new RenameTaskSeriesCommand(
            $ownerId,
            $workspaceUuid,
            $seriesUuid,
            self::readName($fields['name'] ?? null),
        );
    }

    /** Maps a supplied label to a validated domain name. */
    private static function readName(mixed $value): TaskSeriesName
    {
        return new TaskSeriesName(is_string($value) ? $value : '');
    }
}
