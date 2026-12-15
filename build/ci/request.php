<?php
/**
 * Replay one site request through the PHP command line, so that a crash of
 * PHP itself shows its exit code (and, under gdb, a backtrace).
 *
 * Usage: php build/ci/request.php <site-dir> <request-uri> [host:port]
 * The page is written to stdout.
 */

[, $site, $uri] = $argv + [null, null, null];
$host = $argv[3] ?? '127.0.0.1:8080';

if (!$site || !$uri || !is_file($site . '/index.php')) {
    fwrite(STDERR, "Usage: php request.php <site-dir> <request-uri> [host:port]\n");
    exit(2);
}

$site  = realpath($site);
$query = (string) parse_url($uri, PHP_URL_QUERY);

$_SERVER = array_merge($_SERVER, [
    'HTTP_HOST'       => $host,
    'SERVER_NAME'     => explode(':', $host)[0],
    'SERVER_PORT'     => explode(':', $host)[1] ?? '80',
    'REQUEST_METHOD'  => 'GET',
    'REQUEST_URI'     => $uri,
    'QUERY_STRING'    => $query,
    'SCRIPT_NAME'     => '/index.php',
    'PHP_SELF'        => '/index.php',
    'SCRIPT_FILENAME' => $site . '/index.php',
    'DOCUMENT_ROOT'   => $site,
    'HTTP_USER_AGENT' => 'TZ Portfolio CI',
    'REMOTE_ADDR'     => '127.0.0.1',
]);
parse_str($query, $_GET);
$_REQUEST = $_GET;

chdir($site);
require $site . '/index.php';
