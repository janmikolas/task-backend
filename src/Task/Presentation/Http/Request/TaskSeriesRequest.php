<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Request;

use App\Shared\Presentation\Http\Request\JsonRequest;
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
     * Reads creation fields and derives a display name when the name is omitted.
     *
     * @return array{prefix: TaskSeriesPrefix, name: TaskSeriesName}
     */
    public static function forCreation(Request $request): array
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
        $name = array_key_exists('name', $fields)
            ? $fields['name']
            : TaskSeriesPrefix::defaultName($prefix->value());

        return [
            'prefix' => $prefix,
            'name' => new TaskSeriesName(is_string($name) ? $name : ''),
        ];
    }

    /**
     * Reads the required display name for a rename.
     */
    public static function forRename(Request $request): TaskSeriesName
    {
        $fields = JsonRequest::read($request, self::JSON_REQUIRED);

        if (count($fields) !== 1) {
            throw new BadRequestHttpException('Supply the task series name.');
        }

        $name = $fields['name'] ?? null;

        return new TaskSeriesName(is_string($name) ? $name : '');
    }
}
