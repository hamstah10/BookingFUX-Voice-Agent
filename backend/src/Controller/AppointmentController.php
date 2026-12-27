<?php
namespace App\Controller;
use App\Service\AppointmentService;
use App\Security\TenantContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class AppointmentController
{
    public function __construct(private AppointmentService $appointments, private TenantContext $tenantContext, private Connection $connection) {}
    #[Route('/api/appointments', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        $date=trim((string)$request->query->get('date')); $from=trim((string)$request->query->get('from')); $to=trim((string)$request->query->get('to'));
        if ($date!=='') { $from=$date.' 00:00:00'; $to=$date.' 23:59:59'; }
        if ($tenant==='' || $from==='' || $to==='') return new JsonResponse(['error'=>'date or from/to is required'],400);
        try {
            $rows=$this->connection->fetchAllAssociative('SELECT a.id,a.customer_id,a.vehicle_id,a.service,a.starts_at,a.ends_at,a.status,c.name AS customer_name,v.registration,v.make,v.model FROM appointments a JOIN customers c ON c.id=a.customer_id LEFT JOIN vehicles v ON v.id=a.vehicle_id WHERE a.tenant_id=:tenant AND a.starts_at < :to AND a.ends_at > :from ORDER BY a.starts_at',['tenant'=>$tenant,'from'=>$from,'to'=>$to]);
            return new JsonResponse(['appointments'=>$rows,'from'=>$from,'to'=>$to]);
        } catch (\Throwable $e) { return new JsonResponse(['error'=>'Appointment lookup failed'],503); }
    }
    #[Route('/api/appointments/availability', methods: ['GET'])]
    public function availability(Request $request): JsonResponse
    {
        try { $tenant = $this->tenantContext->resolve($request); } catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); } $date = trim((string) $request->query->get('date'));
        if ($tenant === '' || $date === '') return new JsonResponse(['error'=>'X-Tenant-Id and date are required'], 400);
        try { return new JsonResponse(['slots'=>$this->appointments->available($tenant, $date, (int) $request->query->get('duration', 45))]); }
        catch (\Throwable $e) { return new JsonResponse(['error'=>'Availability lookup failed'], 503); }
    }
    #[Route('/api/appointments', methods: ['POST'])]
    public function reserve(Request $request): JsonResponse
    {
        try { $tenant = $this->tenantContext->resolve($request); } catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        try { $body = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR); foreach (['customer_id','service','starts_at','ends_at'] as $field) if (empty($body[$field])) throw new \InvalidArgumentException("Missing {$field}"); if ($tenant === '') throw new \InvalidArgumentException('Missing X-Tenant-Id'); $id = $this->appointments->reserve($tenant, $body['customer_id'], $body['vehicle_id'] ?? null, $body['service'], $body['starts_at'], $body['ends_at']); return new JsonResponse(['id'=>$id,'status'=>'reserved'], 201); }
        catch (\RuntimeException $e) { return new JsonResponse(['error'=>$e->getMessage()], 409); }
        catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()], 422); }
    }
}
