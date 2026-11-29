<?php

declare(strict_types=1);

namespace App\Upstream;

use UnexpectedValueException;

/** A field of an upstream answer is missing or has the wrong type. */
final class InvalidPayload extends UnexpectedValueException
{
}
