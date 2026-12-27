<?php
namespace App\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use App\Security\TenantContext;
final class CallSummaryController
{
    public function __construct(private Connection $connection, private TenantContext $tenantContext) {}
    #[Route('/api/call-summaries', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch(\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        $callId=trim((string)$request->query->get('call_id')); $sql='SELECT s.id,s.call_id,s.outcome,s.summary,s.created_at,c.caller_phone,c.provider,c.status FROM call_summaries s JOIN call_sessions c ON c.id=s.call_id WHERE s.tenant_id=:tenant'; $params=['tenant'=>$tenant];
        if($callId!==''){ $sql.=' AND s.call_id=:call_id'; $params['call_id']=$callId; } $sql.=' ORDER BY s.created_at DESC LIMIT 100';
        return new JsonResponse(['call_summaries'=>$this->connection->fetchAllAssociative($sql,$params)]);
    }
    #[Route('/api/call-summaries', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); }
        try { $body=json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR); foreach(['call_id','summary','outcome'] as $field) if(empty($body[$field])) throw new \InvalidArgumentException("Missing {$field}"); if($tenant==='') throw new \InvalidArgumentException('Missing X-Tenant-Id'); $id=self::uuid(); $this->connection->insert('call_summaries',['id'=>$id,'tenant_id'=>$tenant,'call_id'=>$body['call_id'],'outcome'=>$body['outcome'],'summary'=>mb_substr($body['summary'],0,4000),'created_at'=>date('Y-m-d H:i:s')]); return new JsonResponse(['id'=>$id,'status'=>'stored'],201); }
        catch(\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],422); }
    }
    private static function uuid(): string { $data=random_bytes(16); $data[6]=chr((ord($data[6])&15)|64); $data[8]=chr((ord($data[8])&63)|128); return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($data),4)); }
}
