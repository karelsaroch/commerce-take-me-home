<?php

declare(strict_types=1);

namespace App\Upstream;

use RuntimeException;

/**
 * capi or ims failed, timed out, or answered something we cannot use. Answers 502 UPSTREAM_UNAVAILABLE.
 *
 * The message says what failed and is logged; it never reaches the client and never contains credentials.
 */
final class UpstreamException extends RuntimeException
{
}
