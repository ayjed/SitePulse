<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serialize session reads and writes through logout and rotation. Local OS locks
 * are released on worker exit and cannot expire while a request is still active.
 */
final class StartOwnerSession extends StartSession
{
    private const SKIP_SAVE = 'sitepulse.skip_session_save';

    protected function handleStatefulRequest(Request $request, $session, Closure $next)
    {
        $driver = $this->manager->getSessionConfig()['driver'];
        if ($driver === 'array' && app()->environment('testing')) {
            return parent::handleStatefulRequest($request, $session, $next);
        }

        abort_unless(in_array($driver, ['database', 'file'], true), 503, 'Unsupported session storage.');

        // New requests without a valid inbound ID already have a unique new ID.
        if ($request->cookies->get($session->getName()) !== $session->getId()) {
            return parent::handleStatefulRequest($request, $session, $next);
        }

        $directory = storage_path('framework/session-locks');
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            abort(503, 'Session temporarily unavailable.');
        }

        // Bound the number of files and never unlink them while workers are active.
        $stripe = substr(hash('sha256', $session->getId()), 0, 2);
        $file = @fopen($directory.'/'.$stripe.'.lock', 'c+b');
        abort_if($file === false, 503, 'Session temporarily unavailable.');

        try {
            $until = hrtime(true) + 3_000_000_000;
            do {
                if (flock($file, LOCK_EX | LOCK_NB, $wouldBlock)) {
                    return parent::handleStatefulRequest($request, $session, $next);
                }

                if (! $wouldBlock) {
                    break;
                }
                usleep(25_000);
            } while (hrtime(true) < $until);
        } finally {
            fclose($file);
        }

        abort(503, 'Session temporarily unavailable.');
    }

    protected function storeCurrentUrl(Request $request, $session)
    {
        if (! $request->routeIs('owner-session.*')) {
            parent::storeCurrentUrl($request, $session);
        }
    }

    protected function collectGarbage(Session $session)
    {
        if (! request()->routeIs('owner-session.status')) {
            parent::collectGarbage($session);
        }
    }

    protected function addCookieToResponse(Response $response, Session $session)
    {
        $request = request();
        if ($request->routeIs('owner-session.*')) {
            $config = $this->manager->getSessionConfig();
            $response->headers->removeCookie('XSRF-TOKEN', $config['path'], $config['domain']);
        }

        if ($request->routeIs('owner-session.status')
            || ($request->routeIs('owner-session.extend') && $response->getStatusCode() >= 400)
        ) {
            $request->attributes->set(self::SKIP_SAVE, true);

            return;
        }

        parent::addCookieToResponse($response, $session);
    }

    protected function saveSession($request)
    {
        if (! $request->attributes->get(self::SKIP_SAVE)) {
            parent::saveSession($request);
        }
    }
}
