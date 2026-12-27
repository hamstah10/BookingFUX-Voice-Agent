<?php
namespace App\Controller;
use App\Security\TenantContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class VehicleController
{
    public function __construct(private Connection $connection, private TenantContext $tenantContext) {}
    #[Route('/api/vehicles', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch(\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        $registration=trim((string)$request->query->get('registration')); $vin=trim((string)$request->query->get('vin'));
        if($registration===''&&$vin==='') return new JsonResponse(['error'=>'registration or vin is required'],400);
        $rows=$this->connection->fetchAllAssociative('SELECT id,customer_id,registration,make,model,year FROM vehicles WHERE tenant_id=:tenant AND registration LIKE :registration LIMIT 25',['tenant'=>$tenant,'registration'=>"%{$registration}%"]);
        return new JsonResponse(['vehicles'=>$rows]);
    }
    #[Route('/api/vehicles', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); $body=json_decode($request->getContent(),true,512,JSON_THROW_ON_ERROR); foreach(['customer_id','registration','make','model'] as $field) if(empty($body[$field])) throw new \InvalidArgumentException("Missing {$field}"); $customer=(int)$this->connection->fetchOne('SELECT COUNT(*) FROM customers WHERE id=:id AND tenant_id=:tenant',['id'=>$body['customer_id'],'tenant'=>$tenant]); if($customer!==1) throw new \InvalidArgumentException('Customer not found in tenant.'); $id=self::uuid(); $this->connection->insert('vehicles',['id'=>$id,'tenant_id'=>$tenant,'customer_id'=>$body['customer_id'],'registration'=>mb_substr($body['registration'],0,20),'make'=>mb_substr($body['make'],0,80),'model'=>mb_substr($body['model'],0,100),'year'=>$body['year']??null]); return new JsonResponse(['id'=>$id,'status'=>'created'],201); } catch(\InvalidArgumentException $e) { return new JsonResponse(['error'=>$e->getMessage()],422); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Vehicle could not be created'],503); }
    }
    private static function uuid(): string { $data=random_bytes(16); $data[6]=chr((ord($data[6])&15)|64); $data[8]=chr((ord($data[8])&63)|128); return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($data),4)); }
}
