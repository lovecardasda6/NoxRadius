<?php

declare(strict_types=1);

/**
 * TR-069 (CWMP) Auto Configuration Server endpoint.
 *
 * Point the ONU/CPE "ACS URL" at this file (e.g. https://host/cwmp.php) and use
 * the ACS_USERNAME / ACS_PASSWORD credentials configured in .env.
 *
 * This endpoint is machine-to-machine: it authenticates with HTTP Digest and
 * does not use the browser session or CSRF token.
 */

define('NX_SKIP_SESSION', true);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/helpers/tr069.php';

acs_handle_http_request();
