<?php

/**
 * Shared MODX bootstrap for Tickets CI smoke scripts.
 *
 * Usage:
 *   require_once __DIR__ . '/ci-bootstrap.php';
 *   $modx = ciBootstrap($base, $context);
 *   $modx->user = $admin;
 */
function ciBootstrap($base, $context = 'web')
{
    $base = rtrim((string)$base, '/') . '/';
    require $base . 'config.core.php';
    require_once MODX_CORE_PATH . 'vendor/autoload.php';

    $modx = new \MODX\Revolution\modX();
    $modx->initialize($context);
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $admin = $modx->getObject('MODX\Revolution\modUser', 1);
    if (!$admin) {
        fwrite(STDERR, "admin user #1 not found\n");
        exit(2);
    }
    $modx->user = $admin;
    $_SESSION['modx.user.contextTokens'] = array($context => 1, 'mgr' => 1);
    $_SESSION['webValidated'] = 1;
    $_SESSION['mgrValidated'] = 1;

    $modx->addPackage('tickets\\Model', MODX_CORE_PATH . 'components/tickets/model/', null);

    return $modx;
}
