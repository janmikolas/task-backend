<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Tests\Support\ApiTestCase;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Exercises task creation with overlapping requests on separate PostgreSQL connections.
 *
 * @phpstan-type Worker array{process: resource, output: resource, errors: resource}
 */
final class ConcurrentTaskCreationApiTest extends ApiTestCase
{
    private const int WAIT_NANOSECONDS = 10 * 1000 * 1000 * 1000;

    private const int POLL_MICROSECONDS = 10 * 1000;

    /** Both requests wait for the same series, then receive consecutive keys. */
    public function testConcurrentRequestsAllocateConsecutiveTaskKeys(): void
    {
        $username = 'concurrent-task-owner';
        $this->register($username);
        $workspace = $this->ownerWorkspaceUuid();
        $schema = $this->commitFixtures();
        $entities = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entities);
        $connection = $entities->getConnection();
        $workers = [];

        $connection->beginTransaction();

        try {
            // Hold the series lock until both requests actually reach it.
            $series = $connection->fetchOne(
                'SELECT uuid FROM jm_task_series WHERE workspace_uuid = ? AND is_default FOR UPDATE',
                [$workspace],
            );
            self::assertIsString($series);

            foreach (['First request', 'Second request'] as $index => $title) {
                $name = $schema . '-' . $index;
                $workers[$name] = self::startWorker($schema, $name, $workspace, $username, $title);
            }

            self::waitForSeriesLock($connection, $workers);
            $connection->commit();

            $returnedKeys = array_map(self::createdKey(...), $workers);
            sort($returnedKeys);
            self::assertSame(['TASK-1', 'TASK-2'], $returnedKeys);

            $tasks = $connection->fetchAllAssociative(
                'SELECT task_key, title FROM jm_task WHERE task_series_uuid = ? ORDER BY task_number',
                [$series],
            );
            self::assertSame(['TASK-1', 'TASK-2'], array_column($tasks, 'task_key'));
            self::assertEqualsCanonicalizing(['First request', 'Second request'], array_column($tasks, 'title'));
        } finally {
            foreach ($workers as $worker) {
                if (proc_get_status($worker['process'])['running']) {
                    proc_terminate($worker['process']);
                }

                proc_close($worker['process']);
                fclose($worker['output']);
                fclose($worker['errors']);
            }

            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
        }
    }

    /**
     * Starts an independent authenticated request with its own kernel and database connection.
     *
     * @return Worker
     */
    private static function startWorker(
        string $schema,
        string $name,
        string $workspace,
        string $username,
        string $title,
    ): array {
        $output = tmpfile();
        $errors = tmpfile();
        self::assertIsResource($output);
        self::assertIsResource($errors);
        $process = proc_open(
            [
                PHP_BINARY,
                __DIR__ . '/../Support/create_task_request.php',
                $schema,
                $name,
                $workspace,
                $username,
                self::PASSWORD,
                $title,
            ],
            [
                1 => $output,
                2 => $errors,
            ],
            $pipes,
            env_vars: [
                'APP_ENV' => 'test',
            ] + getenv(),
        );
        self::assertIsResource($process);

        return [
            'process' => $process,
            'output' => $output,
            'errors' => $errors,
        ];
    }

    /**
     * Checks PostgreSQL's live lock waits before letting either request proceed.
     *
     * @param array<string, Worker> $workers
     */
    private static function waitForSeriesLock(Connection $connection, array $workers): void
    {
        [$first, $second] = array_keys($workers);
        $deadline = hrtime(true) + self::WAIT_NANOSECONDS;
        $waitQuery = <<<'SQL'
            SELECT count(*) FROM pg_stat_activity
            WHERE application_name IN (?, ?)
              AND wait_event_type = 'Lock'
              AND query ILIKE 'SELECT%jm_task_series%FOR UPDATE%'
            SQL;

        do {
            foreach ($workers as $worker) {
                if (proc_get_status($worker['process'])['running']) {
                    continue;
                }

                self::fail(self::workerErrors($worker));
            }

            $connection->fetchOne('SELECT pg_stat_clear_snapshot()');
            $waiting = $connection->fetchOne($waitQuery, [$first, $second]);

            if ($waiting === 2 || $waiting === '2') {
                return;
            }

            usleep(self::POLL_MICROSECONDS);
        } while (hrtime(true) < $deadline);

        self::fail('Both task requests must wait at the series row lock before it is released.');
    }

    /**
     * Waits for a successful worker and reads the key returned by HTTP creation.
     *
     * @param Worker $worker
     */
    private static function createdKey(array $worker): string
    {
        $deadline = hrtime(true) + self::WAIT_NANOSECONDS;

        do {
            $status = proc_get_status($worker['process']);

            if (!$status['running']) {
                self::assertSame(0, $status['exitcode'], self::workerErrors($worker));
                rewind($worker['output']);
                $body = stream_get_contents($worker['output']);
                self::assertIsString($body);
                $task = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
                self::assertIsArray($task);
                self::assertIsString($task['key']);

                return $task['key'];
            }

            usleep(self::POLL_MICROSECONDS);
        } while (hrtime(true) < $deadline);

        self::fail('The task request did not finish after releasing the series lock.');
    }

    /**
     * Reads subprocess diagnostics for an assertion failure.
     *
     * @param Worker $worker
     */
    private static function workerErrors(array $worker): string
    {
        rewind($worker['errors']);

        $errors = stream_get_contents($worker['errors']);

        return is_string($errors) && $errors !== '' ? $errors : 'The request worker stopped unexpectedly.';
    }
}
