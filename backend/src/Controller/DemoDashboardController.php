<?php
namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class DemoDashboardController
{
    public function __construct(private Connection $connection) {}

    #[Route('/api/demo/dashboard/metrics', methods: ['GET'])]
    public function metrics(): JsonResponse
    {
        if ((string)getenv('SIP_PROVIDER') !== 'test') return new JsonResponse(['error'=>'Demo endpoints are disabled'],404);
        $tenant='demo-tenant'; $day=date('Y-m-d');
        return new JsonResponse(['mode'=>'test','metrics'=>[
            'active_calls'=>(int)$this->connection->fetchOne("SELECT COUNT(*) FROM call_sessions WHERE tenant_id=:tenant AND status IN ('ringing','connected')",['tenant'=>$tenant]),
            'appointments_today'=>(int)$this->connection->fetchOne('SELECT COUNT(*) FROM appointments WHERE tenant_id=:tenant AND DATE(starts_at)=:day AND status IN (\'reserved\',\'confirmed\')',['tenant'=>$tenant,'day'=>$day]),
            'callback_requests_open'=>(int)$this->connection->fetchOne("SELECT COUNT(*) FROM callback_requests WHERE tenant_id=:tenant AND status='open'",['tenant'=>$tenant]),
        ]]);
    }
}
