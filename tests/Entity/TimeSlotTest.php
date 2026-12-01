<?php

namespace App\Tests\Entity;

use App\Entity\Order;
use App\Entity\PickupPoint;
use App\Entity\TimeSlot;
use App\Enum\StatusOrder;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class TimeSlotTest extends KernelTestCase
{
    public function testPlacesRestantes(): void
    {
        $creneau = $this->creneau(3);
        $creneau->addOrder(new Order());

        self::assertSame(1, $creneau->getBookedCount());
        self::assertSame(2, $creneau->getRemainingPlaces());
        self::assertFalse($creneau->isFull());
    }

    public function testCommandeAnnuleeLibereSaPlace(): void
    {
        $creneau = $this->creneau(1);
        $creneau->addOrder((new Order())->setStatus(StatusOrder::CANCELED));

        self::assertSame(1, $creneau->getRemainingPlaces());
    }

    public function testCreneauComplet(): void
    {
        $creneau = $this->creneau(2);
        $creneau->addOrder(new Order())->addOrder(new Order());

        self::assertTrue($creneau->isFull());
        self::assertSame(0, $creneau->getRemainingPlaces());
    }

    public function testFinAvantDebutRefusee(): void
    {
        $creneau = $this->creneau(5)->setEndAt(new \DateTimeImmutable('2026-12-05 08:00'));
        $erreurs = self::getContainer()->get(ValidatorInterface::class)->validate($creneau);

        self::assertCount(1, $erreurs);
        self::assertSame('endAt', $erreurs[0]->getPropertyPath());
    }

    public function testCapaciteNulleRefusee(): void
    {
        $erreurs = self::getContainer()->get(ValidatorInterface::class)->validate($this->creneau(0));

        self::assertCount(1, $erreurs);
        self::assertSame('capacity', $erreurs[0]->getPropertyPath());
    }

    private function creneau(int $capacite): TimeSlot
    {
        return (new TimeSlot())
            ->setPickupPoint((new PickupPoint())->setName('Grange'))
            ->setStartAt(new \DateTimeImmutable('2026-12-05 09:00'))
            ->setEndAt(new \DateTimeImmutable('2026-12-05 12:00'))
            ->setCapacity($capacite);
    }
}
