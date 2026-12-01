<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    use NavigationTrait;

    public function testLeCarrouselUtiliseLesImagesDesProduits(): void
    {
        $this->fabrique->produit($this->fabrique->producteur(), 'Tomates');
        $this->fabrique->enregistrer();

        $this->client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('img[src="x.jpg"][alt="Tomates"]');
    }
}
