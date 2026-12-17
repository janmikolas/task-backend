<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\Event\RateLimitExceededEvent;

use function max;

/**
 * Reports login throttling through the API's standard HTTP error response.
 */
#[AsEventListener(dispatcher: 'security.event_dispatcher.login')]
final class LoginRateLimitListener
{
    /**
     * Converts the firewall's rate limit into a 429 with Retry-After in seconds.
     */
    public function __invoke(RateLimitExceededEvent $event): never
    {
        $seconds = $event->getRateLimit()->getRetryAfter()->getTimestamp() - time();

        throw new TooManyRequestsHttpException(max(1, $seconds));
    }
}
