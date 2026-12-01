<?php

namespace App\Tests\Service;

use App\Entity\Order;
use App\Entity\PickupPoint;
use App\Entity\Products;
use App\Entity\SubOrder;
use App\Entity\TimeSlot;
use App\Entity\Users;
use App\Enum\PricingType;
use App\Repository\SubOrderRepository;
use App\Service\ListePreparation;
use PHPUnit\Framework\TestCase;

final class ListePreparationTest extends TestCase
{
    public function testCsvLisibleDansExcel(): void
    {
        $csv = $this->liste()->versCsv([$this->ligne()]);

        self::assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lignes = explode("\n", trim(substr($csv, 3)));
        self::assertSame('Commande;"Retrait le";"Point de retrait";Client;Produit;Quantité;Unité;État', $lignes[0]);
        self::assertSame(';"05/12/2026 09:00";"Grange des Coteaux";"Claire Morin";Comté;1,5;kilogram;"en attente"', $lignes[1]);
    }

    public function testListeVide(): void
    {
        self::assertCount(1, explode("\n", trim($this->liste()->versCsv([]))));
    }

    private function liste(): ListePreparation
    {
        return new ListePreparation($this->createStub(SubOrderRepository::class));
    }

    private function ligne(): SubOrder
    {
        $creneau = (new TimeSlot())
            ->setPickupPoint((new PickupPoint())->setName('Grange des Coteaux'))
            ->setStartAt(new \DateTimeImmutable('2026-12-05 09:00'))
            ->setEndAt(new \DateTimeImmutable('2026-12-05 12:00'))
            ->setCapacity(10);
        $commande = (new Order())
            ->setIdUser((new Users())->setFirstName('Claire')->setLastName('Morin'))
            ->setTimeSlot($creneau);
        $produit = (new Products())->setName('Comté')->setPricingType(PricingType::KG);

        return (new SubOrder())->setIdOrder($commande)->setIdProducts($produit)->setQuantity(1.5);
    }
}
