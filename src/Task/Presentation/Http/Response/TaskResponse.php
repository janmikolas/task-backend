<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Response;

use App\Task\Domain\Entity\Task;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Maps a task to the public attributes returned from the API.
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
}
