<?php
/**
 * index.php
 * Ponto de entrada do sistema. Redireciona conforme o estado da sessao.
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged()) {
    redirect(base_url() . 'dashboard.php');
} else {
    redirect(base_url() . 'login.php');
}
