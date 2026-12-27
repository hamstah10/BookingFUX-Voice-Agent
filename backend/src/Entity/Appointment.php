<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'appointments')]
class Appointment
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: Tenant::class)] #[ORM\JoinColumn(nullable: false)] private Tenant $tenant;
    #[ORM\ManyToOne(targetEntity: Customer::class)] #[ORM\JoinColumn(nullable: false)] private Customer $customer;
    #[ORM\ManyToOne(targetEntity: Vehicle::class)] #[ORM\JoinColumn(nullable: true)] private ?Vehicle $vehicle;
    #[ORM\Column(length: 120)] private string $service;
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $startsAt;
    #[ORM\Column(type: 'datetime_immutable')] private \DateTimeImmutable $endsAt;
    #[ORM\Column(length: 20)] private string $status = 'reserved';
    public function __construct(string $id, Tenant $tenant, Customer $customer, string $service, \DateTimeImmutable $startsAt, \DateTimeImmutable $endsAt, ?Vehicle $vehicle=null) { $this->id=$id; $this->tenant=$tenant; $this->customer=$customer; $this->service=$service; $this->startsAt=$startsAt; $this->endsAt=$endsAt; $this->vehicle=$vehicle; }
}
