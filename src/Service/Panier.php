<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\Products;
use App\Entity\SubOrder;
use App\Entity\TimeSlot;
use App\Entity\Users;
use App\Enum\Status;
use App\Repository\ProductsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class Panier
{
    private const CLE_SESSION = 'panier';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProductsRepository $produits,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Transforme le panier en commande réservée sur un créneau. Le paiement se fait sur place.
     *
     * @throws \DomainException si le panier est vide, le créneau indisponible ou un stock insuffisant
     */
    public function valider(Users $client, TimeSlot $creneau): Order
    {
        $lignes = $this->lignes();
        if ([] === $lignes) {
            throw new \DomainException('Votre panier est vide.');
        }
        if ($creneau->isFull() || $creneau->getStartAt() <= new \DateTimeImmutable()) {
            throw new \DomainException('Ce créneau n\'est plus disponible, choisissez-en un autre.');
        }

        $commande = (new Order())
            ->setIdUser($client)
            ->setPickupLocation($creneau->getPickupPoint()->getLocation())
            ->setTotalPrice($this->total());
        $creneau->addOrder($commande);
        $this->em->persist($commande);

        foreach ($lignes as ['produit' => $produit, 'quantite' => $quantite]) {
            if ($quantite > (int) $produit->getQuantity()) {
                throw new \DomainException(sprintf('Stock insuffisant pour « %s ».', $produit->getName()));
            }
            $produit->setQuantity((int) $produit->getQuantity() - $quantite);

            $ligne = (new SubOrder())
                ->setIdProducts($produit)
                ->setQuantity($quantite)
                ->setPrice((float) $produit->getPrice())
                ->setProducterTimeSlot(\DateTime::createFromImmutable($creneau->getStartAt()));
            $commande->addSubOrder($ligne);
            $this->em->persist($ligne);
        }

        $this->em->flush();
        $this->vider();

        return $commande;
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
