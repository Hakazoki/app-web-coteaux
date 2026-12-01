<?php

namespace App\Tests;

use App\Entity\Order;
use App\Entity\PickupPoint;
use App\Entity\Producter;
use App\Entity\Products;
use App\Entity\SubOrder;
use App\Entity\TimeSlot;
use App\Entity\Users;
use App\Enum\Activity;
use App\Enum\PickupLocation;
use App\Enum\PricingType;
use App\Enum\StatusOrder;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Crée des données temporaires pour les tests d'intégration.
 */
final class Fabrique
{
    private int $n = 0;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function utilisateur(array $roles = ['ROLE_CLIENT'], ?Producter $producteur = null): Users
    {
        $u = (new Users())
            ->setEmail(sprintf('test%d@exemple.test', ++$this->n)) //incrément pour assurer des email unique au sein d'un test.
            ->setPassword('inutilisé')
            ->setRoles($roles)
            ->setFirstName('Prénom'.$this->n)
            ->setLastName('Nom'.$this->n)
            ->setIdProducter($producteur);

        return $this->garder($u);
    }

    public function producteur(string $nom = 'Didier'): Producter
    {
        return $this->garder((new Producter())->setActivity(Activity::VEGETABLE)->setFirstName($nom)->setLastName('Test'));
    }

    public function produit(Producter $producteur, string $nom = 'Tomates', int $stock = 10): Products
    {
        return $this->garder((new Products())
            ->setName($nom)->setDelay(1)->setImage('x.jpg')->setPrice(3.5)->setQuantity($stock)
            ->setPricingType(PricingType::KG)->setIdProducter($producteur));
    }

    public function point(string $nom = 'Grange'): PickupPoint
    {
        return $this->garder((new PickupPoint())->setName($nom)->setLocation(PickupLocation::BARN));
    }

    public function creneau(PickupPoint $point, int $capacite, string $debut = '+1 day'): TimeSlot
    {
        $start = new \DateTimeImmutable($debut);

        return $this->garder((new TimeSlot())->setPickupPoint($point)->setCapacity($capacite)
            ->setStartAt($start)->setEndAt($start->modify('+2 hours')));
    }

    public function commande(Users $client, ?TimeSlot $creneau = null, StatusOrder $etat = StatusOrder::PENDING): Order
    {
        $o = (new Order())->setIdUser($client)->setStatus($etat)->setTotalPrice(10)
            ->setTimeSlot(new \DateTime('+1 day'));
        $creneau?->addOrder($o);

        return $this->garder($o);
    }

    public function ligne(Order $commande, Products $produit, StatusOrder $etat = StatusOrder::PENDING, float $quantite = 1): SubOrder
    {
        $l = (new SubOrder())->setIdProducts($produit)->setQuantity($quantite)->setPrice(3.5)
            ->setStatus($etat)->setProducterTimeSlot(new \DateTime('+1 day'));
        $commande->addSubOrder($l);

        return $this->garder($l);
    }

    public function enregistrer(): void
    {
        $this->em->flush();
        $this->em->clear();
    }

    private function garder(object $objet): object
    {
        $this->em->persist($objet);

        return $objet;
    }
}
