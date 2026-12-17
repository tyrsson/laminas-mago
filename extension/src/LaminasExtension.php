<?php

declare(strict_types=1);

namespace Laminas\MagoExtension;

use Laminas\MagoExtension\Linter\Rules\NoLeadingBackslashInImportRule;
use Mago\Sdk\Extension;

final class LaminasExtension
{
    private function __construct() {}

    public static function create(): Extension
    {
        return new Extension(
            identifier: 'laminas/mago-extension',
            name: 'Laminas Mago extension',
            version: '0.1.0',
            linterRules: [
                new NoLeadingBackslashInImportRule(),
            ],
        );
    }
}
