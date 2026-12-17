<?php

declare(strict_types=1);

use Laminas\MagoExtension\LaminasExtension;
use Mago\Sdk\Worker;

require dirname(__DIR__) . '/vendor/autoload.php';

(new Worker(
    LaminasExtension::create(),
))->run();
