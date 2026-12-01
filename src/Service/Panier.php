<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\Products;
use App\Entity\SubOrder;
use App\Entity\TimeSlot;
use App\Entity\Users;
use App\Enum\Status;
use App\Enum\StatusOrder;
use App\Repository\ProductsRepository;
use Doctrine\DBAL\LockMode;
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
     * Créneau et produits sont verrouillés puis relus en base : deux clients qui valident en même temps
     * ne peuvent ni dépasser la capacité du créneau (RG2) ni le stock (RG1).
     *
     * @throws \DomainException si le panier est vide, le créneau indisponible ou un produit indisponible ou en rupture
     */
    public function valider(Users $client, TimeSlot $creneau): Order
    {
        $quantites = $this->quantites();
        if ([] === $quantites) {
            throw new \DomainException('Votre panier est vide.');
        }
        ksort($quantites);                                   // toujours le même ordre de verrouillage : pas d'interblocage

        $connexion = $this->em->getConnection();
        $connexion->beginTransaction();
        try {
            $this->em->lock($creneau, LockMode::PESSIMISTIC_WRITE);
            $reservees = (int) $this->em->createQuery('SELECT COUNT(o.id) FROM App\Entity\Order o WHERE o.time_slot = :creneau AND o.status <> :annulee')
                ->setParameter('creneau', $creneau)
                ->setParameter('annulee', StatusOrder::CANCELED)
                ->getSingleScalarResult();
            if ($reservees >= $creneau->getCapacity() || $creneau->getStartAt() <= new \DateTimeImmutable()) {
                throw new \DomainException('Ce créneau n\'est plus disponible, choisissez-en un autre.');
            }

            $lignes = [];
            foreach ($quantites as $id => $quantite) {
                $produit = $this->produits->find($id)
                    ?? throw new \DomainException('Un produit de votre panier n\'existe plus.');
                $this->em->refresh($produit, LockMode::PESSIMISTIC_WRITE);

                if (Status::DISPO !== $produit->getStatus()) {
                    throw new \DomainException(sprintf('« %s » n\'est plus disponible.', $produit->getName()));
                }
                if ($quantite > (int) $produit->getQuantity()) {
                    throw new \DomainException(sprintf('Stock insuffisant pour « %s » : il en reste %d.', $produit->getName(), $produit->getQuantity()));
                }
                $lignes[] = [$produit, $quantite];
            }

            $commande = (new Order())
                ->setIdUser($client)
                ->setPickupLocation($creneau->getPickupPoint()->getLocation());
            $creneau->addOrder($commande);
            $this->em->persist($commande);

            $total = 0.0;
            foreach ($lignes as [$produit, $quantite]) {
                $produit->setQuantity((int) $produit->getQuantity() - $quantite);
                $prixLigne = round($quantite * (float) $produit->getPrice(), 2);
                $total += $prixLigne;

                $ligne = (new SubOrder())
                    ->setIdProducts($produit)
                    ->setQuantity($quantite)
                    ->setPrice($prixLigne)
                    ->setProducterTimeSlot(\DateTime::createFromImmutable($creneau->getStartAt()));
                $commande->addSubOrder($ligne);
                $this->em->persist($ligne);
            }
            $commande->setTotalPrice(round($total, 2));

            $this->em->flush();
            $connexion->commit();
        } catch (\Throwable $e) {
            $connexion->rollBack();
            throw $e;
        }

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
