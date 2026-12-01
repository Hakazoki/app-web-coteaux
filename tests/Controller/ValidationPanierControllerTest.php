<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;

/**
 * Validation du panier par HTTP : les règles s'appliquent aussi aux requêtes envoyées sans passer par le formulaire.
 */
final class ValidationPanierControllerTest extends WebTestCase
{
    use NavigationTrait;

    public function testUnVisiteurNePeutPasValider(): void
    {
        $this->client->request('POST', '/panier/valider');

        self::assertResponseRedirects('/login');
    }

    public function testUnClientValideSonPanier(): void
    {
        $produit = $this->fabrique->produit($this->fabrique->producteur(), 'Tomates', 10);
        $creneau = $this->fabrique->creneau($point = $this->fabrique->point('Grange'), 5);
        $client = $this->fabrique->utilisateur();
        $this->connecter($client);
        $jeton = $this->jeton('panier', '/panier');

        $this->client->request('POST', '/panier/ajouter/'.$produit->getId(), ['_token' => $jeton, 'quantite' => 4]);
        $this->client->request('POST', '/panier/valider', ['_token' => $jeton, 'point' => $point->getId(), 'creneau' => $creneau->getId()]);

        self::assertResponseRedirects('/panier');
        $messages = static::getContainer()->get('messenger.transport.async')->getSent();
        self::assertCount(1, $messages);
        $message = $messages[0]->getMessage();
        self::assertInstanceOf(SendEmailMessage::class, $message);
        self::assertSame($client->getEmail(), $message->getMessage()->getTo()[0]->getAddress());
        self::assertSame('panier/confirmation.html.twig', $message->getMessage()->getHtmlTemplate());
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'est réservé');
        self::assertSame(6, (int) $this->em->getConnection()->fetchOne('SELECT quantity FROM products WHERE id = ?', [$produit->getId()]));
        self::assertSame(1, $this->commandesDe($client->getId()));
    }

    public function testUneRequeteForgeeVersUnCreneauCompletEstRefusee(): void
    {
        $produit = $this->fabrique->produit($this->fabrique->producteur(), 'Tomates', 10);
        $complet = $this->fabrique->creneau($point = $this->fabrique->point('Grange'), 1);
        $this->fabrique->commande($this->fabrique->utilisateur(), $complet);
        $client = $this->fabrique->utilisateur();
        $this->connecter($client);
        $jeton = $this->jeton('panier', '/panier');

        $this->client->request('POST', '/panier/ajouter/'.$produit->getId(), ['_token' => $jeton]);
        $this->client->request('POST', '/panier/valider', ['_token' => $jeton, 'point' => $point->getId(), 'creneau' => $complet->getId()]);

        self::assertResponseRedirects('/panier');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', "Ce créneau n'est plus disponible");
        self::assertSame(0, $this->commandesDe($client->getId()));
        self::assertSame(10, (int) $this->em->getConnection()->fetchOne('SELECT quantity FROM products WHERE id = ?', [$produit->getId()]));
    }

    private function commandesDe(int $client): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM "order" WHERE id_user_id = ?', [$client]);
    }
}
