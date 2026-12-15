<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Functional;

use Obsoradar\Infrastructure\Http\ApplicationFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

#[CoversClass(ApplicationFactory::class)]
final class ApplicationTest extends TestCase
{
    public function testUneRouteInconnueRenvoie404(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');

        $response = ApplicationFactory::create()->handle($request);

        self::assertSame(404, $response->getStatusCode());
    }
}
