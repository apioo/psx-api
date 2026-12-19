<?php

declare(strict_types=1);

namespace My\App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ApplicationTest extends WebTestCase
{
    public function testUnknownRoute(): void
    {
        $client = static::createClient();
        $client->request('GET', '/an-unknown-route');

        self::assertResponseStatusCodeSame(404);
    }
}
