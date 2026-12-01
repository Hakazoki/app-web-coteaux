<?php

namespace App\Tests\Service;

use App\Entity\Products;
use App\Enum\Status;
use App\Repository\ProductsRepository;
use App\Service\Panier;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class PanierTest extends TestCase
{
    private Products $tomates;
    private Products $miel;
    private Panier $panier;

    protected function setUp(): void
    {
        $this->tomates = $this->produit(1, 'Tomates', 3.5, 10);
        $this->miel = $this->produit(2, 'Miel', 8.0, 2);

        $repository = $this->createStub(ProductsRepository::class);
        $repository->method('findBy')->willReturnCallback(
            fn (array $criteres) => array_values(array_filter(
                [$this->tomates, $this->miel],
                fn (Products $p) => in_array($p->getId(), $criteres['id'], true),
            )),
        );

        $requete = new Request();
        $requete->setSession(new Session(new MockArraySessionStorage()));
        $pile = new RequestStack();
        $pile->push($requete);

        $this->panier = new Panier($pile, $repository, $this->createStub(EntityManagerInterface::class));
    }

    public function testAjoutCumuleQuantites(): void
    {
        $this->panier->ajouter($this->tomates, 2);
        $this->panier->ajouter($this->tomates, 3);

        self::assertSame([1 => 5], $this->panier->quantites());
        self::assertSame(5, $this->panier->nombreArticles());
    }

    public function testQuantitePlafonneeAuStock(): void
    {
        self::assertSame(2, $this->panier->ajouter($this->miel, 5));
        self::assertSame(2, $this->panier->changerQuantite($this->miel, 99));
    }

    public function testQuantiteNulleRetireProduit(): void
    {
        $this->panier->ajouter($this->tomates, 2);

        self::assertSame(0, $this->panier->changerQuantite($this->tomates, -3));
        self::assertSame([], $this->panier->quantites());
    }

    public function testProduitIndisponibleRefuse(): void
    {
        $this->tomates->setStatus(Status::NODISPO);

        self::assertSame(0, $this->panier->ajouter($this->tomates));
        self::assertSame([], $this->panier->quantites());
    }

    public function testCalculTotal(): void
    {
        $this->panier->ajouter($this->tomates, 2);
        $this->panier->ajouter($this->miel, 1);

        self::assertEqualsWithDelta(15.0, $this->panier->total(), 0.001);
        self::assertCount(2, $this->panier->lignes());
    }

    private function produit(int $id, string $nom, float $prix, int $stock): Products
    {
        $produit = (new Products())->setName($nom)->setPrice($prix)->setQuantity($stock);
        (new \ReflectionProperty(Products::class, 'id'))->setValue($produit, $id);

        return $produit;
    }
}
