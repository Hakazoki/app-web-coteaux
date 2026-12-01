<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\SubOrder;
use App\Enum\StatusOrder;
use App\Exception\TransitionImpossible;

/**
 * RG4 : en attente → en préparation → prête → retirée (ou annulée).
 * Une commande devient « prête » toute seule quand toutes ses lignes sont préparées.
 */
final class CycleCommande
{
    private const EN_COURS = [StatusOrder::PENDING, StatusOrder::PREPARE];

    public function marquerLignePrete(SubOrder $ligne): void
    {
        $commande = $ligne->getIdOrder();

        if (!in_array($commande->getStatus(), self::EN_COURS, true)) {
            throw new TransitionImpossible(sprintf('La commande #%d est « %s », ses lignes ne peuvent plus être préparées.', $commande->getId(), $commande->getStatus()->value));
        }
        if (!in_array($ligne->getStatus(), self::EN_COURS, true)) {
            throw new TransitionImpossible('Cette ligne est déjà prête.');
        }

        $ligne->setStatus(StatusOrder::READY);

        $toutesPretes = $commande->getSubOrders()->forAll(fn ($i, SubOrder $l) => StatusOrder::READY === $l->getStatus());
        $commande->setStatus($toutesPretes ? StatusOrder::READY : StatusOrder::PREPARE);
    }

    public function enregistrerRetrait(Order $commande): void
    {
        if (StatusOrder::READY !== $commande->getStatus()) {
            throw new TransitionImpossible(sprintf("La commande #%d est « %s » : seule une commande prête peut être retirée.", $commande->getId(), $commande->getStatus()->value));
        }

        $commande->setStatus(StatusOrder::FINISHED);
    }
}
