<?php

declare(strict_types=1);

namespace App\Tests\Task;

use App\Task\Domain\Exception\InvalidTaskField;
use App\Task\Domain\Exception\TaskFieldErrorCode;
use App\Task\Presentation\Http\EventListener\TaskFieldErrorListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Throwable;

/** Verifies which errors reach the task validation response handler. */
final class TaskFieldErrorListenerTest extends TestCase
{
    /** Leaves errors without a public task validation code to Symfony's default handling. */
    #[DataProvider('otherErrors')]
    public function testLeavesOtherErrorsForSymfony(Throwable $error): void
    {
        $event = self::exceptionEvent($error);
        $listener = new TaskFieldErrorListener();

        $listener($event);

        self::assertNull($event->getResponse());
    }

    /** Renders the public task field code alongside its fallback message. */
    public function testRendersCodedTaskFieldErrors(): void
    {
        $event = self::exceptionEvent(InvalidTaskField::forCode(TaskFieldErrorCode::TitleInvalid));
        $listener = new TaskFieldErrorListener();

        $listener($event);

        $response = $event->getResponse();
        self::assertInstanceOf(JsonResponse::class, $response);
        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString(
            '{"message":"Enter a non-empty task title.","errorCode":"task_title_invalid"}',
            (string) $response->getContent(),
        );
    }

    /**
     * Supplies errors handled by other listeners.
     *
     * @return iterable<string, array{Throwable}>
     */
    public static function otherErrors(): iterable
    {
        yield 'HTTP error' => [new NotFoundHttpException()];
        yield 'task validation error without a public code' => [new InvalidTaskField('Invalid task series.')];
    }

    /** Constructs a new main-request exception event. */
    private static function exceptionEvent(Throwable $error): ExceptionEvent
    {
        return new ExceptionEvent(
            self::createStub(HttpKernelInterface::class),
            Request::create('/'),
            HttpKernelInterface::MAIN_REQUEST,
            $error,
        );
    }
}
