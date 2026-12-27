<?php
namespace App\Controller;
use App\Security\TenantContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class ServiceRequestController
{
    public function __construct(private Connection $connection, private TenantContext $tenantContext) {}
    #[Route('/api/service-requests', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch(\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        $status=trim((string)$request->query->get('status')); $sql='SELECT r.id,r.customer_id,r.vehicle_id,c.name AS customer_name,r.description,r.status,r.created_at FROM service_requests r LEFT JOIN customers c ON c.id=r.customer_id WHERE r.tenant_id=:tenant'; $params=['tenant'=>$tenant];
        if($status!==''){ $sql.=' AND r.status=:status'; $params['status']=$status; } $sql.=' ORDER BY r.created_at DESC LIMIT 100';
        return new JsonResponse(['service_requests'=>$this->connection->fetchAllAssociative($sql,$params)]);
    }
    #[Route('/api/service-requests/{id}', methods: ['PATCH'])]
    public function update(Request $request, string $id): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); $body=json_decode($request->getContent(),true,512,JSON_THROW_ON_ERROR); $status=$body['status']??''; if(!in_array($status,['open','in_progress','completed','cancelled'],true)) throw new \InvalidArgumentException('Invalid service request status'); $changed=$this->connection->executeStatement('UPDATE service_requests SET status=:status WHERE id=:id AND tenant_id=:tenant',['status'=>$status,'id'=>$id,'tenant'=>$tenant]); if($changed!==1) return new JsonResponse(['error'=>'Service request not found'],404); return new JsonResponse(['id'=>$id,'status'=>$status]); } catch(\InvalidArgumentException $e) { return new JsonResponse(['error'=>$e->getMessage()],422); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Service request could not be updated'],503); }
    }
    #[Route('/api/service-requests', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); $body=json_decode($request->getContent(),true,512,JSON_THROW_ON_ERROR); if(empty($body['description'])) throw new \InvalidArgumentException('Missing description'); $id=self::uuid(); $this->connection->insert('service_requests',['id'=>$id,'tenant_id'=>$tenant,'customer_id'=>$body['customer_id']??null,'vehicle_id'=>$body['vehicle_id']??null,'description'=>mb_substr($body['description'],0,2000),'status'=>'open','created_at'=>date('Y-m-d H:i:s')]); return new JsonResponse(['id'=>$id,'status'=>'open'],201); } catch(\InvalidArgumentException $e) { return new JsonResponse(['error'=>$e->getMessage()],422); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Service request could not be created'],503); }
    }
    private static function uuid(): string { $data=random_bytes(16); $data[6]=chr((ord($data[6])&15)|64); $data[8]=chr((ord($data[8])&63)|128); return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($data),4)); }
}
