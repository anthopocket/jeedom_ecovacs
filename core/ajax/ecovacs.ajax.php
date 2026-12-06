<?php
/* This file is part of Jeedom. */

try {
    require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
    include_file('core', 'authentification', 'php');
    if (!isConnect('admin')) {
        throw new Exception('{{401 - Accès non autorisé}}');
    }
    ajax::init();

    switch (init('action')) {
        case 'createDefaultCommands':
            $eqLogic = ecovacs::byId(init('eqLogic_id'));
            if (!is_object($eqLogic)) {
                throw new Exception('Équipement introuvable');
            }
            ecovacs::createDefaultCommands($eqLogic);
            ajax::success();
            break;

        case 'createCommands':
            $eqLogic = ecovacs::byId(init('id'));
            if (!is_object($eqLogic)) {
                throw new Exception('Équipement introuvable');
            }
            $eqLogic->createCommands();
            ajax::success();
            break;

        case 'sendVerifyCode':
            ajax::success(ecovacs::deviceVerification('send'));
            break;

        case 'verifyDevice':
            ecovacs::deviceVerification('verify', init('code'));
            ajax::success();
            break;
    }
    throw new Exception('Action inconnue : ' . init('action'));
} catch (Throwable $e) {
    if (class_exists('log')) {
        log::add('ecovacs', 'error', 'Ajax ' . init('action') . ' : ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }
    ajax::error(displayExceptionMessage($e), $e->getCode());
}
