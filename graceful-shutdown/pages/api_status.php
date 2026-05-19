<?php
/**
 * pages/api_status.php
 * ---------------------------------------------------------------------
 * Endpoint AJAX que aplica transicoes de estado em um servidor.
 * Recebe POST com:
 *   - csrf_token  (mesmo token da sessao)
 *   - id          (id do servidor)
 *   - acao        (queda | desligando | offline | religar)
 *
 * Retorna JSON: { ok, id, status_servidor, status_energia, mensagem }
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

// ====================================================================
// 1) VERIFICACOES DE SEGURANCA - executadas antes de qualquer logica
// ====================================================================

// Sem sessao = 401 Unauthorized. O JS no front recebera JSON, nao HTML.
if (!is_logged()) {
    json_response(['ok' => false, 'erro' => 'Nao autenticado.'], 401);
}

// So aceita POST (mudancas de estado nunca via GET, padrao REST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'erro' => 'Metodo nao permitido.'], 405);
}

// Verifica CSRF token manualmente (em vez de csrf_check que da "die"
// com HTML, queremos resposta JSON aqui)
$tokenEnviado = $_POST['csrf_token'] ?? '';
if (!is_string($tokenEnviado) || !hash_equals($_SESSION['csrf_token'] ?? '', $tokenEnviado)) {
    json_response(['ok' => false, 'erro' => 'CSRF invalido.'], 403);
}

// ====================================================================
// 2) LEITURA E VALIDACAO DOS PARAMETROS
// ====================================================================
$id   = (int)input('id');              // cast para int impede SQL injection
$acao = strtolower(input('acao'));     // normaliza para minusculas

if ($id <= 0) {
    json_response(['ok' => false, 'erro' => 'ID invalido.'], 400);
}

// ====================================================================
// 3) MAPA DE TRANSICOES DE ESTADO permitidas
// Cada acao define quais sao os novos status_servidor e status_energia
// e tambem o texto que vai para o log de auditoria.
// ====================================================================
$transicoes = [
    // Acao "queda": detectou queda de energia, comeca o backup
    'queda'      => ['status_servidor' => 'EM BACKUP',  'status_energia' => 'QUEDA',  'evento' => 'QUEDA DE ENERGIA', 'desc' => 'Queda detectada. Iniciando backup automatico.'],
    // Acao "desligando": backup terminou, comeca o shutdown
    'desligando' => ['status_servidor' => 'DESLIGANDO', 'status_energia' => 'QUEDA',  'evento' => 'DESLIGANDO',       'desc' => 'Backup concluido. Iniciando shutdown seguro.'],
    // Acao "offline": shutdown concluido
    'offline'    => ['status_servidor' => 'OFFLINE',    'status_energia' => 'QUEDA',  'evento' => 'OFFLINE',          'desc' => 'Servidor desligado com seguranca.'],
    // Acao "religar": energia volta, servidor sobe novamente
    'religar'    => ['status_servidor' => 'ONLINE',     'status_energia' => 'NORMAL', 'evento' => 'RELIGAR',          'desc' => 'Servidor religado e em operacao normal.'],
];

// Bloqueia acoes nao previstas (whitelist)
if (!isset($transicoes[$acao])) {
    json_response(['ok' => false, 'erro' => 'Acao invalida.'], 400);
}

$t = $transicoes[$acao];

// ====================================================================
// 4) EXECUTA A TRANSICAO NO BANCO
// ====================================================================
try {
    $pdo = get_pdo();

    // Confirma que o servidor existe (e captura o nome para o log)
    $stmt = $pdo->prepare('SELECT id, nome_servidor FROM servidores WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $srv = $stmt->fetch();

    if (!$srv) {
        json_response(['ok' => false, 'erro' => 'Servidor nao encontrado.'], 404);
    }

    // Aplica o UPDATE com prepared statement (anti SQL Injection)
    $upd = $pdo->prepare(
        'UPDATE servidores
            SET status_servidor = :ss, status_energia = :se
          WHERE id = :id'
    );
    $upd->execute([
        ':ss' => $t['status_servidor'],
        ':se' => $t['status_energia'],
        ':id' => $id,
    ]);

    // Grava o evento de auditoria
    log_evento($id, $t['evento'], $srv['nome_servidor'] . ': ' . $t['desc']);

    // Devolve a resposta JSON consumida pelo shutdown.js
    json_response([
        'ok'              => true,
        'id'              => $id,
        'nome'            => $srv['nome_servidor'],
        'status_servidor' => $t['status_servidor'],
        'status_energia'  => $t['status_energia'],
        'evento'          => $t['evento'],
        'mensagem'        => $t['desc'],
    ]);
} catch (PDOException $e) {
    // Em producao nao mostrar a mensagem da excecao na resposta
    error_log('[api_status] ' . $e->getMessage());
    json_response(['ok' => false, 'erro' => 'Falha interna.'], 500);
}
