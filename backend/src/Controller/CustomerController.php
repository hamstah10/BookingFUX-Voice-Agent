<?php
namespace App\Controller;
use App\Security\TenantContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class CustomerController
{
    public function __construct(private Connection $connection, private TenantContext $tenantContext) {}
    #[Route('/api/customers', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch(\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        $phone=trim((string)$request->query->get('phone')); $name=trim((string)$request->query->get('name'));
        if($phone===''&&$name==='') return new JsonResponse(['error'=>'phone or name is required'],400);
        $rows=$this->connection->fetchAllAssociative('SELECT id,name,phone,email FROM customers WHERE tenant_id=:tenant AND (phone LIKE :phone OR name LIKE :name) LIMIT 25',['tenant'=>$tenant,'phone'=>"%{$phone}%",'name'=>"%{$name}%"]);
        return new JsonResponse(['customers'=>$rows]);
    }
    #[Route('/api/customers', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); $body=json_decode($request->getContent(),true,512,JSON_THROW_ON_ERROR); foreach(['name','phone'] as $field) if(empty($body[$field])) throw new \InvalidArgumentException("Missing {$field}"); $id=self::uuid(); $this->connection->insert('customers',['id'=>$id,'tenant_id'=>$tenant,'name'=>mb_substr($body['name'],0,120),'phone'=>mb_substr($body['phone'],0,40),'email'=>isset($body['email'])?mb_substr($body['email'],0,180):null]); return new JsonResponse(['id'=>$id,'status'=>'created'],201); } catch(\InvalidArgumentException $e) { return new JsonResponse(['error'=>$e->getMessage()],422); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Customer could not be created'],503); }
    }
    private static function uuid(): string { $data=random_bytes(16); $data[6]=chr((ord($data[6])&15)|64); $data[8]=chr((ord($data[8])&63)|128); return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($data),4)); }
}
