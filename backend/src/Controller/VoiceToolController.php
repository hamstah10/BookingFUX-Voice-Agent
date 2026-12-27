<?php
namespace App\Controller;
use App\Domain\VoiceToolRegistry;
use App\Service\AppointmentService;
use App\Security\TenantContext;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
final class VoiceToolController
{
    public function __construct(private VoiceToolRegistry $registry, private AppointmentService $appointments, private TenantContext $tenantContext, private Connection $connection) {}
    #[Route('/api/voice/tools', methods: ['GET'])]
    public function definitions(): JsonResponse { return new JsonResponse(['tools'=>$this->registry->definitions()]); }
    #[Route('/api/voice/tools/{tool}', methods: ['POST'])]
    public function execute(Request $request, string $tool): JsonResponse
    {
        try { $tenantId = $this->tenantContext->resolve($request); } catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()], 401); }
        if ($tenantId === '') return new JsonResponse(['error'=>'Missing X-Tenant-Id'], 400);
        try { $arguments = json_decode($request->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR); $this->registry->validate($tool, $arguments, $tenantId); }
        catch (\Throwable $e) { return new JsonResponse(['error'=>$e->getMessage()], 422); }
        if ($tool === 'get_business_information') {
            return new JsonResponse(['status'=>'ok','tool'=>$tool,'tenant_id'=>$tenantId,'business'=>['name'=>'Werkstatt Nord','location'=>'Hauptstandort','phone'=>'+49 40 1234567','email'=>'service@werkstatt-nord.test'],'test_mode'=>true]);
        }
        if ($tool === 'get_opening_hours') {
            return new JsonResponse(['status'=>'ok','tool'=>$tool,'tenant_id'=>$tenantId,'opening_hours'=>['monday'=>['08:00','18:00'],'tuesday'=>['08:00','18:00'],'wednesday'=>['08:00','18:00'],'thursday'=>['08:00','18:00'],'friday'=>['08:00','17:00'],'saturday'=>['09:00','13:00'],'sunday'=>null],'test_mode'=>true]);
        }
        if ($tool === 'transfer_call') {
            return new JsonResponse(['status'=>'transfer_requested','tool'=>$tool,'tenant_id'=>$tenantId,'destination'=>$arguments['destination'],'provider_connected'=>false,'test_mode'=>true],202);
        }
        if ($tool === 'end_call') {
            $this->connection->beginTransaction();
            try {
                $changed=$this->connection->executeStatement("UPDATE call_sessions SET status='ended' WHERE id=:id AND tenant_id=:tenant AND status <> 'ended'",['id'=>$arguments['call_id'],'tenant'=>$tenantId]);
                if ($changed!==1) throw new \RuntimeException('Call session not found or already ended');
                $summaryId=self::uuid();
                $this->connection->insert('call_summaries',['id'=>$summaryId,'tenant_id'=>$tenantId,'call_id'=>$arguments['call_id'],'outcome'=>mb_substr($arguments['outcome'],0,40),'summary'=>mb_substr($arguments['summary'],0,4000),'created_at'=>date('Y-m-d H:i:s')]);
                $this->connection->commit();
                return new JsonResponse(['status'=>'ended','tool'=>$tool,'call_id'=>$arguments['call_id'],'summary_id'=>$summaryId]);
            } catch (\RuntimeException $e) { $this->connection->rollBack(); return new JsonResponse(['error'=>$e->getMessage()],404); }
            catch (\Throwable $e) { $this->connection->rollBack(); return new JsonResponse(['error'=>'Call could not be ended'],503); }
        }
        if ($tool === 'check_availability') {
            try { return new JsonResponse(['status'=>'ok','tool'=>$tool,'tenant_id'=>$tenantId,'slots'=>$this->appointments->available($tenantId, $arguments['date'], (int)($arguments['duration_minutes'] ?? 45))]); }
            catch (\Throwable $e) { return new JsonResponse(['error'=>'Availability lookup failed'], 503); }
        }
        if ($tool === 'get_services') {
            try { return new JsonResponse(['status'=>'ok','tool'=>$tool,'services'=>$this->appointments->services($tenantId)]); } catch (\Throwable $e) { return new JsonResponse(['error'=>'Service lookup failed'],503); }
        }
        if ($tool === 'get_service_price') {
            $service=$this->appointments->servicePrice($tenantId,$arguments['service']);
            if ($service===null) return new JsonResponse(['error'=>'No approved price found for this service'],404);
            return new JsonResponse(['status'=>'ok','tool'=>$tool,'service'=>$service]);
        }
        if ($tool === 'search_customer') {
            $rows=$this->connection->fetchAllAssociative('SELECT id,name,phone,email FROM customers WHERE tenant_id=:tenant AND (phone LIKE :phone OR name LIKE :name) LIMIT 25',['tenant'=>$tenantId,'phone'=>'%'.($arguments['phone']??'').'%','name'=>'%'.($arguments['name']??'').'%']);
            return new JsonResponse(['status'=>'ok','tool'=>$tool,'customers'=>$rows]);
        }
        if ($tool === 'update_customer') {
            try {
                $exists=(int)$this->connection->fetchOne('SELECT COUNT(*) FROM customers WHERE id=:id AND tenant_id=:tenant',['id'=>$arguments['customer_id'],'tenant'=>$tenantId]);
                if ($exists!==1) return new JsonResponse(['error'=>'Customer not found in tenant'],404);
                $fields=[]; $params=['id'=>$arguments['customer_id'],'tenant'=>$tenantId];
                foreach (['name'=>120,'phone'=>40,'email'=>180] as $field=>$limit) if (array_key_exists($field,$arguments)) { $fields[]="$field=:$field"; $params[$field]=mb_substr((string)$arguments[$field],0,$limit); }
                if ($fields===[]) return new JsonResponse(['error'=>'No customer fields supplied'],422);
                $this->connection->executeStatement('UPDATE customers SET '.implode(', ',$fields).' WHERE id=:id AND tenant_id=:tenant',$params);
                return new JsonResponse(['status'=>'updated','tool'=>$tool,'customer_id'=>$arguments['customer_id']]);
            } catch (\Throwable $e) { return new JsonResponse(['error'=>'Customer could not be updated'],503); }
        }
        if ($tool === 'search_vehicle') {
            $rows=$this->connection->fetchAllAssociative('SELECT id,customer_id,registration,make,model,year FROM vehicles WHERE tenant_id=:tenant AND registration LIKE :registration LIMIT 25',['tenant'=>$tenantId,'registration'=>'%'.($arguments['registration']??'').'%']);
            return new JsonResponse(['status'=>'ok','tool'=>$tool,'vehicles'=>$rows]);
        }
        if ($tool === 'create_customer') {
            try { $id=self::uuid(); $this->connection->insert('customers',['id'=>$id,'tenant_id'=>$tenantId,'name'=>mb_substr($arguments['name'],0,120),'phone'=>mb_substr($arguments['phone'],0,40),'email'=>isset($arguments['email'])?mb_substr($arguments['email'],0,180):null]); return new JsonResponse(['status'=>'created','tool'=>$tool,'customer_id'=>$id],201); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Customer could not be created'],503); }
        }
        if ($tool === 'create_vehicle') {
            try { $customer=(int)$this->connection->fetchOne('SELECT COUNT(*) FROM customers WHERE id=:id AND tenant_id=:tenant',['id'=>$arguments['customer_id'],'tenant'=>$tenantId]); if($customer!==1) return new JsonResponse(['error'=>'Customer not found in tenant'],404); $id=self::uuid(); $this->connection->insert('vehicles',['id'=>$id,'tenant_id'=>$tenantId,'customer_id'=>$arguments['customer_id'],'registration'=>mb_substr($arguments['registration'],0,20),'make'=>mb_substr($arguments['make'],0,80),'model'=>mb_substr($arguments['model'],0,100),'year'=>$arguments['year']??null]); return new JsonResponse(['status'=>'created','tool'=>$tool,'vehicle_id'=>$id],201); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Vehicle could not be created'],503); }
        }
        if ($tool === 'create_callback_request') {
            try { $exists=(int)$this->connection->fetchOne('SELECT COUNT(*) FROM customers WHERE id=:id AND tenant_id=:tenant',['id'=>$arguments['customer_id'],'tenant'=>$tenantId]); if($exists!==1) return new JsonResponse(['error'=>'Customer not found in tenant'],404); $id=self::uuid(); $this->connection->insert('callback_requests',['id'=>$id,'tenant_id'=>$tenantId,'customer_id'=>$arguments['customer_id'],'reason'=>mb_substr($arguments['reason'],0,1000),'status'=>'open','created_at'=>date('Y-m-d H:i:s')]); return new JsonResponse(['status'=>'open','tool'=>$tool,'callback_id'=>$id],201); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Callback request could not be created'],503); }
        }
        if (in_array($tool, ['send_sms_confirmation','send_email_confirmation'], true)) {
            try { $channel=$tool==='send_sms_confirmation'?'sms':'email'; $customer=$this->connection->fetchAssociative('SELECT phone,email FROM customers WHERE id=:id AND tenant_id=:tenant',['id'=>$arguments['customer_id'],'tenant'=>$tenantId]); if($customer===false) return new JsonResponse(['error'=>'Customer not found in tenant'],404); $recipient=$channel==='sms'?($customer['phone']??''):($customer['email']??''); if($recipient==='') return new JsonResponse(['error'=>'No recipient address available'],422); $id=self::uuid(); $this->connection->insert('notification_outbox',['id'=>$id,'tenant_id'=>$tenantId,'channel'=>$channel,'recipient'=>$recipient,'payload'=>json_encode(['appointment_id'=>$arguments['appointment_id']],JSON_THROW_ON_ERROR),'status'=>'queued','created_at'=>date('Y-m-d H:i:s')]); return new JsonResponse(['status'=>'queued','tool'=>$tool,'notification_id'=>$id,'provider_connected'=>false],202); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Notification could not be queued'],503); }
        }
        if ($tool === 'create_call_summary') {
            try { $call=(int)$this->connection->fetchOne('SELECT COUNT(*) FROM call_sessions WHERE id=:id AND tenant_id=:tenant',['id'=>$arguments['call_id'],'tenant'=>$tenantId]); if($call!==1) return new JsonResponse(['error'=>'Call session not found in tenant'],404); $id=self::uuid(); $this->connection->insert('call_summaries',['id'=>$id,'tenant_id'=>$tenantId,'call_id'=>$arguments['call_id'],'outcome'=>mb_substr($arguments['outcome'],0,40),'summary'=>mb_substr($arguments['summary'],0,4000),'created_at'=>date('Y-m-d H:i:s')]); return new JsonResponse(['status'=>'stored','tool'=>$tool,'summary_id'=>$id],201); } catch(\Throwable $e) { return new JsonResponse(['error'=>'Call summary could not be stored'],503); }
        }
        if ($tool === 'create_service_request') {
            try {
                if (!empty($arguments['customer_id']) && (int)$this->connection->fetchOne('SELECT COUNT(*) FROM customers WHERE id=:id AND tenant_id=:tenant',['id'=>$arguments['customer_id'],'tenant'=>$tenantId])!==1) return new JsonResponse(['error'=>'Customer not found in tenant'],404);
                if (!empty($arguments['vehicle_id']) && (int)$this->connection->fetchOne('SELECT COUNT(*) FROM vehicles WHERE id=:id AND tenant_id=:tenant',['id'=>$arguments['vehicle_id'],'tenant'=>$tenantId])!==1) return new JsonResponse(['error'=>'Vehicle not found in tenant'],404);
                $id=self::uuid(); $this->connection->insert('service_requests',['id'=>$id,'tenant_id'=>$tenantId,'customer_id'=>$arguments['customer_id']??null,'vehicle_id'=>$arguments['vehicle_id']??null,'description'=>mb_substr($arguments['description'],0,2000),'status'=>'open','created_at'=>date('Y-m-d H:i:s')]); return new JsonResponse(['status'=>'open','tool'=>$tool,'service_request_id'=>$id],201);
            } catch(\Throwable $e) { return new JsonResponse(['error'=>'Service request could not be created'],503); }
        }
        if ($tool === 'reserve_appointment') {
            try { $id=$this->appointments->reserve($tenantId,$arguments['customer_id'],$arguments['vehicle_id'] ?? null,$arguments['service'],$arguments['starts_at'],$arguments['ends_at']); return new JsonResponse(['status'=>'reserved','tool'=>$tool,'tenant_id'=>$tenantId,'appointment_id'=>$id],201); }
            catch (\RuntimeException $e) { return new JsonResponse(['error'=>$e->getMessage()],409); }
            catch (\Throwable $e) { return new JsonResponse(['error'=>'Reservation failed'],503); }
        }
        if (in_array($tool, ['confirm_appointment','cancel_appointment','reschedule_appointment'], true)) {
            try {
                if ($tool === 'confirm_appointment') $this->appointments->confirm($tenantId, $arguments['appointment_id']);
                if ($tool === 'cancel_appointment') $this->appointments->cancel($tenantId, $arguments['appointment_id']);
                if ($tool === 'reschedule_appointment') $this->appointments->reschedule($tenantId, $arguments['appointment_id'], $arguments['starts_at'], $arguments['ends_at']);
                return new JsonResponse(['status'=>'ok','tool'=>$tool,'tenant_id'=>$tenantId]);
            } catch (\RuntimeException $e) { return new JsonResponse(['error'=>$e->getMessage()],409); }
        }
        return new JsonResponse(['status'=>'accepted','tool'=>$tool,'tenant_id'=>$tenantId,'test_mode'=>true]);
    }
    private static function uuid(): string { $data=random_bytes(16); $data[6]=chr((ord($data[6])&15)|64); $data[8]=chr((ord($data[8])&63)|128); return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($data),4)); }
}
