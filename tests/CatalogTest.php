<?php

declare(strict_types=1);

namespace App\Tests;

use App\Kernel;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Request;

final class CatalogTest extends TestCase
{
    private Kernel $kernel;

    protected function setUp(): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();
        $console = new Application($this->kernel);
        $migrate = new CommandTester($console->find('doctrine:migrations:migrate'));
        $migrate->execute([], ['interactive' => false]);
        $migrate->assertCommandIsSuccessful();

        $seed = new CommandTester($console->find('app:catalog:seed'));
        $seed->execute([]);
        $seed->assertCommandIsSuccessful();
    }

    protected function tearDown(): void
    {
        $this->kernel->shutdown();
    }

    public function testSearchShowsBothSitesForTheRequestedTitle(): void
    {
        $response = $this->kernel->handle(Request::create('/?q=Tour+du+monde'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('CENTRE-1', $response->getContent());
        self::assertStringContainsString('PORT-1', $response->getContent());
        self::assertStringNotContainsString('Les Misérables', $response->getContent());
    }

    public function testPercentSignDoesNotMatchEveryTitle(): void
    {
        $response = $this->kernel->handle(Request::create('/?q=%25'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Aucun exemplaire trouvé.', $response->getContent());
    }

    public function testLoadingDemoDataTwiceDoesNotDuplicateCopies(): void
    {
        $console = new Application($this->kernel);
        $seed = new CommandTester($console->find('app:catalog:seed'));
        $seed->execute([]);
        $seed->assertCommandIsSuccessful();

        $response = $this->kernel->handle(Request::create('/?q=Tour+du+monde'));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame(1, substr_count($response->getContent(), 'CENTRE-1'));
        self::assertSame(1, substr_count($response->getContent(), 'PORT-1'));
    }
}
