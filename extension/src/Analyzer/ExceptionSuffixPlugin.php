<?php

declare(strict_types=1);

namespace Laminas\MagoExtension\Analyzer;

use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;

final class ExceptionSuffixPlugin implements Plugin
{
    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition(
            identifier: 'laminas',
            name: 'Laminas coding standard analyzer',
            description: 'Provides Laminas coding standard analyzer rules.',
        );
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerClassLikeAnalysisHook(new ExceptionSuffixHook());
    }
}
