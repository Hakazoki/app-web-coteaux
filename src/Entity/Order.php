<?php

namespace App\Entity;

use App\Enum\PickupLocation;
use App\Enum\StatusOrder;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: StatusOrder::class)]
    private StatusOrder $status = StatusOrder::PENDING;

    #[ORM\Column]
    private ?\DateTime $time_slot = null;

    #[ORM\Column(enumType: PickupLocation::class)]
    private PickupLocation $pickup_location = PickupLocation::BARN;

    #[ORM\Column]
    private ?float $total_price = null;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Users $Id_User = null;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    private ?TimeSlot $slot = null;

    /**
     * @var Collection<int, SubOrder>
     */
    #[ORM\OneToMany(targetEntity: SubOrder::class, mappedBy: 'Id_Order')]
    private Collection $subOrders;

    public function __construct()
    {
        $this->subOrders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): StatusOrder
    {
        return $this->status;
    }

    public function setStatus(StatusOrder $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getTimeSlot(): ?\DateTime
    {
        return $this->time_slot;
    }

    public function setTimeSlot(\DateTime $time_slot): static
    {
        $this->time_slot = $time_slot;

        return $this;
    }

    public function getPickupLocation(): PickupLocation
    {
        return $this->pickup_location;
    }

    public function setPickupLocation(PickupLocation $pickup_location): static
    {
        $this->pickup_location = $pickup_location;

        return $this;
    }

    public function getTotalPrice(): ?float
    {
        return $this->total_price;
    }

    public function setTotalPrice(float $total_price): static
    {
        $this->total_price = $total_price;

        return $this;
    }

    public function getIdUser(): ?Users
    {
        return $this->Id_User;
    }

    public function setIdUser(?Users $Id_User): static
    {
        $this->Id_User = $Id_User;

        return $this;
    }

    public function getSlot(): ?TimeSlot
    {
        return $this->slot;
    }

    public function setSlot(?TimeSlot $slot): static
    {
        $this->slot = $slot;

        return $this;
    }

    /**
     * @return Collection<int, SubOrder>
     */
    public function getSubOrders(): Collection
    {
        return $this->subOrders;
    }

    public function addSubOrder(SubOrder $subOrder): static
    {
        if (!$this->subOrders->contains($subOrder)) {
            $this->subOrders->add($subOrder);
            $subOrder->setIdOrder($this);
        }

        return $this;
    }

    public function removeSubOrder(SubOrder $subOrder): static
    {
        if ($this->subOrders->removeElement($subOrder)) {
            // set the owning side to null (unless already changed)
            if ($subOrder->getIdOrder() === $this) {
                $subOrder->setIdOrder(null);
            }
        }

        return $this;
    }
}
