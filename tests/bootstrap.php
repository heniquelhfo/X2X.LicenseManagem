<?php
/**
 * Bootstrap para PHPUnit — carrega autoload e dependências do projeto.
 */

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    echo "Execute: composer install\n";
    exit(1);
}
require_once $autoload;

// Carregar classes do includes (não namespaced)
require_once dirname(__DIR__) . '/includes/LicenseRepository.php';
require_once dirname(__DIR__) . '/includes/LicenseService.php';
