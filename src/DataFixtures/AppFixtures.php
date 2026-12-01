<?php

namespace App\DataFixtures;

use App\Factory\ProducterFactory;
use App\Factory\UsersFactory;
use App\Factory\ProductsFactory;
use App\Factory\OrderFactory;
use App\Factory\SubOrderFactory;
use App\Factory\PickupPointFactory;
use App\Factory\TimeSlotFactory;
use App\Enum\Activity;
use App\Enum\PickupLocation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UsersFactory::createOne([
            'email' => 'producter@example.test',
            'password' => 'producter123',
            'roles' => ['ROLE_PRODUCTER'],
        ]);
        UsersFactory::createOne([
            'email' => 'coord@example.test',
            'password' => 'coord123',
            'roles' => ['ROLE_COORDINATOR'],
        ]);
        UsersFactory::createMany(20);
        foreach (Activity::cases() as $activity) {
            ProducterFactory::createOne([
                'activity' => $activity,
            ]);
        }
        foreach (PickupLocation::cases() as $location) {
            PickupPointFactory::createOne([
                'location' => $location,
            ]);
        }
        TimeSlotFactory::createMany(5);
        ProductsFactory::createMany(20);
        OrderFactory::createMany(20);
        SubOrderFactory::createMany(20);
    }
}