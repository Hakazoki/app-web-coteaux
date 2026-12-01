<?php

namespace App\Service;

use App\Entity\Producter;
use App\Entity\SubOrder;
use App\Enum\StatusOrder;
use App\Repository\SubOrderRepository;

final class ListePreparation
{
    private const ENTETES = ['Commande', 'Retrait le', 'Point de retrait', 'Client', 'Produit', 'Quantité', 'Unité', 'État'];

    public function __construct(private readonly SubOrderRepository $lignes)
    {
    }

    /**
     * @return list<SubOrder>
     */
    public function pour(Producter $producteur): array
    {
        return $this->lignes->createQueryBuilder('l')
            ->join('l.Id_Products', 'p')
            ->join('l.Id_Order', 'o')
            ->leftJoin('o.slot', 's')
            ->where('p.Id_Producter = :producteur')
            ->andWhere('l.status IN (:a_preparer)')
            ->andWhere('o.status NOT IN (:terminees)')
            ->setParameter('producteur', $producteur)
            ->setParameter('a_preparer', [StatusOrder::PENDING, StatusOrder::PREPARE])
            ->setParameter('terminees', [StatusOrder::FINISHED, StatusOrder::CANCELED])
            ->orderBy('s.startAt', 'ASC')
            ->addOrderBy('o.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Exporte la liste au format CSV.
     */
    public function versCsv(iterable $lignes): string
    {
        $flux = fopen('php://temp', 'r+');
        fwrite($flux, "\xEF\xBB\xBF");
        fputcsv($flux, self::ENTETES, ';', '"', ''); // UTF-8 BOM pour compatibilité Excel.

        foreach ($lignes as $ligne) {
            $commande = $ligne->getIdOrder();
            $produit = $ligne->getIdProducts();
            $client = $commande->getIdUser();
            $creneau = $commande->getSlot();

            fputcsv($flux, [
                $commande->getId(),
                ($creneau?->getStartAt() ?? $commande->getTimeSlot())?->format('d/m/Y H:i'),
                $creneau?->getPickupPoint()?->getName() ?? $commande->getPickupLocation()->value,
                trim($client?->getFirstName().' '.$client?->getLastName()),
                $produit->getName(),
                str_replace('.', ',', (string) $ligne->getQuantity()),
                $produit->getPricingType()->value,
                $ligne->getStatus()->value,
            ], ';', '"', '');
        }

        rewind($flux);
        $csv = stream_get_contents($flux);
        fclose($flux);

        return $csv;
    }
}
