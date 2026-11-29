<?php

namespace App\Controller;

use App\Dto\QuantitePanier;
use App\Entity\Products;
use App\Service\Panier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/panier')]
final class PanierController extends AbstractController
{
    public function __construct(private readonly Panier $panier)
    {
    }

    #[Route(name: 'app_panier', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('panier/index.html.twig', [
            'lignes' => $this->panier->lignes(),
            'total' => $this->panier->total(),
        ]);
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
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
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
