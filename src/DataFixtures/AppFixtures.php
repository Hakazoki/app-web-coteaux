<?php

namespace App\DataFixtures;

use App\Enum\{Activity, PickupLocation, PricingType, Status, StatusOrder};
use App\Factory\{ProducterFactory, UsersFactory, ProductsFactory, OrderFactory, SubOrderFactory, PickupPointFactory, TimeSlotFactory};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        //Création des utilisateurs, du profil coordinateur et des profils producteurs qui sont chacun relié à leur activité et à leurs produits
        UsersFactory::createOne(['email'=>'coord@example.test','password'=>'coord123','roles'=>['ROLE_COORDINATOR']]);
        $catalogue = [
            'CHEESE' => [['Camembert',5.50],['Tomme fermière',19.00,PricingType::KG],['Fromage de chèvre',4.20]],
            'WINE' => [['Vin rouge',9.50],['Vin blanc',8.50],['Vin rosé',7.50]],
            'CHICKEN' => [['Poulet entier',12.00,PricingType::KG],['Filets de poulet',16.00,PricingType::KG],['Cuisses de poulet',9.00,PricingType::KG]],
            'JUICE' => [['Jus de pomme',3.50],['Jus pétillant',4.50],['Jus pomme-poire',4.00]],
            'HONEY' => [['Miel de fleurs',7.50],['Miel de châtaignier',9.00],['Miel de printemps',8.00]],
            'BREAD' => [['Baguette',1.20],['Pain de campagne',4.50],['Brioche',6.00]],
            'VEGETABLE' => [['Carottes',2.50,PricingType::KG],['Tomates',4.00,PricingType::KG],['Pommes de terre',2.00,PricingType::KG]],
            'HERB' => [['Verveine',4.00],['Camomille',4.50],['Menthe séchée',3.50]],
        ];
        //Mêmes noms que la page producteurs (templates/producers.html.twig)
        $names = [
            'CHEESE' => ['Rodolphe','du smegma'], 'WINE' => ['Romain','Conti'], 'CHICKEN' => ['Kadoc',''],
            'JUICE' => ['Steve','Jobs'], 'HONEY' => ['Maya',''], 'BREAD' => ['Laura','Felpin'],
            'VEGETABLE' => ['Didier','Deschamps'], 'HERB' => ['Panoramix',''],
        ];
        $products = [];
        foreach (Activity::cases() as $activity) {
            [$firstName, $lastName] = $names[$activity->name];
            $producer = ProducterFactory::createOne(['activity'=>$activity,'first_name'=>$firstName,'last_name'=>$lastName]);
            UsersFactory::createOne([
                'email'=>$activity === Activity::CHEESE ? 'producter@example.test' : strtolower($activity->name).'@example.test',
                'password'=>'producter123','roles'=>['ROLE_PRODUCTER'],
                'id_Producter'=>$producer,'first_name'=>$producer->getFirstName(),'last_name'=>$producer->getLastName(),
            ]);
            foreach ($catalogue[$activity->name] as $entry) {
                $products[] = ProductsFactory::createOne([
                    'id_Producter'=>$producer,'name'=>$entry[0],'price'=>$entry[1],
                    'pricing_type'=>$entry[2] ?? PricingType::UNIT,'quantity'=>100,
                    'status'=>Status::DISPO,'delay'=>1,'description'=>'Produit local : '.$entry[0],
                ]);
            }
        }
        //Client de démonstration avec des identifiants connus (README), il reçoit la première commande
        $clients = [
            UsersFactory::createOne(['email'=>'client@example.test','password'=>'client123','roles'=>['ROLE_USER'],'first_name'=>'Camille','last_name'=>'Dupont']),
            ...UsersFactory::createMany(19),
        ];

        //Création des endroits de réception et leurs créneaux
        $slots = [];
        foreach (PickupLocation::cases() as $location) {
            $point = PickupPointFactory::createOne(['location'=>$location,'name'=>ucfirst($location->value)]);
            foreach ([-7, 7] as $offset) {
                for ($hour=9; $hour<12; $hour++) {
                    $start = (new \DateTimeImmutable('today'))->modify(sprintf('%+d days',$offset))->setTime($hour,0);
                    $slots[$offset < 0 ? 'past' : 'future'][] = TimeSlotFactory::createOne([
                        'pickupPoint'=>$point,'startAt'=>$start,'endAt'=>$start->modify('+30 minutes'),'capacity'=>10,
                    ]);
                }
            }
        }
        //Création des commandes et des sous-commandes
        $booked = [];
        $statuses = StatusOrder::cases();
        for ($i=0; $i<20; $i++) {
            $status = $statuses[$i % count($statuses)];
            $period = $status === StatusOrder::FINISHED ? 'past' : 'future';
            $available = array_values(array_filter($slots[$period], fn($slot) => ($booked[$slot->getId()] ?? 0) < $slot->getCapacity()));
            $slot = $available[array_rand($available)];
            $lines = [];
            $total = 0;
            $selection = $products;
            shuffle($selection);
            foreach (array_slice($selection,0,mt_rand(1,5)) as $product) {
                $quantity = mt_rand(1,5);
                $cents = (int) round($product->getPrice()*100)*$quantity;
                $total += $cents;
                $lines[] = [$product,$quantity,$cents];
            }
            $order = OrderFactory::createOne([
                'id_User'=>$clients[$i], 'time_slot'=>$slot,
                'pickup_location'=>$slot->getPickupPoint()->getLocation(),
                'status'=>$status,'total_price'=>$total/100,
            ]);
            if ($status !== StatusOrder::CANCELED) {
                $booked[$slot->getId()] = ($booked[$slot->getId()] ?? 0)+1;
            }
            foreach ($lines as [$product,$quantity,$cents]) {
                SubOrderFactory::createOne([
                    'id_Order'=>$order,'id_Products'=>$product,'quantity'=>(float)$quantity,
                    'price'=>$cents/100,'status'=>$status,
                    'producter_time_slot'=>\DateTime::createFromImmutable($slot->getStartAt()->modify('-1 day')),
                ]);
            }
        }
    }
}