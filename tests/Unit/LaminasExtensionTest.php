<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Tests;

use Laminas\MagoExtension\LaminasExtension;
use PHPUnit\Framework\TestCase;

final class LaminasExtensionTest extends TestCase
{
    public function testFactoryOwnsStableRegistration(): void
    {
        $extension = LaminasExtension::create();

        self::assertSame('laminas/mago-extension', $extension->identifier);
        self::assertSame('Laminas Mago extension', $extension->name);
        self::assertSame('0.1.0', $extension->version);
        self::assertCount(14, $extension->linterRules);
        self::assertCount(0, $extension->analyzerPlugins);
        self::assertNull($extension->workerReducer);
    }
}
