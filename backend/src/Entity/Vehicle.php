<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'vehicles')]
class Vehicle
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: Tenant::class)] #[ORM\JoinColumn(nullable: false)] private Tenant $tenant;
    #[ORM\ManyToOne(targetEntity: Customer::class)] #[ORM\JoinColumn(nullable: false)] private Customer $customer;
    #[ORM\Column(length: 20)] private string $registration;
    #[ORM\Column(length: 80)] private string $make;
    #[ORM\Column(length: 100)] private string $model;
    #[ORM\Column(nullable: true)] private ?int $year;
    public function __construct(string $id, Tenant $tenant, Customer $customer, string $registration, string $make, string $model, ?int $year=null) { $this->id=$id; $this->tenant=$tenant; $this->customer=$customer; $this->registration=$registration; $this->make=$make; $this->model=$model; $this->year=$year; }
}
