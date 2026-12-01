<?php

namespace App\Factory;

use App\Entity\SubOrder;
use App\Enum\StatusOrder;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<SubOrder>
 */
final class SubOrderFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return SubOrder::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'id_Order' => OrderFactory::random(),
            'id_Products' => ProductsFactory::random(),
            'price' => self::faker()->randomFloat(2,5,150),
            'producter_time_slot' => self::faker()->dateTimeBetween('now', '+7 days'),
            'quantity' => self::faker()->randomFloat(2,0,100),
            'status' => self::faker()->RandomElement(StatusOrder::cases()),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(SubOrder $subOrder): void {})
        ;
    }
}
