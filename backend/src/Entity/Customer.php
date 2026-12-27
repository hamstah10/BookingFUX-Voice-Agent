<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'customers')]
class Customer
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: Tenant::class)] #[ORM\JoinColumn(nullable: false)] private Tenant $tenant;
    #[ORM\Column(length: 120)] private string $name;
    #[ORM\Column(length: 40)] private string $phone;
    #[ORM\Column(length: 180, nullable: true)] private ?string $email = null;
    public function __construct(string $id, Tenant $tenant, string $name, string $phone) { $this->id=$id; $this->tenant=$tenant; $this->name=$name; $this->phone=$phone; }
    public function id(): string { return $this->id; }
    public function tenant(): Tenant { return $this->tenant; }
}
