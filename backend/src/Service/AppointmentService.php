<?php
namespace App\Service;

use Doctrine\DBAL\Connection;

final class AppointmentService
{
    public function __construct(private Connection $connection) {}

    /** @return list<array{starts_at:string,ends_at:string,resource:string}> */
    public function available(string $tenantId, string $date, int $durationMinutes = 45): array
    {
        $day = new \DateTimeImmutable($date.' 00:00:00');
        $slots = [];
        foreach (['09:00','09:45','10:30','11:15','13:15','14:00','14:45','15:30','16:15'] as $time) {
            $start = new \DateTimeImmutable($day->format('Y-m-d').' '.$time);
            $end = $start->modify("+{$durationMinutes} minutes");
            $blocked = (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM appointments WHERE tenant_id = :tenant AND status IN (\'reserved\', \'confirmed\') AND starts_at < :ends AND ends_at > :starts',
                ['tenant'=>$tenantId, 'starts'=>$start->format('Y-m-d H:i:s'), 'ends'=>$end->format('Y-m-d H:i:s')]
            );
            if ($blocked === 0) $slots[] = ['starts_at'=>$start->format(DATE_ATOM), 'ends_at'=>$end->format(DATE_ATOM), 'resource'=>'Werkstatt'];
        }
        return $slots;
    }
    public function services(string $tenantId): array
    { return $this->connection->fetchAllAssociative('SELECT id,name,duration_minutes,price_cents,currency FROM workshop_services WHERE tenant_id=:tenant AND active=1 ORDER BY name',['tenant'=>$tenantId]); }
    public function servicePrice(string $tenantId, string $service): ?array
    { $row=$this->connection->fetchAssociative('SELECT id,name,duration_minutes,price_cents,currency FROM workshop_services WHERE tenant_id=:tenant AND active=1 AND name=:name LIMIT 1',['tenant'=>$tenantId,'name'=>$service]); return $row===false?null:$row; }

    public function reserve(string $tenantId, string $customerId, ?string $vehicleId, string $service, string $startsAt, string $endsAt): string
    {
        $this->connection->beginTransaction();
        try {
            $blocked = (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM appointments WHERE tenant_id = :tenant AND status IN (\'reserved\', \'confirmed\') AND starts_at < :ends AND ends_at > :starts FOR UPDATE',
                ['tenant'=>$tenantId, 'starts'=>date('Y-m-d H:i:s', strtotime($startsAt)), 'ends'=>date('Y-m-d H:i:s', strtotime($endsAt))]
            );
            if ($blocked > 0) throw new \RuntimeException('Appointment slot is no longer available.');
            $id = self::uuid();
            $this->connection->insert('appointments', ['id'=>$id, 'tenant_id'=>$tenantId, 'customer_id'=>$customerId, 'vehicle_id'=>$vehicleId, 'service'=>$service, 'starts_at'=>date('Y-m-d H:i:s', strtotime($startsAt)), 'ends_at'=>date('Y-m-d H:i:s', strtotime($endsAt)), 'status'=>'reserved']);
            $this->connection->commit();
            return $id;
        } catch (\Throwable $e) { $this->connection->rollBack(); throw $e; }
    }

    public function confirm(string $tenantId, string $appointmentId): void
    { $changed=$this->connection->executeStatement("UPDATE appointments SET status='confirmed' WHERE id=:id AND tenant_id=:tenant AND status='reserved'",['id'=>$appointmentId,'tenant'=>$tenantId]); if($changed!==1) throw new \RuntimeException('Appointment not found or cannot be confirmed.'); }
    public function cancel(string $tenantId, string $appointmentId): void
    { $changed=$this->connection->executeStatement("UPDATE appointments SET status='cancelled' WHERE id=:id AND tenant_id=:tenant AND status IN ('reserved','confirmed')",['id'=>$appointmentId,'tenant'=>$tenantId]); if($changed!==1) throw new \RuntimeException('Appointment not found or cannot be cancelled.'); }
    public function reschedule(string $tenantId, string $appointmentId, string $startsAt, string $endsAt): void
    { $this->connection->beginTransaction(); try { $blocked=(int)$this->connection->fetchOne("SELECT COUNT(*) FROM appointments WHERE tenant_id=:tenant AND id<>:id AND status IN ('reserved','confirmed') AND starts_at<:ends AND ends_at>:starts FOR UPDATE",['tenant'=>$tenantId,'id'=>$appointmentId,'starts'=>date('Y-m-d H:i:s',strtotime($startsAt)),'ends'=>date('Y-m-d H:i:s',strtotime($endsAt))]); if($blocked>0) throw new \RuntimeException('New appointment slot is no longer available.'); $changed=$this->connection->executeStatement("UPDATE appointments SET starts_at=:starts, ends_at=:ends WHERE id=:id AND tenant_id=:tenant AND status IN ('reserved','confirmed')",['id'=>$appointmentId,'tenant'=>$tenantId,'starts'=>date('Y-m-d H:i:s',strtotime($startsAt)),'ends'=>date('Y-m-d H:i:s',strtotime($endsAt))]); if($changed!==1) throw new \RuntimeException('Appointment not found or cannot be rescheduled.'); $this->connection->commit(); } catch(\Throwable $e) { $this->connection->rollBack(); throw $e; } }

    private static function uuid(): string { $data = random_bytes(16); $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); $data[8] = chr((ord($data[8]) & 0x3f) | 0x80); return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4)); }
}
