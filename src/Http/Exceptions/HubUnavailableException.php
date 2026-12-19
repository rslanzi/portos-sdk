<?php

declare(strict_types=1);

namespace Rslanzi\PortosSdk\Http\Exceptions;

/** Timeout, no connection, rate limit or server error: trying again later is safe. */
final class HubUnavailableException extends SupportException {}
