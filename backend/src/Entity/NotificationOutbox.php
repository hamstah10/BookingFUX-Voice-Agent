<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'notification_outbox')]
class NotificationOutbox
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: Tenant::class)] #[ORM\JoinColumn(nullable: false)] private Tenant $tenant;
    #[ORM\Column(length: 20)] private string $channel;
    #[ORM\Column(length: 180)] private string $recipient;
    #[ORM\Column(type: 'text')] private string $payload;
    #[ORM\Column(length: 20)] private string $status='queued';
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct(string $id,Tenant $tenant,string $channel,string $recipient,string $payload){$this->id=$id;$this->tenant=$tenant;$this->channel=$channel;$this->recipient=$recipient;$this->payload=$payload;$this->createdAt=new \DateTimeImmutable();}
}
