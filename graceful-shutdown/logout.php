<?php
/**
 * logout.php
 * Encerra a sessao e devolve o usuario para a tela de login.
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged()) {
    $u = current_user();
    log_evento(null, 'LOGOUT', 'Usuario ' . $u['usuario'] . ' encerrou a sessao.');
}

do_logout();

// Inicia uma nova sessao soh para a mensagem flash
session_start();
flash_set('aviso', 'Sessao encerrada com seguranca.');

redirect(base_url() . 'login.php');
