<?php

namespace App\Tests\Controller;

use App\Tests\Fabrique;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PreparationControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Fabrique $fabrique;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();                       // même connexion pour la requête et la transaction du test
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->fabrique = new Fabrique($this->em);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testExportRefuseSansConnexion(): void
    {
        $this->client->request('GET', '/dashboard/preparation.csv');

        self::assertResponseRedirects('/login');
    }

    public function testExportRefuseAUnClient(): void
    {
        $client = $this->fabrique->utilisateur(['ROLE_USER']);
        $this->fabrique->enregistrer();
        $this->client->loginUser($this->em->find($client::class, $client->getId()));

        $this->client->request('GET', '/dashboard/preparation.csv');

        self::assertResponseStatusCodeSame(403);
    }

    public function testLeProducteurTelechargeSaListe(): void
    {
        $didier = $this->fabrique->producteur('Didier');
        $maya = $this->fabrique->producteur('Maya');
        $compte = $this->fabrique->utilisateur(['ROLE_PRODUCTER'], $didier);
        $commande = $this->fabrique->commande($this->fabrique->utilisateur());
        $this->fabrique->ligne($commande, $this->fabrique->produit($didier, 'Tomates'), quantite: 2);
        $this->fabrique->ligne($commande, $this->fabrique->produit($maya, 'Miel'));
        $this->fabrique->enregistrer();

        $this->client->loginUser($this->em->find($compte::class, $compte->getId()));
        $crawler = $this->client->request('GET', '/dashboard');
        $this->client->click($crawler->selectLink('Exporter la liste (CSV)')->link());

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/csv; charset=UTF-8');
        self::assertStringContainsString('attachment; filename=preparation-', $this->client->getResponse()->headers->get('Content-Disposition'));
        $csv = $this->client->getResponse()->getContent();
        self::assertStringContainsString('Tomates;2;', $csv);
        self::assertStringNotContainsString('Miel', $csv);
    }
}
