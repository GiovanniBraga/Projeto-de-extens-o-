<?php
/**
 * includes/auth.php
 * ---------------------------------------------------------------------
 * Controle de sessao e autenticacao.
 *  - require_login(): bloqueia o acesso a paginas privadas
 *  - current_user(): retorna os dados do usuario logado
 *  - is_logged(): verifica se ha sessao ativa
 * ---------------------------------------------------------------------
 */

// Carrega helpers (que ja inicia a sessao com session_start)
require_once __DIR__ . '/helpers.php';

/**
 * Verifica se HA um usuario autenticado na sessao.
 * Retorna true se $_SESSION['usuario_id'] estiver preenchido.
 */
function is_logged(): bool
{
    return !empty($_SESSION['usuario_id']);
}

/**
 * Retorna os dados do usuario logado como array associativo,
 * ou null se ninguem estiver logado. Usado pelo header.php para
 * mostrar o nome na navbar.
 */
function current_user(): ?array
{
    if (!is_logged()) {
        return null;
    }
    return [
        'id'      => (int)$_SESSION['usuario_id'],
        'nome'    => $_SESSION['usuario_nome']   ?? '',
        'usuario' => $_SESSION['usuario_login']  ?? '',
        'perfil'  => $_SESSION['usuario_perfil'] ?? 'operador',
    ];
}

/**
 * PORTEIRO das paginas privadas: deve ser chamado no topo de toda
 * pagina que exige autenticacao. Se nao houver sessao, redireciona
 * para a tela de login.
 */
function require_login(): void
{
    if (!is_logged()) {
        flash_set('aviso', 'Faca login para acessar o sistema.');
        redirect(base_url() . 'login.php');
    }
}

/**
 * Faz logout COMPLETO:
 *  1. Esvazia o array $_SESSION (apaga todos os dados)
 *  2. Apaga o cookie PHPSESSID do navegador (expira no passado)
 *  3. Destroi o arquivo de sessao no servidor
 */
function do_logout(): void
{
    $_SESSION = [];

    // Se o PHP usa cookie para a sessao, instrui o navegador a apagar
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,  // expira no passado = apaga
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }

    session_destroy();
}
