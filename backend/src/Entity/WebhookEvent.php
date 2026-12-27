<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'webhook_events')]
#[ORM\UniqueConstraint(name: 'uniq_webhook_tenant_key', columns: ['tenant_id','event_key'])]
class WebhookEvent
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: Tenant::class)] #[ORM\JoinColumn(nullable: false)] private Tenant $tenant;
    #[ORM\Column(length: 180)] private string $eventKey;
    #[ORM\Column(length: 60)] private string $provider;
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $receivedAt;
    public function __construct(string $id, Tenant $tenant, string $eventKey, string $provider) { $this->id=$id; $this->tenant=$tenant; $this->eventKey=$eventKey; $this->provider=$provider; $this->receivedAt=new \DateTimeImmutable(); }
}
