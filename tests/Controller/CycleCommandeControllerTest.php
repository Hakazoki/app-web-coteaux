<?php

namespace App\Tests\Controller;

use App\Entity\Order;
use App\Entity\SubOrder;
use App\Enum\StatusOrder;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * RG4 de bout en bout : deux producteurs préparent une même commande, puis la coordinatrice enregistre le retrait.
 */
final class CycleCommandeControllerTest extends WebTestCase
{
    use NavigationTrait;

    public function testDeuxProducteursPreparentPuisLaCommandeEstRetiree(): void
    {
        $didier = $this->fabrique->producteur('Didier');
        $maya = $this->fabrique->producteur('Maya');
        $compteDidier = $this->fabrique->utilisateur(['ROLE_PRODUCTER'], $didier);
        $compteMaya = $this->fabrique->utilisateur(['ROLE_PRODUCTER'], $maya);
        $commande = $this->fabrique->commande($this->fabrique->utilisateur());
        $tomates = $this->fabrique->ligne($commande, $this->fabrique->produit($didier, 'Tomates'));
        $miel = $this->fabrique->ligne($commande, $this->fabrique->produit($maya, 'Miel'));
        $this->fabrique->enregistrer();

        $this->connecter($compteDidier);
        $this->preparerDepuisLeDashboard($tomates->getId());
        self::assertSelectorTextContains('.ui.success.message', 'Ligne de commande marquée comme préparée');
        self::assertSame(StatusOrder::PREPARE, $this->etat($commande->getId()));

        $this->connecter($compteMaya);
        $this->preparerDepuisLeDashboard($miel->getId());
        self::assertSelectorTextContains('.ui.success.message', 'est maintenant prête');
        self::assertSame(StatusOrder::READY, $this->etat($commande->getId()));
        self::assertSame(StatusOrder::READY, $this->em->find(SubOrder::class, $miel->getId())->getStatus());

        $this->connecter($this->fabrique->utilisateur(['ROLE_COORDINATOR']));
        $this->retirer($commande->getId());
        self::assertSelectorTextContains('.ui.success.message', 'marquée comme retirée');
        self::assertSame(StatusOrder::FINISHED, $this->etat($commande->getId()));
    }

    public function testLaCoordinatriceNePeutPasRetirerUneCommandePasPrete(): void
    {
        $commande = $this->fabrique->commande($this->fabrique->utilisateur(), etat: StatusOrder::PREPARE);
        $this->connecter($this->fabrique->utilisateur(['ROLE_COORDINATOR']));

        $this->retirer($commande->getId());

        self::assertSelectorTextContains('.ui.error.message', 'seule une commande prête peut être retirée');
        self::assertSame(StatusOrder::PREPARE, $this->etat($commande->getId()));
    }

    public function testUneLigneDUneCommandeAnnuleeNEstPlusProposeeAuProducteur(): void
    {
        $didier = $this->fabrique->producteur('Didier');
        $compte = $this->fabrique->utilisateur(['ROLE_PRODUCTER'], $didier);
        $annulee = $this->fabrique->commande($this->fabrique->utilisateur(), etat: StatusOrder::CANCELED);
        $ligne = $this->fabrique->ligne($annulee, $this->fabrique->produit($didier));
        $this->connecter($compte);

        $crawler = $this->client->request('GET', '/dashboard');

        self::assertCount(0, $crawler->filter('form[action$="/order-lines/'.$ligne->getId().'/prepare"]'));
    }

    private function preparerDepuisLeDashboard(int $ligne): void
    {
        $crawler = $this->client->request('GET', '/dashboard');
        $this->client->submit($crawler->filter('form[action$="/order-lines/'.$ligne.'/prepare"]')->form());
        self::assertResponseRedirects('/dashboard');
        $this->client->followRedirect();
    }

    private function retirer(int $commande): void
    {
        $this->client->request('POST', '/admin/orders/'.$commande.'/pickup', ['_token' => $this->jeton('pickup'.$commande, '/admin/dashboard')]);
        self::assertResponseRedirects('/admin/dashboard');
        $this->client->followRedirect();
    }

    private function etat(int $commande): StatusOrder
    {
        $this->em->clear();

        return $this->em->find(Order::class, $commande)->getStatus();
    }
}
