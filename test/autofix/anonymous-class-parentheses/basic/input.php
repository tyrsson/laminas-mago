<?php

declare(strict_types=1);

namespace Fixture;

$a = new class() {};
$b = new class () {};
$c = new class(){};
$d = new class() extends BaseClass {};
$e = new class ( ) implements SomeInterface {};
$f = new class(1) {};
