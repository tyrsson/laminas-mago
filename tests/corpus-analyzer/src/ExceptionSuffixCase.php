<?php

declare(strict_types=1);

namespace Laminas\Corpus;

use Error;
use RuntimeException;
use Throwable;

// @mago-expect analysis:laminas/exception-suffix
class MyError extends RuntimeException
{
}

class MyException extends RuntimeException
{
}

// @mago-expect analysis:laminas/exception-suffix
abstract class BaseError extends Error
{
}

class CleanException extends RuntimeException
{
}

interface ThrowableChild extends Throwable
{
}
