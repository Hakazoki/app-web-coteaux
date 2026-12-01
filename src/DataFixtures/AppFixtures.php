<?php

namespace App\DataFixtures;

use App\Factory\ProducterFactory;
use App\Factory\UsersFactory;
use App\Factory\ProductsFactory;
use App\Factory\OrderFactory;
use App\Factory\SubOrderFactory;
use App\Factory\PickupPointFactory;
use App\Factory\TimeSlotFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UsersFactory::createMany(20);
        ProducterFactory::createMany(20);
        PickupPointFactory::createMany(5);
        TimeSlotFactory::createMany(5);
        ProductsFactory::createMany(20);
        OrderFactory::createMany(20);
        SubOrderFactory::createMany(20);
    }
}