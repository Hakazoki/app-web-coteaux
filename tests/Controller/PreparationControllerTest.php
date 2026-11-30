<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PreparationControllerTest extends WebTestCase
{
    public function testExportRefuseSansConnexion(): void
    {
        $client = static::createClient();
        $client->request('GET', '/dashboard/preparation.csv');

        self::assertResponseRedirects('/login');
    }
}
