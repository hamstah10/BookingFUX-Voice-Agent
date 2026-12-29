<?php
namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class DemoCalendarController
{
    public function __construct(private Connection $connection) {}

    #[Route('/api/demo/appointments', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        if ((string) getenv('SIP_PROVIDER') !== 'test') return new JsonResponse(['error'=>'Demo endpoints are disabled'],404);
        $date=trim((string)$request->query->get('date')) ?: date('Y-m-d');
        $rows=$this->connection->fetchAllAssociative('SELECT a.id,a.service,a.starts_at,a.ends_at,a.status,c.name AS customer_name,v.registration,v.make,v.model FROM appointments a JOIN customers c ON c.id=a.customer_id LEFT JOIN vehicles v ON v.id=a.vehicle_id WHERE a.tenant_id=:tenant AND a.starts_at < :to AND a.ends_at > :from ORDER BY a.starts_at',['tenant'=>'demo-tenant','from'=>$date.' 00:00:00','to'=>$date.' 23:59:59']);
        return new JsonResponse(['appointments'=>$rows,'date'=>$date,'mode'=>'test']);
    }

    #[Route('/api/demo/customers', methods: ['GET'])]
    public function customers(): JsonResponse
    {
        if ((string) getenv('SIP_PROVIDER') !== 'test') return new JsonResponse(['error'=>'Demo endpoints are disabled'],404);
        return new JsonResponse(['customers'=>$this->connection->fetchAllAssociative('SELECT id,name,phone,email FROM customers WHERE tenant_id=:tenant ORDER BY name LIMIT 50',['tenant'=>'demo-tenant']),'mode'=>'test']);
    }

    #[Route('/api/demo/vehicles', methods: ['GET'])]
    public function vehicles(): JsonResponse
    {
        if ((string) getenv('SIP_PROVIDER') !== 'test') return new JsonResponse(['error'=>'Demo endpoints are disabled'],404);
        return new JsonResponse(['vehicles'=>$this->connection->fetchAllAssociative('SELECT v.id,v.registration,v.make,v.model,v.year,c.name AS customer_name FROM vehicles v JOIN customers c ON c.id=v.customer_id WHERE v.tenant_id=:tenant ORDER BY v.registration LIMIT 50',['tenant'=>'demo-tenant']),'mode'=>'test']);
    }
}
