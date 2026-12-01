<?php

namespace App\Tests\Repository;

use App\Enum\StatusOrder;
use App\Repository\TimeSlotRepository;
use App\Tests\Fabrique;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TimeSlotRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Fabrique $fabrique;
    private TimeSlotRepository $creneaux;

    protected function setUp(): void
    {
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->fabrique = new Fabrique($this->em);
        $this->creneaux = self::getContainer()->get(TimeSlotRepository::class);
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testUnCreneauCompletNEstPlusPropose(): void
    {
        $point = $this->fabrique->point();
        $libre = $this->fabrique->creneau($point, 2);
        $complet = $this->fabrique->creneau($point, 1, '+2 days');
        $this->fabrique->commande($this->fabrique->utilisateur(), $complet);
        $this->fabrique->enregistrer();

        self::assertSame([$libre->getId()], $this->ids($this->creneaux->findAvailable($point)));
    }

    public function testUneCommandeAnnuleeLibereLeCreneau(): void
    {
        $point = $this->fabrique->point();
        $creneau = $this->fabrique->creneau($point, 1);
        $this->fabrique->commande($this->fabrique->utilisateur(), $creneau, StatusOrder::CANCELED);
        $this->fabrique->enregistrer();

        self::assertSame([$creneau->getId()], $this->ids($this->creneaux->findAvailable($point)));
    }

    public function testUnCreneauPasseNEstPasPropose(): void
    {
        $point = $this->fabrique->point();
        $this->fabrique->creneau($point, 5, '-1 day');
        $this->fabrique->enregistrer();

        self::assertSame([], $this->creneaux->findAvailable($point));
    }

    public function testFiltreParPointEtTriParDate(): void
    {
        $grange = $this->fabrique->point('Grange');
        $marche = $this->fabrique->point('Marché');
        $tard = $this->fabrique->creneau($grange, 5, '+3 days');
        $tot = $this->fabrique->creneau($grange, 5, '+1 day');
        $this->fabrique->creneau($marche, 5, '+2 days');
        $this->fabrique->enregistrer();

        self::assertSame([$tot->getId(), $tard->getId()], $this->ids($this->creneaux->findAvailable($grange)));
    }

    private function ids(array $creneaux): array
    {
        return array_map(fn ($c) => $c->getId(), $creneaux);
    }
}
