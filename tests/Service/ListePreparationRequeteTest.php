<?php

namespace App\Tests\Service;

use App\Enum\StatusOrder;
use App\Service\ListePreparation;
use App\Tests\Fabrique;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListePreparationRequeteTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Fabrique $fabrique;

    protected function setUp(): void
    {
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->fabrique = new Fabrique($this->em);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testUnProducteurNeVoitQueSesLignesAPreparer(): void
    {
        $didier = $this->fabrique->producteur('Didier');
        $maya = $this->fabrique->producteur('Maya');
        $tomates = $this->fabrique->produit($didier, 'Tomates');
        $miel = $this->fabrique->produit($maya, 'Miel');
        $client = $this->fabrique->utilisateur();

        $commande = $this->fabrique->commande($client);
        $aPreparer = $this->fabrique->ligne($commande, $tomates);
        $this->fabrique->ligne($commande, $miel);                                   // autre producteur (RG3)
        $this->fabrique->ligne($commande, $tomates, StatusOrder::READY);            // déjà prête
        $annulee = $this->fabrique->commande($client, null, StatusOrder::CANCELED);
        $this->fabrique->ligne($annulee, $tomates);                                 // commande annulée
        $retiree = $this->fabrique->commande($client, null, StatusOrder::FINISHED);
        $this->fabrique->ligne($retiree, $tomates);                                 // commande retirée
        $this->fabrique->enregistrer();

        $lignes = self::getContainer()->get(ListePreparation::class)
            ->pour($this->em->find($didier::class, $didier->getId()));

        self::assertSame([$aPreparer->getId()], array_map(fn ($l) => $l->getId(), $lignes));
    }
}
