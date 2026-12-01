<?php

namespace App\Tests\Controller;

use App\Entity\SubOrder;
use App\Entity\Users;
use App\Enum\StatusOrder;
use App\Tests\Fabrique;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ControleAccesTest extends WebTestCase
{
    private const PAGES_COORDINATRICE = ['/admin/dashboard', '/admin/orders', '/admin/slots', '/admin/pickup-points'];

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

    public static function pagesProtegees(): iterable
    {
        foreach ([...self::PAGES_COORDINATRICE, '/dashboard', '/dashboard/preparation.csv', '/my-orders'] as $page) {
            yield $page => [$page];
        }
    }

    #[DataProvider('pagesProtegees')]
    public function testUnVisiteurEstRenvoyeVersLaConnexion(string $page): void
    {
        $this->client->request('GET', $page);

        self::assertResponseRedirects('/login');
    }

    public function testUnClientNAccedeNiAuxPagesCoordinatriceNiAuDashboardProducteur(): void
    {
        $this->connecter($this->fabrique->utilisateur(['ROLE_CLIENT']));

        foreach ([...self::PAGES_COORDINATRICE, '/dashboard'] as $page) {
            $this->client->request('GET', $page);
            self::assertResponseStatusCodeSame(403, $page);
        }
    }

    public function testUnProducteurAccedeASonDashboardMaisPasAuxPagesCoordinatrice(): void
    {
        $this->connecter($this->fabrique->utilisateur(['ROLE_PRODUCTER'], $this->fabrique->producteur()));

        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();

        foreach (self::PAGES_COORDINATRICE as $page) {
            $this->client->request('GET', $page);
            self::assertResponseStatusCodeSame(403, $page);
        }
    }

    public function testLaCoordinatriceAccedeASesPagesMaisPasAuDashboardProducteur(): void
    {
        $this->connecter($this->fabrique->utilisateur(['ROLE_COORDINATOR']));

        foreach (self::PAGES_COORDINATRICE as $page) {
            $this->client->request('GET', $page);
            self::assertResponseIsSuccessful($page);
        }

        $this->client->request('GET', '/dashboard');
        self::assertResponseStatusCodeSame(403);
    }

    public function testUnProducteurPrepareSaLigneDepuisLeDashboard(): void
    {
        [$didier, $ligneDidier] = $this->producteurAvecUneLigne('Didier');
        $this->connecter($didier);

        $crawler = $this->client->request('GET', '/dashboard');
        $this->client->submit($crawler->filter('form[action$="/order-lines/'.$ligneDidier.'/prepare"]')->form());

        self::assertResponseRedirects('/dashboard');
        self::assertSame(StatusOrder::PREPARE, $this->em->find(SubOrder::class, $ligneDidier)->getStatus());
    }

    public function testUnProducteurNePeutPasPreparerLaLigneDUnAutre(): void
    {
        [$didier] = $this->producteurAvecUneLigne('Didier');
        [, $ligneMaya] = $this->producteurAvecUneLigne('Maya');
        $this->connecter($didier);

        $this->client->request('POST', '/dashboard/order-lines/'.$ligneMaya.'/prepare', ['_token' => $this->jeton('prepare'.$ligneMaya)]);

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('ne vous concerne pas', $this->client->getResponse()->getContent());
        self::assertSame(StatusOrder::PENDING, $this->em->find(SubOrder::class, $ligneMaya)->getStatus());
    }

    public function testLesActionsSansJetonCsrfSontRefusees(): void
    {
        [$didier, $ligne] = $this->producteurAvecUneLigne('Didier');
        $this->connecter($didier);
        $this->client->request('POST', '/dashboard/order-lines/'.$ligne.'/prepare');
        self::assertResponseStatusCodeSame(403);

        $commande = $this->em->find(SubOrder::class, $ligne)->getIdOrder()->getId();
        $this->connecter($this->fabrique->utilisateur(['ROLE_COORDINATOR']));
        $this->client->request('POST', '/admin/orders/'.$commande.'/pickup');
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return array{Users, int} le compte du producteur et l'id d'une de ses lignes à préparer
     */
    private function producteurAvecUneLigne(string $nom): array
    {
        $producteur = $this->fabrique->producteur($nom);
        $compte = $this->fabrique->utilisateur(['ROLE_PRODUCTER'], $producteur);
        $ligne = $this->fabrique->ligne(
            $this->fabrique->commande($this->fabrique->utilisateur()),
            $this->fabrique->produit($producteur, 'Produit de '.$nom),
        );
        $this->fabrique->enregistrer();

        return [$compte, $ligne->getId()];
    }

    private function connecter(Users $utilisateur): void
    {
        $this->fabrique->enregistrer();
        $this->client->loginUser($this->em->find(Users::class, $utilisateur->getId()));
    }

    private function jeton(string $id): string
    {
        $this->client->request('GET', '/dashboard');                 // ouvre la session du producteur connecté
        $requete = $this->client->getRequest();
        $pile = static::getContainer()->get('request_stack');
        $pile->push($requete);
        $jeton = static::getContainer()->get('security.csrf.token_manager')->getToken($id)->getValue();
        $requete->getSession()->save();
        $pile->pop();

        return $jeton;
    }
}
