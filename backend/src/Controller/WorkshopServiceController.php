<?php
namespace App\Controller;
use App\Security\TenantContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class WorkshopServiceController
{
    public function __construct(private Connection $connection, private TenantContext $tenantContext) {}
    #[Route('/api/services', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch(\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        return new JsonResponse(['services'=>$this->connection->fetchAllAssociative('SELECT id,name,duration_minutes,price_cents,currency FROM workshop_services WHERE tenant_id=:tenant AND active=1 ORDER BY name',['tenant'=>$tenant])]);
    }
    #[Route('/api/services', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); $body=json_decode($request->getContent(),true,512,JSON_THROW_ON_ERROR); foreach(['name','duration_minutes'] as $field) if(!isset($body[$field])||$body[$field]==='') throw new \InvalidArgumentException("Missing {$field}"); $id=self::uuid(); $this->connection->insert('workshop_services',['id'=>$id,'tenant_id'=>$tenant,'name'=>mb_substr($body['name'],0,120),'duration_minutes'=>(int)$body['duration_minutes'],'price_cents'=>isset($body['price_cents'])?(int)$body['price_cents']:null,'currency'=>$body['currency']??'EUR','active'=>1]); return new JsonResponse(['id'=>$id,'status'=>'created'],201); } catch(\InvalidArgumentException $e) { return new JsonResponse(['error'=>$e->getMessage()],422); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Service could not be created'],503); }
    }
    private static function uuid(): string { $data=random_bytes(16); $data[6]=chr((ord($data[6])&15)|64); $data[8]=chr((ord($data[8])&63)|128); return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($data),4)); }
}
