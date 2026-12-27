<?php
namespace App\EventSubscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
final class CorsSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return [KernelEvents::RESPONSE => 'onResponse']; }
    public function onResponse(ResponseEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) return;
        $origin = $event->getRequest()->headers->get('Origin');
        $configured = $_SERVER['CORS_ALLOWED_ORIGINS'] ?? getenv('CORS_ALLOWED_ORIGINS') ?: 'http://localhost:5173';
        $allowed = array_filter(array_map('trim', explode(',', (string) $configured)));
        if ($origin && in_array($origin, $allowed, true)) $event->getResponse()->headers->set('Access-Control-Allow-Origin', $origin);
        $event->getResponse()->headers->set('Vary', 'Origin');
        $event->getResponse()->headers->set('Access-Control-Allow-Headers', 'Content-Type, X-Tenant-Id, Authorization');
        $event->getResponse()->headers->set('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    }
}
