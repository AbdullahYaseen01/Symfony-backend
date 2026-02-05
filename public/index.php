<?php

// Respond to favicon.ico to avoid 404 (browser requests it before parsing HTML)
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
if (preg_match('#^/favicon\.ico(\?.*)?$#', $requestUri)) {
    header('HTTP/1.1 204 No Content');
    header('Content-Length: 0');
    exit;
}

// Suppress PHP 8.5 deprecation for ReflectionProperty::setAccessible() in Symfony vendor (no effect since PHP 8.1)
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if ($severity === E_DEPRECATED && str_contains($message, 'setAccessible()')) {
        return true; // suppress from output
    }
    return false;
}, E_DEPRECATED);

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
