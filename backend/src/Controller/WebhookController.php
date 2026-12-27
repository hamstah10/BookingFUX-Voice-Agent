<?php
namespace App\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use App\Security\TenantContext;
final class WebhookController
{
    public function __construct(private Connection $connection, private TenantContext $tenantContext) {}
    #[Route('/api/telephony/webhooks/{provider}', methods: ['POST'])]
    public function receive(Request $request, string $provider): JsonResponse
    {
        try { $tenant=$this->tenantContext->resolve($request); } catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()],401); } $key=trim((string)$request->headers->get('X-Webhook-Event-Id'));
        if($tenant===''||$key==='') return new JsonResponse(['error'=>'X-Tenant-Id and X-Webhook-Event-Id are required'],400);
        $secret=(string)(getenv('APP_WEBHOOK_SECRET') ?: ''); $provided=(string)$request->headers->get('X-Webhook-Signature');
        if((getenv('APP_ENV') ?: 'dev')==='prod' && ($secret==='' || !hash_equals(hash_hmac('sha256',$request->getContent(),$secret),$provided))) return new JsonResponse(['error'=>'Invalid webhook signature'],401);
        $exists=(int)$this->connection->fetchOne('SELECT COUNT(*) FROM webhook_events WHERE tenant_id=:tenant AND event_key=:key',['tenant'=>$tenant,'key'=>$key]);
        if($exists>0) return new JsonResponse(['status'=>'duplicate','event_id'=>$key],200);
        try { $this->connection->insert('webhook_events',['id'=>self::uuid(),'tenant_id'=>$tenant,'event_key'=>$key,'provider'=>$provider,'received_at'=>date('Y-m-d H:i:s')]); return new JsonResponse(['status'=>'accepted','event_id'=>$key],202); }
        catch(\Throwable $e) { return new JsonResponse(['error'=>'Webhook could not be persisted'],503); }
    }
    private static function uuid(): string { $data=random_bytes(16); $data[6]=chr((ord($data[6])&15)|64); $data[8]=chr((ord($data[8])&63)|128); return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($data),4)); }
}
