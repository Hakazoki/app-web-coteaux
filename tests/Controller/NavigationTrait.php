<?php

namespace App\Tests\Controller;

use App\Entity\Users;
use App\Tests\Fabrique;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Client HTTP de test dans une transaction annulée à la fin, connexion et jetons CSRF.
 */
trait NavigationTrait
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Fabrique $fabrique;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();                       // même connexion pour les requêtes et la transaction du test
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->fabrique = new Fabrique($this->em);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    private function connecter(Users $utilisateur): void
    {
        $this->fabrique->enregistrer();
        $this->client->loginUser($this->em->find(Users::class, $utilisateur->getId()));
    }

    /**
     * Jeton CSRF valable dans la session de l'utilisateur connecté.
     */
    private function jeton(string $id, string $page): string
    {
        $this->client->request('GET', $page);
        $requete = $this->client->getRequest();
        $pile = static::getContainer()->get('request_stack');
        $pile->push($requete);
        $jeton = static::getContainer()->get('security.csrf.token_manager')->getToken($id)->getValue();
        $requete->getSession()->save();
        $pile->pop();

        return $jeton;
    }
}
