<?php

namespace App\Service;

use App\Entity\Products;
use App\Enum\Status;
use App\Repository\ProductsRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class Panier
{
    private const CLE_SESSION = 'panier';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProductsRepository $produits,
    ) {
    }

    public function ajouter(Products $produit, int $quantite = 1): int
    {
        $actuelle = $this->quantites()[$produit->getId()] ?? 0;

        return $this->changerQuantite($produit, $actuelle + $quantite);
    }

    public function changerQuantite(Products $produit, int $quantite): int
    {
        $max = Status::DISPO === $produit->getStatus() ? max(0, (int) $produit->getQuantity()) : 0;
        $quantite = max(0, min($quantite, $max));

        $quantites = $this->quantites();
        if (0 === $quantite) {
            unset($quantites[$produit->getId()]);
        } else {
            $quantites[$produit->getId()] = $quantite;
        }
        $this->session()->set(self::CLE_SESSION, $quantites);

        return $quantite;
    }

    public function retirer(Products $produit): void
    {
        $this->changerQuantite($produit, 0);
    }

    public function vider(): void
    {
        $this->session()->remove(self::CLE_SESSION);
    }

    public function quantites(): array
    {
        return $this->session()->get(self::CLE_SESSION, []);
    }

    public function lignes(): array
    {
        $quantites = $this->quantites();
        if ([] === $quantites) {
            return [];
        }

        $lignes = [];
        foreach ($this->produits->findBy(['id' => array_keys($quantites)]) as $produit) {
            $quantite = $quantites[$produit->getId()];
            $lignes[] = [
                'produit' => $produit,
                'quantite' => $quantite,
                'sousTotal' => $quantite * (float) $produit->getPrice(),
            ];
        }

        return $lignes;
    }

    public function total(): float
    {
        return array_sum(array_column($this->lignes(), 'sousTotal'));
    }

    public function nombreArticles(): int
    {
        return array_sum($this->quantites());
    }

    private function session(): SessionInterface
    {
        return $this->requestStack->getSession();
    }
}
