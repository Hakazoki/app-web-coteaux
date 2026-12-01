<?php

namespace App\Controller;

use App\Dto\QuantitePanier;
use App\Entity\Products;
use App\Entity\Users;
use App\Repository\PickupPointRepository;
use App\Repository\TimeSlotRepository;
use App\Service\ConfirmationCommande;
use App\Service\Panier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/panier')]
final class PanierController extends AbstractController
{
    public function __construct(
        private readonly Panier $panier,
        private readonly ConfirmationCommande $confirmationCommande,
    ) {
    }

    #[Route(name: 'app_panier', methods: ['GET'])]
    public function index(PickupPointRepository $points, TimeSlotRepository $creneaux): Response
    {
        return $this->render('panier/index.html.twig', [
            'lignes' => $this->panier->lignes(),
            'total' => $this->panier->total(),
            'points' => $points->findBy([], ['name' => 'ASC']),
            'creneaux' => $creneaux->findAvailable(),
        ]);
    }

    #[Route('/valider', name: 'app_panier_valider', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function valider(Request $request, TimeSlotRepository $creneaux, #[CurrentUser] Users $client): Response
    {
        $this->verifierJeton($request);

        $creneau = $creneaux->find($request->request->getInt('creneau'));
        if (null === $creneau || $creneau->getPickupPoint()?->getId() !== $request->request->getInt('point')) {
            $this->addFlash('warning', 'Choisissez un lieu de retrait et un créneau.');

            return $this->redirectToRoute('app_panier');
        }

        try {
            $commande = $this->panier->valider($client, $creneau);
        } catch (\DomainException $e) {
            $this->addFlash('warning', $e->getMessage());

            return $this->redirectToRoute('app_panier');
        }

        $this->confirmationCommande->envoyer($commande);

        $this->addFlash('commande', sprintf('Votre créneau du %s au point de retrait « %s » est réservé.',
            $creneau->getStartAt()->format('d/m/Y à H\hi'), $creneau->getPickupPoint()->getName()));

        return $this->redirectToRoute('app_panier');
    }

    #[Route('/ajouter/{id}', name: 'app_panier_ajouter', methods: ['POST'])]
    public function ajouter(
        Products $produit,
        Request $request,
        #[MapRequestPayload] QuantitePanier $donnees = new QuantitePanier(),
    ): Response {
        $this->verifierJeton($request);
        $quantite = $this->panier->ajouter($produit, $donnees->quantite);

        if ($this->veutDuJson($request)) {
            return $this->etat($produit, $quantite);
        }
        $this->addFlash(0 === $quantite ? 'warning' : 'success', 0 === $quantite
            ? sprintf('« %s » n\'est plus disponible.', $produit->getName())
            : sprintf('« %s » ajouté au panier.', $produit->getName()));

        return $this->redirectToRoute('app_panier');
    }

    #[Route('/modifier/{id}', name: 'app_panier_modifier', methods: ['POST'])]
    public function modifier(
        Products $produit,
        Request $request,
        #[MapRequestPayload] QuantitePanier $donnees,
    ): JsonResponse {
        $this->verifierJeton($request);

        return $this->etat($produit, $this->panier->changerQuantite($produit, $donnees->quantite));
    }

    #[Route('/retirer/{id}', name: 'app_panier_retirer', methods: ['POST'])]
    public function retirer(Products $produit, Request $request): Response
    {
        $this->verifierJeton($request);
        $this->panier->retirer($produit);

        return $this->veutDuJson($request) ? $this->etat($produit, 0) : $this->redirectToRoute('app_panier');
    }

    #[Route('/vider', name: 'app_panier_vider', methods: ['POST'])]
    public function vider(Request $request): Response
    {
        $this->verifierJeton($request);
        $this->panier->vider();

        return $this->redirectToRoute('app_panier');
    }

    private function etat(Products $produit, int $quantite): JsonResponse
    {
        return $this->json([
            'quantite' => $quantite,
            'stock' => $produit->getQuantity(),
            'sousTotal' => self::euros($quantite * (float) $produit->getPrice()),
            'total' => self::euros($this->panier->total()),
            'nombreArticles' => $this->panier->nombreArticles(),
        ]);
    }

    private function verifierJeton(Request $request): void
    {
        $jeton = $request->headers->get('X-CSRF-Token') ?? $request->request->getString('_token');
        if (!$this->isCsrfTokenValid('panier', $jeton)) {
            throw $this->createAccessDeniedException('Security token invalide, rechargez la page.');
        }
    }

    private function veutDuJson(Request $request): bool
    {
        return 'json' === $request->getPreferredFormat();
    }

    private static function euros(float $montant): string
    {
        return number_format($montant, 2, ',', ' ').' €';
    }
}
