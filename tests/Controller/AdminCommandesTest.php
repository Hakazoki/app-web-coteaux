<?php

namespace App\Tests\Controller;

use App\Tests\Fabrique;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminCommandesTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Fabrique $fabrique;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->fabrique = new Fabrique($this->em);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testLesPagesCommandesAffichentLeCreneau(): void
    {
        $creneau = $this->fabrique->creneau($this->fabrique->point('Grange des Coteaux'), 5, 'yesterday 17:00');
        $commande = $this->fabrique->commande($this->fabrique->utilisateur(), $creneau);
        $coordinatrice = $this->fabrique->utilisateur(['ROLE_COORDINATOR']);
        $this->fabrique->enregistrer();
        $this->client->loginUser($this->em->find($coordinatrice::class, $coordinatrice->getId()));
        $jour = (new \DateTimeImmutable('yesterday'))->format('d/m/Y');

        $this->client->request('GET', '/admin/dashboard');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/orders');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', $jour.' 17:00');

        $this->client->request('GET', '/admin/orders/'.$commande->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', $jour.', 17:00 – 19:00');
        self::assertSelectorTextContains('table', 'Grange des Coteaux');
    }
}
