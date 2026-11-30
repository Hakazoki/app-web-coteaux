<?php

namespace App\Tests\Entity;

use App\Entity\Products;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ProductsValidationTest extends KernelTestCase
{
    private ValidatorInterface $validateur;

    protected function setUp(): void
    {
        $this->validateur = self::getContainer()->get(ValidatorInterface::class);
    }

    public function testProduitValide(): void
    {
        self::assertCount(0, $this->validateur->validate($this->produit()));
    }

    public function testProduitVideRefuse(): void
    {
        $erreurs = $this->validateur->validate(new Products());

        self::assertEqualsCanonicalizing(
            ['name', 'delay', 'image', 'price', 'quantity'],
            array_map(fn ($e) => $e->getPropertyPath(), iterator_to_array($erreurs)),
        );
    }

    public function testValeursNegativesRefusees(): void
    {
        $produit = $this->produit()->setPrice(-2)->setQuantity(-1)->setDelay(-3);

        $chemins = array_map(fn ($e) => $e->getPropertyPath(), iterator_to_array($this->validateur->validate($produit)));

        self::assertEqualsCanonicalizing(['price', 'quantity', 'delay'], $chemins);
    }

    public function testPrixNulRefuse(): void
    {
        $erreurs = $this->validateur->validate($this->produit()->setPrice(0));

        self::assertCount(1, $erreurs);
        self::assertSame('price', $erreurs[0]->getPropertyPath());
    }

    private function produit(): Products
    {
        return (new Products())
            ->setName('Tomates')
            ->setDelay(1)
            ->setImage('tomates.jpg')
            ->setPrice(3.5)
            ->setQuantity(10);
    }
}
