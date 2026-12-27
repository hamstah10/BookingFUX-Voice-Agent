<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'call_sessions')]
class CallSession
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: Tenant::class)] #[ORM\JoinColumn(nullable: false)] private Tenant $tenant;
    #[ORM\Column(length: 30)] private string $provider;
    #[ORM\Column(length: 20)] private string $status = 'ringing';
    #[ORM\Column(length: 40, nullable: true)] private ?string $callerPhone = null;
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $startedAt;
    public function __construct(string $id, Tenant $tenant, string $provider) { $this->id=$id; $this->tenant=$tenant; $this->provider=$provider; $this->startedAt=new \DateTimeImmutable(); }
}
