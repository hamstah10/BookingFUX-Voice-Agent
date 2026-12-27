<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tenants')]
class Tenant
{
    #[ORM\Id, ORM\Column(type: 'guid')]
    private string $id;
    #[ORM\Column(length: 160)] private string $name;
    #[ORM\Column(length: 120)] private string $timezone = 'Europe/Berlin';
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $createdAt;
    public function __construct(string $id, string $name) { $this->id=$id; $this->name=$name; $this->createdAt=new \DateTimeImmutable(); }
    public function id(): string { return $this->id; }
    public function name(): string { return $this->name; }
}
