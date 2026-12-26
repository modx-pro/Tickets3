<?php

/**
 * Shared MODX bootstrap for Tickets3 CI smoke scripts.
 *
 * Usage:
 *   require_once __DIR__ . '/ci-bootstrap.php';
 *   $modx = ciBootstrap($base, $context);
 *   $modx->user = $admin;
 */
function ciAuthenticateAdmin($modx, $admin)
{
    $modx->user = $admin;
    // MODX 3.3 rejects a context session unless addSessionContext stored the token.
    if (method_exists($admin, 'addSessionContext')) {
        $admin->addSessionContext('web');
        $admin->addSessionContext('mgr');
    }
    $userId = (int)$admin->get('id');
    $_SESSION['modx.user.contextTokens'] = array('web' => $userId, 'mgr' => $userId);
    $_SESSION['webValidated'] = 1;
    $_SESSION['mgrValidated'] = 1;
}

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
    ciAuthenticateAdmin($modx, $admin);

    $modx->addPackage('tickets3\\Model', MODX_CORE_PATH . 'components/tickets3/model/', null);

    return $modx;
}
