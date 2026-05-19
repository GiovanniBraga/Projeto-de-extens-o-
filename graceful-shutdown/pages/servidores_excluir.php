<?php
/**
 * pages/servidores_excluir.php
 * ---------------------------------------------------------------------
 * Exclusao (DELETE do CRUD). Aceita apenas POST com CSRF token valido.
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

// Exclusao SEMPRE deve ser POST (nunca GET, pra evitar exclusao
// acidental por cliques em links ou crawlers)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);  // Method Not Allowed
    flash_set('erro', 'Metodo nao permitido.');
    redirect(base_url() . 'pages/servidores_listar.php');
}

// Valida o token CSRF enviado pelo modal de confirmacao
csrf_check();

// Captura e valida o ID
$id = (int)input('id');
if ($id <= 0) {
    flash_set('erro', 'ID invalido.');
    redirect(base_url() . 'pages/servidores_listar.php');
}

try {
    $pdo = get_pdo();

    // Antes de excluir, capturamos o nome para gravar no log de auditoria
    $stmt = $pdo->prepare('SELECT nome_servidor FROM servidores WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $nome = $stmt->fetchColumn();

    // ID nao existe mais? entao alguem ja excluiu - apenas avisa
    if (!$nome) {
        flash_set('erro', 'Servidor nao encontrado.');
        redirect(base_url() . 'pages/servidores_listar.php');
    }

    // Executa o DELETE (prepared statement obrigatorio)
    // OBS: a FK em log_eventos tem ON DELETE SET NULL, entao os eventos
    // antigos NAO sao apagados - apenas perdem o vinculo com o servidor.
    $del = $pdo->prepare('DELETE FROM servidores WHERE id = :id');
    $del->execute([':id' => $id]);

    // Registra no log (passando NULL no servidor_id pois ele nao existe mais)
    log_evento(null, 'EXCLUSAO', 'Servidor "' . $nome . '" (ID ' . $id . ') excluido.');
    flash_set('sucesso', 'Servidor "' . $nome . '" excluido com sucesso.');
} catch (PDOException $e) {
    error_log('[Excluir] ' . $e->getMessage());
    flash_set('erro', 'Falha ao excluir registro.');
}

// Sempre volta para a lista (padrao PRG)
redirect(base_url() . 'pages/servidores_listar.php');
