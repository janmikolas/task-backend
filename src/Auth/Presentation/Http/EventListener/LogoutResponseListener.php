<?php

declare(strict_types=1);

namespace App\Auth\Presentation\Http\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Defines the HTTP response for the API firewall's logout action.
 */
final class LogoutResponseListener
{
    /**
     * Returns HTTP 204 before the framework's default redirect listener.
     */
    #[AsEventListener(priority: 65, dispatcher: 'security.event_dispatcher.api')]
    public function onLogout(LogoutEvent $event): void
    {
        $event->setResponse(new Response(status: Response::HTTP_NO_CONTENT));
    }
}
