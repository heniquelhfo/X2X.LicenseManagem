<?php
/**
 * URL base do projeto (ex.: http://localhost/LicenseManager).
 * Pressupõe scripts em {base}/api/*.php, {base}/ativacao/*.php, {base}/portal/*.php.
 */
declare(strict_types=1);

if (!function_exists('lm_get_project_base_url')) {
    function lm_get_project_base_url(): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
        $protocol = $https ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $p = dirname(dirname($script));
        if ($p === '/' || $p === '\\' || $p === '.') {
            $basePath = '';
        } else {
            $basePath = rtrim(str_replace('\\', '/', (string) $p), '/');
        }
        return $protocol . $host . $basePath;
    }
}
