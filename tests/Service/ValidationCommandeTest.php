<?php

namespace App\Tests\Service;

use App\Entity\Order;
use App\Entity\Products;
use App\Entity\TimeSlot;
use App\Entity\Users;
use App\Enum\StatusOrder;
use App\Service\Panier;
use App\Tests\Fabrique;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * RG1 (stock) et RG2 (créneau) vérifiés au moment de valider le panier, sur la vraie base.
 */
final class ValidationCommandeTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Fabrique $fabrique;
    private Panier $panier;
    private Users $client;
    private TimeSlot $creneau;

    protected function setUp(): void
    {
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->fabrique = new Fabrique($this->em);

        $requete = new Request();
        $requete->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get('request_stack')->push($requete);
        $this->panier = self::getContainer()->get(Panier::class);

        $this->client = $this->fabrique->utilisateur();
        $this->creneau = $this->fabrique->creneau($this->fabrique->point(), 5);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testLaValidationCreeLaCommandeEtDecrementeLeStock(): void
    {
        $producteur = $this->fabrique->producteur();
        $tomates = $this->fabrique->produit($producteur, 'Tomates', 10);
        $miel = $this->fabrique->produit($producteur, 'Miel', 4);
        $this->em->flush();
        $this->panier->ajouter($tomates, 3);
        $this->panier->ajouter($miel, 2);

        $id = $this->panier->valider($this->client, $this->creneau)->getId();

        $this->em->clear();
        $commande = $this->em->find(Order::class, $id);
        self::assertSame(StatusOrder::PENDING, $commande->getStatus());
        self::assertSame($this->creneau->getId(), $commande->getTimeSlot()->getId());
        self::assertCount(2, $commande->getSubOrders());
        self::assertEqualsCanonicalizing([10.5, 7.0], $commande->getSubOrders()->map(fn ($l) => $l->getPrice())->toArray());
        self::assertSame(17.5, $commande->getTotalPrice());
        self::assertSame(7, $this->stock($tomates));
        self::assertSame(2, $this->stock($miel));
        self::assertSame([], $this->panier->quantites());
    }

    public function testLeStockEstReluEnBaseEtUnStockInsuffisantEstRefuseSansRienModifier(): void
    {
        $tomates = $this->fabrique->produit($this->fabrique->producteur(), 'Tomates', 10);
        $this->em->flush();
        $this->panier->ajouter($tomates, 5);
        $this->changerEnBase($tomates, 'quantity = 3');        // un autre client vient d'en acheter 7

        $this->refuse('il en reste 3');

        self::assertSame(3, $this->stock($tomates));
        self::assertSame(0, $this->commandesDuClient());
        self::assertNotEmpty($this->panier->quantites(), 'le panier doit être conservé');
    }

    public function testUnProduitDevenuIndisponibleEstRefuse(): void
    {
        $tomates = $this->fabrique->produit($this->fabrique->producteur(), 'Tomates', 10);
        $this->em->flush();
        $this->panier->ajouter($tomates, 1);
        $this->changerEnBase($tomates, "status = 'out of stock'");

        $this->refuse("n'est plus disponible");
        self::assertSame(10, $this->stock($tomates));
    }

    public function testUnCreneauCompletEstRefuse(): void
    {
        $complet = $this->fabrique->creneau($this->fabrique->point(), 1);
        $this->fabrique->commande($this->fabrique->utilisateur(), $complet);
        $this->ajouterUnProduit();

        $this->refuse("n'est plus disponible", $complet);
        self::assertSame(0, $this->commandesDuClient());
    }

    public function testUneCommandeAnnuleeNeBloquePasLeCreneau(): void
    {
        $creneau = $this->fabrique->creneau($this->fabrique->point(), 1);
        $this->fabrique->commande($this->fabrique->utilisateur(), $creneau, StatusOrder::CANCELED);
        $this->ajouterUnProduit();

        $this->panier->valider($this->client, $creneau);

        self::assertSame(1, $this->commandesDuClient());
    }

    public function testUnCreneauPasseEstRefuse(): void
    {
        $passe = $this->fabrique->creneau($this->fabrique->point(), 5, '-1 day');
        $this->ajouterUnProduit();

        $this->refuse("n'est plus disponible", $passe);
    }

    public function testLaValidationVerrouilleLeCreneauEtLesProduits(): void
    {
        $tomates = $this->fabrique->produit($this->fabrique->producteur(), 'Tomates', 10);
        $this->em->flush();
        $this->panier->ajouter($tomates, 1);

        $journal = self::getContainer()->get('doctrine.debug_data_holder');
        $journal->reset();

        $this->panier->valider($this->client, $this->creneau);

        $verrous = array_filter(
            array_column($journal->getData()['default'] ?? [], 'sql'),
            fn (string $sql) => str_contains($sql, 'FOR UPDATE'),
        );
        self::assertCount(1, array_filter($verrous, fn ($sql) => str_contains($sql, 'time_slot')), 'le créneau doit être verrouillé');
        self::assertCount(1, array_filter($verrous, fn ($sql) => str_contains($sql, 'products')), 'le produit doit être verrouillé');
    }

    public function testUnPanierVideEstRefuse(): void
    {
        $this->em->flush();

        $this->refuse('panier est vide');
    }

    private function refuse(string $message, ?TimeSlot $creneau = null): void
    {
        try {
            $this->panier->valider($this->client, $creneau ?? $this->creneau);
            self::fail('La validation aurait dû être refusée.');
        } catch (\DomainException $e) {
            self::assertStringContainsString($message, $e->getMessage());
        }
    }

    private function ajouterUnProduit(): void
    {
        $produit = $this->fabrique->produit($this->fabrique->producteur(), 'Tomates', 10);
        $this->em->flush();
        $this->panier->ajouter($produit, 1);
    }

    private function changerEnBase(Products $produit, string $affectation): void
    {
        $this->em->getConnection()->executeStatement('UPDATE products SET '.$affectation.' WHERE id = ?', [$produit->getId()]);
    }

    private function stock(Products $produit): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT quantity FROM products WHERE id = ?', [$produit->getId()]);
    }

    private function commandesDuClient(): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM "order" WHERE id_user_id = ?', [$this->client->getId()]);
    }
}
