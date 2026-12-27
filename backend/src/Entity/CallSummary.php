<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'call_summaries')]
class CallSummary
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: Tenant::class)] #[ORM\JoinColumn(nullable: false)] private Tenant $tenant;
    #[ORM\ManyToOne(targetEntity: CallSession::class)] #[ORM\JoinColumn(nullable: false)] private CallSession $call;
    #[ORM\Column(length: 40)] private string $outcome;
    #[ORM\Column(type: 'text')] private string $summary;
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct(string $id, Tenant $tenant, CallSession $call, string $outcome, string $summary) { $this->id=$id; $this->tenant=$tenant; $this->call=$call; $this->outcome=$outcome; $this->summary=$summary; $this->createdAt=new \DateTimeImmutable(); }
}
