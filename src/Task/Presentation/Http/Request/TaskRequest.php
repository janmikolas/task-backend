<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Request;

use App\Shared\Presentation\Http\Request\JsonRequest;
use App\Task\Application\Command\CreateTaskCommand;
use App\Task\Application\Command\UpdateTaskCommand;
use App\Task\Domain\Exception\InvalidTaskField;
use App\Task\Domain\Exception\TaskFieldErrorCode;
use App\Task\Domain\ValueObject\TaskDescription;
use App\Task\Domain\ValueObject\TaskTitle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Requirement\Requirement;

use function preg_match;
use function trim;

/**
 * Validates task request bodies at the HTTP boundary.
 */
final class TaskRequest
{
    public const string RESOURCE_UUID_PATTERN = '[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}';

    private const string JSON_REQUIRED = 'Send task fields as application/json.';

    /**
     * Reads the optional series identifier used to filter the task list.
     */
    public static function seriesFilter(Request $request): ?string
    {
        $seriesUuid = $request->query->has('seriesUuid') ? $request->query->getString('seriesUuid') : null;

        if ($seriesUuid !== null && preg_match('/\A' . self::RESOURCE_UUID_PATTERN . '\z/', $seriesUuid) !== 1) {
            throw new BadRequestHttpException('Select a task series by its UUID.');
        }

        return $seriesUuid;
    }

    /**
     * Maps the workspace and initial task fields to the application command.
     */
    public static function forCreation(Request $request, int $userId, string $workspaceUuid): CreateTaskCommand
    {
        $fields = JsonRequest::read($request, self::JSON_REQUIRED);
        $unknownFields = array_diff_key($fields, [
            'title' => true,
            'description' => true,
            'seriesUuid' => true,
        ]);

        if ($unknownFields !== []) {
            throw new BadRequestHttpException('Unknown task fields.');
        }

        $seriesUuid = $fields['seriesUuid'] ?? null;
        $uuidPattern = '/\A' . Requirement::UUID . '\z/i';

        if ($seriesUuid !== null && (!is_string($seriesUuid) || preg_match($uuidPattern, $seriesUuid) !== 1)) {
            throw new BadRequestHttpException('Select a task series by its UUID.');
        }

        $title = self::readTitle($fields['title'] ?? null);
        $description = array_key_exists('description', $fields) ? self::readDescription($fields['description']) : null;

        return new CreateTaskCommand(
            userId: $userId,
            workspaceUuid: $workspaceUuid,
            title: $title,
            description: $description,
            seriesUuid: $seriesUuid,
        );
    }

    /**
     * Maps the editable fields and the expected version to the application command.
     */
    public static function forUpdate(
        Request $request,
        int $userId,
        string $workspaceUuid,
        string $taskUuid,
    ): UpdateTaskCommand {
        $fields = JsonRequest::read($request, self::JSON_REQUIRED);
        $unknownFields = array_diff_key($fields, [
            'title' => true,
            'description' => true,
            'done' => true,
        ]);

        if ($fields === [] || $unknownFields !== []) {
            throw new BadRequestHttpException('Supply one or more editable task fields.');
        }

        $title = array_key_exists('title', $fields) ? self::readTitle($fields['title']) : null;
        $description = array_key_exists('description', $fields) ? self::readDescription($fields['description']) : null;
        $done = null;

        if (array_key_exists('done', $fields)) {
            $done = $fields['done'];

            if (!is_bool($done)) {
                throw new BadRequestHttpException('Completion must be a boolean value.');
            }
        }

        return new UpdateTaskCommand(
            userId: $userId,
            workspaceUuid: $workspaceUuid,
            taskUuid: $taskUuid,
            title: $title,
            description: $description,
            done: $done,
            expectedVersion: self::expectedVersion($request),
        );
    }

    /**
     * Reads the task version from the optional strong entity tag.
     */
    private static function expectedVersion(Request $request): ?int
    {
        $tag = $request->headers->get('If-Match');

        if ($tag === null) {
            return null;
        }

        if (preg_match('/\A"([1-9][0-9]*)"\z/', trim($tag), $matches) === 1) {
            $version = filter_var($matches[1], FILTER_VALIDATE_INT);

            if (is_int($version)) {
                return $version;
            }
        }

        throw new BadRequestHttpException('Send a single quoted task version in If-Match.');
    }

    /**
     * Maps the title to a validated domain value.
     */
    private static function readTitle(mixed $value): TaskTitle
    {
        if (!is_string($value)) {
            throw InvalidTaskField::forCode(TaskFieldErrorCode::TitleInvalid);
        }

        return new TaskTitle($value);
    }

    /**
     * Maps a supplied description to a validated domain value.
     */
    private static function readDescription(mixed $value): TaskDescription
    {
        if (!is_string($value)) {
            throw InvalidTaskField::forCode(TaskFieldErrorCode::DescriptionInvalid);
        }

        return new TaskDescription($value);
    }
}
