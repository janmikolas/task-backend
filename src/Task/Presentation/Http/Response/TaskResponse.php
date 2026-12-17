<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Response;

use App\Task\Application\Dto\TaskHistoryItem;
use App\Task\Domain\Entity\Task;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Maps tasks and their history to the public API fields.
 */
final class TaskResponse
{
    /**
     * Includes the current version as an ETag when returning an existing task.
     */
    public static function withVersion(Task $task): JsonResponse
    {
        $response = new JsonResponse(self::fromTask($task));
        $response->setEtag((string) $task->version);

        return $response;
    }

    /**
     * Returns the task's public data.
     *
     * @return array{uuid: string, key: string, title: string, description: string, done: bool, version: int}
     */
    public static function fromTask(Task $task): array
    {
        return [
            'uuid' => $task->uuid,
            'key' => $task->key,
            'title' => $task->title,
            'description' => $task->description,
            'done' => $task->done,
            'version' => $task->version,
        ];
    }

    /**
     * Returns the history item's public data with a formatted timestamp.
     *
     * @return array{
     *     version: int,
     *     author: string,
     *     changedAt: string,
     *     changes: list<array{field: 'title'|'description'|'done', before: string|bool, after: string|bool}>,
     * }
     */
    public static function fromHistoryItem(TaskHistoryItem $revision): array
    {
        return [
            'version' => $revision->version,
            'author' => $revision->author,
            'changedAt' => $revision->changedAt->format(DATE_ATOM),
            'changes' => $revision->changes,
        ];
    }
}
