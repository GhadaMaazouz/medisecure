<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Ajoute des en-têtes HTTP de sécurité sur les réponses principales.
 */
final class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    private const SENSITIVE_PATH_PREFIXES = [
        '/admin',
        '/dashboard',
        '/mon-compte',
        '/mes-rendez-vous',
        '/reserver',
        '/login',
        '/register',
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        // CSP stricte sur script-src (aucun 'unsafe-inline', aucun CDN JS externe : Tabler & LiveDoc sont locaux).
        if (!$headers->has('Content-Security-Policy')) {
            $headers->set(
                'Content-Security-Policy',
                implode('; ', [
                    "default-src 'self'",
                    "script-src 'self'",
                    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                    "img-src 'self' data: blob:",
                    "font-src 'self' https://fonts.gstatic.com data:",
                    "connect-src 'self'",
                    "frame-ancestors 'none'",
                    "base-uri 'self'",
                    "form-action 'self'",
                    "object-src 'none'",
                ])
            );
        }

        // Phase de test Report-Only pour retirer 'unsafe-inline' de style-src après vérification navigateur.
        if (!$headers->has('Content-Security-Policy-Report-Only')) {
            $headers->set(
                'Content-Security-Policy-Report-Only',
                implode('; ', [
                    "default-src 'self'",
                    "script-src 'self'",
                    "style-src 'self' https://fonts.googleapis.com",
                    "img-src 'self' data: blob:",
                    "font-src 'self' https://fonts.gstatic.com data:",
                    "connect-src 'self'",
                    "frame-ancestors 'none'",
                    "base-uri 'self'",
                    "form-action 'self'",
                    "object-src 'none'",
                ])
            );
        }

        // HSTS uniquement en HTTPS afin de ne pas bloquer l'environnement local HTTP.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Empêche la mise en cache navigateur des pages authentifiées ou sensibles.
        $path = $request->getPathInfo();
        foreach (self::SENSITIVE_PATH_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                $headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
                $headers->set('Pragma', 'no-cache');
                break;
            }
        }
    }
}
