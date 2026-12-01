<?php

namespace App\Entity;

use App\Enum\StatusOrder;
use App\Repository\TimeSlotRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TimeSlotRepository::class)]
class TimeSlot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'timeSlots')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le point de retrait est obligatoire.')]
    private ?PickupPoint $pickupPoint = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: 'Le début du créneau est obligatoire.')]
    private ?\DateTimeImmutable $startAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: 'La fin du créneau est obligatoire.')]
    #[Assert\GreaterThan(propertyPath: 'startAt', message: 'La fin du créneau doit être après son début.')]
    private ?\DateTimeImmutable $endAt = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La capacité est obligatoire.')]
    #[Assert\Positive(message: 'Un créneau doit accepter au moins une commande.')]
    private ?int $capacity = null;

    /**
     * @var Collection<int, Order>
     */
    #[ORM\OneToMany(targetEntity: Order::class, mappedBy: 'time_slot')]
    private Collection $orders;

    public function __construct()
    {
        $this->orders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPickupPoint(): ?PickupPoint
    {
        return $this->pickupPoint;
    }

    public function setPickupPoint(?PickupPoint $pickupPoint): static
    {
        $this->pickupPoint = $pickupPoint;

        return $this;
    }

    public function getStartAt(): ?\DateTimeImmutable
    {
        return $this->startAt;
    }

    public function setStartAt(\DateTimeImmutable $startAt): static
    {
        $this->startAt = $startAt;

        return $this;
    }

    public function getEndAt(): ?\DateTimeImmutable
    {
        return $this->endAt;
    }

    public function setEndAt(\DateTimeImmutable $endAt): static
    {
        $this->endAt = $endAt;

        return $this;
    }

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function setCapacity(int $capacity): static
    {
        $this->capacity = $capacity;

        return $this;
    }

    // RG2 : une commande annulée libère sa place
    public function getBookedCount(): int
    {
        return $this->orders->filter(fn (Order $o) => StatusOrder::CANCELED !== $o->getStatus())->count();
    }

    public function getRemainingPlaces(): int
    {
        return max(0, (int) $this->capacity - $this->getBookedCount());
    }

    public function isFull(): bool
    {
        return 0 === $this->getRemainingPlaces();
    }

    public function __toString(): string
    {
        return sprintf('%s, %s', $this->pickupPoint, $this->startAt?->format('d/m/Y H:i'));
    }

    /**
     * @return Collection<int, Order>
     */
    public function getOrders(): Collection
    {
        return $this->orders;
    }

    public function addOrder(Order $order): static
    {
        if (!$this->orders->contains($order)) {
            $this->orders->add($order);
            $order->setTimeSlot($this);
        }

        return $this;
    }

    public function removeOrder(Order $order): static
    {
        if ($this->orders->removeElement($order)) {
            // set the owning side to null (unless already changed)
            if ($order->getTimeSlot() === $this) {
                $order->setTimeSlot(null);
            }
        }

        return $this;
    }
}
