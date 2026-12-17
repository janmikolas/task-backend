<?php

declare(strict_types=1);

namespace App\Task\Presentation\Http\Response;

use App\Task\Domain\Entity\TaskSeries;

/**
 * Maps a numbering series to the fields exposed by the API.
 */
final class TaskSeriesResponse
{
    /**
     * Returns the public data for one series.
     *
     * @return array{uuid: string, name: string, prefix: string, digitCount: int, isDefault: bool}
     */
    public static function fromSeries(TaskSeries $series): array
    {
        return [
            'uuid' => $series->uuid,
            'name' => $series->name(),
            'prefix' => $series->prefix,
            'digitCount' => $series->digitCount,
            'isDefault' => $series->isDefault,
        ];
    }
}
