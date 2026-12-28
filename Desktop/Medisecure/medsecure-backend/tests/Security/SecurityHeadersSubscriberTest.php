<?php

namespace App\Tests\Security;

use App\EventSubscriber\SecurityHeadersSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class SecurityHeadersSubscriberTest extends TestCase
{
    public function testSecurityHeadersAreAddedOnHttpRequest(): void
    {
        $subscriber = new SecurityHeadersSubscriber();
        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = Request::create('http://localhost/');
        $response = new Response('ok');
        $event = new ResponseEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $response);

        $subscriber->onKernelResponse($event);

        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertSame('same-origin', $response->headers->get('Cross-Origin-Opener-Policy'));
        $this->assertSame('same-origin', $response->headers->get('Cross-Origin-Resource-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Strict-Transport-Security'));
        $this->assertFalse($response->headers->has('Pragma'));
    }

    public function testHstsIsAddedOnHttpsRequest(): void
    {
        $subscriber = new SecurityHeadersSubscriber();
        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = Request::create('https://medisecure.example/');
        $response = new Response('ok');
        $event = new ResponseEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $response);

        $subscriber->onKernelResponse($event);

        $this->assertSame(
            'max-age=31536000; includeSubDomains',
            $response->headers->get('Strict-Transport-Security')
        );
    }

    public function testSensitiveRoutesDisableBrowserCache(): void
    {
        $subscriber = new SecurityHeadersSubscriber();
        $kernel = $this->createMock(HttpKernelInterface::class);

        foreach (['/admin', '/admin/service', '/dashboard', '/mon-compte', '/mes-rendez-vous', '/reserver/1', '/login', '/register'] as $path) {
            $request = Request::create('http://localhost' . $path);
            $response = new Response('secret');
            $event = new ResponseEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $response);

            $subscriber->onKernelResponse($event);

            $cacheControl = (string) $response->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl, "Missing no-store for $path");
            $this->assertStringContainsString('private', $cacheControl, "Missing private for $path");
            $this->assertSame('no-cache', $response->headers->get('Pragma'), "Missing Pragma for $path");
        }
    }

    public function testSubRequestIsIgnored(): void
    {
        $subscriber = new SecurityHeadersSubscriber();
        $kernel = $this->createMock(HttpKernelInterface::class);
        $request = Request::create('http://localhost/admin');
        $response = new Response('sub');
        $event = new ResponseEvent($kernel, $request, HttpKernelInterface::SUB_REQUEST, $response);

        $subscriber->onKernelResponse($event);

        $this->assertFalse($response->headers->has('X-Content-Type-Options'));
    }
}
