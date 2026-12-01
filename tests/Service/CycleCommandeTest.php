<?php

namespace App\Tests\Service;

use App\Entity\Order;
use App\Entity\SubOrder;
use App\Enum\StatusOrder;
use App\Exception\TransitionImpossible;
use App\Service\CycleCommande;
use PHPUnit\Framework\TestCase;

final class CycleCommandeTest extends TestCase
{
    private CycleCommande $cycle;

    protected function setUp(): void
    {
        $this->cycle = new CycleCommande();
    }

    public function testUneLignePrepareeSurDeuxPasseLaCommandeEnPreparation(): void
    {
        [$commande, $tomates] = $this->commandeAvecLignes(2);

        $this->cycle->marquerLignePrete($tomates);

        self::assertSame(StatusOrder::READY, $tomates->getStatus());
        self::assertSame(StatusOrder::PREPARE, $commande->getStatus());
    }

    public function testLaCommandeDevientPreteQuandToutesSesLignesLeSont(): void
    {
        [$commande, $tomates, $miel] = $this->commandeAvecLignes(2);

        $this->cycle->marquerLignePrete($tomates);
        $this->cycle->marquerLignePrete($miel);

        self::assertSame(StatusOrder::READY, $commande->getStatus());
    }

    public function testUneLigneEnPreparationPeutEtreTerminee(): void
    {
        [$commande, $ligne] = $this->commandeAvecLignes(1, StatusOrder::PREPARE);

        $this->cycle->marquerLignePrete($ligne);

        self::assertSame(StatusOrder::READY, $commande->getStatus());
    }

    public function testUneLigneDejaPreteEstRefusee(): void
    {
        [, $tomates] = $this->commandeAvecLignes(2);
        $this->cycle->marquerLignePrete($tomates);

        $this->expectException(TransitionImpossible::class);
        $this->cycle->marquerLignePrete($tomates);
    }

    public function testOnNePreparePlusUneCommandeAnnulee(): void
    {
        [$commande, $ligne] = $this->commandeAvecLignes(1);
        $commande->setStatus(StatusOrder::CANCELED);

        try {
            $this->cycle->marquerLignePrete($ligne);
            self::fail('Une commande annulée ne doit plus être préparée.');
        } catch (TransitionImpossible) {
        }

        self::assertSame(StatusOrder::PENDING, $ligne->getStatus());
        self::assertSame(StatusOrder::CANCELED, $commande->getStatus());
    }

    public function testRetraitDUneCommandePrete(): void
    {
        [$commande, $ligne] = $this->commandeAvecLignes(1);
        $this->cycle->marquerLignePrete($ligne);

        $this->cycle->enregistrerRetrait($commande);

        self::assertSame(StatusOrder::FINISHED, $commande->getStatus());
    }

    public function testRetraitRefuseTantQueLaCommandeNEstPasPrete(): void
    {
        [$commande, $tomates] = $this->commandeAvecLignes(2);
        $this->cycle->marquerLignePrete($tomates);

        try {
            $this->cycle->enregistrerRetrait($commande);
            self::fail('Une commande en préparation ne doit pas pouvoir être retirée.');
        } catch (TransitionImpossible) {
        }

        self::assertSame(StatusOrder::PREPARE, $commande->getStatus());
    }

    /**
     * @return array{0: Order, 1: SubOrder, 2?: SubOrder}
     */
    private function commandeAvecLignes(int $nombre, StatusOrder $etatLignes = StatusOrder::PENDING): array
    {
        $commande = new Order();
        $lignes = [];
        for ($i = 0; $i < $nombre; ++$i) {
            $lignes[] = $ligne = (new SubOrder())->setStatus($etatLignes);
            $commande->addSubOrder($ligne);
        }

        return [$commande, ...$lignes];
    }
}
