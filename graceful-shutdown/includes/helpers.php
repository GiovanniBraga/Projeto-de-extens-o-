<?php
/**
 * includes/helpers.php
 * ---------------------------------------------------------------------
 * Funcoes utilitarias usadas em todo o sistema:
 *  - Sanitizacao de saida HTML (anti-XSS)
 *  - CSRF token (geracao e validacao)
 *  - Helpers visuais para status (badges, classes CSS, icones)
 *  - Registro de eventos em log_eventos
 *  - Resposta JSON padronizada
 * ---------------------------------------------------------------------
 */

// Inicia a sessao se ela ainda nao estiver ativa (evita warning)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Carrega o arquivo de conexao para que get_pdo() fique disponivel
require_once __DIR__ . '/../config/conexao.php';

/**
 * Escapa uma string para uso seguro dentro de HTML (anti-XSS).
 * Converte caracteres < > " ' & em entidades HTML.
 * Sempre use h($variavel) ao imprimir dados vindos do banco/usuario.
 */
function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Le e SANITIZA um campo de $_POST ou $_GET.
 *  - Faz trim() (remove espacos sobrando nas pontas)
 *  - Remove caracteres de controle invisiveis (anti-injecao no terminal)
 *  - Retorna o $padrao se a chave nao existir
 *
 * NAO faz escape de HTML aqui de proposito: o escape eh feito apenas
 * na saida (com h()) para nao corromper os dados gravados no banco.
 */
function input(string $chave, string $origem = 'POST', string $padrao = ''): string
{
    // Escolhe a fonte conforme parametro (POST por padrao)
    $fonte = $origem === 'GET' ? $_GET : $_POST;

    // Se o campo nao foi enviado, devolve o valor padrao
    if (!isset($fonte[$chave])) {
        return $padrao;
    }

    // Garante que eh string e tira espacos
    $v = is_string($fonte[$chave]) ? trim($fonte[$chave]) : '';

    // Remove bytes de controle (0x00-0x1F, exceto tab/newline) que podem
    // ser usados em ataques de smuggling
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);

    return $v ?? $padrao;
}

/**
 * Gera (uma vez por sessao) e devolve o token CSRF.
 * O token eh aleatorio e fica guardado em $_SESSION, sendo enviado
 * de volta em cada formulario. Isso impede ataques CSRF (terceiros
 * tentando fazer o navegador do usuario logado enviar POSTs maliciosos).
 */
function csrf_token(): string
{
    // Cria o token apenas se ainda nao existir nesta sessao
    if (empty($_SESSION['csrf_token'])) {
        // 32 bytes aleatorios = 64 caracteres hex (256 bits, criptograficamente seguro)
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Imprime o <input hidden> com o token CSRF dentro de um <form>.
 * Use sempre que criar um formulario POST.
 */
function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/**
 * Valida o token CSRF recebido via POST.
 * Compara em tempo CONSTANTE (hash_equals) para evitar timing attacks.
 * Em caso de falha, devolve HTTP 403 e encerra o script.
 */
function csrf_check(): void
{
    $enviado = $_POST['csrf_token'] ?? '';
    // hash_equals compara string-a-string sem vazar tempo de comparacao
    if (!is_string($enviado) || !hash_equals($_SESSION['csrf_token'] ?? '', $enviado)) {
        http_response_code(403);
        die('Token CSRF invalido. Recarregue a pagina e tente novamente.');
    }
}

/**
 * Devolve o HTML de um BADGE colorido para o status do servidor.
 * Cada status tem uma cor e um icone do Font Awesome.
 * Exemplo: badge_status('ONLINE') -> "<span ...><i fa-check-circle/> ONLINE</span>"
 */
function badge_status(string $status): string
{
    // Tabela de cores/icones por estado
    $mapa = [
        'ONLINE'     => ['classe' => 'badge-status badge-online',     'icone' => 'fa-check-circle'],
        'EM BACKUP'  => ['classe' => 'badge-status badge-backup',     'icone' => 'fa-database'],
        'DESLIGANDO' => ['classe' => 'badge-status badge-shutting',   'icone' => 'fa-power-off'],
        'OFFLINE'    => ['classe' => 'badge-status badge-offline',    'icone' => 'fa-circle-xmark'],
    ];
    $info = $mapa[$status] ?? ['classe' => 'badge-status', 'icone' => 'fa-circle'];
    return '<span class="' . $info['classe'] . '"><i class="fa-solid ' . $info['icone'] . '"></i> ' . h($status) . '</span>';
}

/**
 * Devolve o badge HTML do status_energia.
 */
function badge_energia(string $status): string
{
    $mapa = [
        'NORMAL'         => ['classe' => 'badge-energia badge-energia-normal', 'icone' => 'fa-plug-circle-check', 'label' => 'NORMAL'],
        'QUEDA'          => ['classe' => 'badge-energia badge-energia-queda',  'icone' => 'fa-plug-circle-xmark', 'label' => 'QUEDA'],
        'RESTABELECIDO'  => ['classe' => 'badge-energia badge-energia-ok',     'icone' => 'fa-plug-circle-bolt',  'label' => 'RESTABELECIDO'],
    ];
    $info = $mapa[$status] ?? ['classe' => 'badge-energia', 'icone' => 'fa-bolt', 'label' => $status];
    return '<span class="' . $info['classe'] . '"><i class="fa-solid ' . $info['icone'] . '"></i> ' . h($info['label']) . '</span>';
}

/**
 * Registra um evento na tabela log_eventos (auditoria).
 * Recebe o id do servidor (ou null se nao se aplica), o tipo
 * de evento (texto curto) e uma descricao livre.
 * Falhas de gravacao nao interrompem a operacao principal.
 */
function log_evento(?int $servidor_id, string $evento, string $descricao): void
{
    try {
        // Prepared statement: placeholders nomeados :sid, :ev, :desc
        $stmt = get_pdo()->prepare(
            'INSERT INTO log_eventos (servidor_id, evento, descricao) VALUES (:sid, :ev, :desc)'
        );
        $stmt->execute([
            ':sid'  => $servidor_id,
            // mb_substr garante que nao estouramos o limite das colunas
            ':ev'   => mb_substr($evento, 0, 60),
            ':desc' => mb_substr($descricao, 0, 255),
        ]);
    } catch (PDOException $e) {
        // Se nao conseguimos gravar o log, apenas registramos no error_log
        // e seguimos em frente (nao deve travar a UX)
        error_log('[GracefulShutdown] Falha ao gravar log: ' . $e->getMessage());
    }
}

/**
 * Devolve uma resposta JSON com status HTTP customizavel e encerra o script.
 * Usado pelo endpoint api_status.php para falar com o JavaScript.
 */
function json_response(array $dados, int $http = 200): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    // JSON_UNESCAPED_UNICODE preserva acentos no JSON
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Mensagens FLASH: guarda uma mensagem na sessao para mostrar
 * DEPOIS do proximo redirect (ex.: "Servidor salvo com sucesso!").
 * Tipos comuns: 'sucesso', 'erro', 'aviso', 'info'.
 */
function flash_set(string $tipo, string $mensagem): void
{
    // Acumula no array - varias mensagens podem ser exibidas em sequencia
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensagem];
}

/**
 * Le e LIMPA todas as mensagens flash da sessao.
 * Chamado pelo header.php uma unica vez por carga de pagina.
 */
function flash_get(): array
{
    $msgs = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']); // consome (mensagens flash sao one-shot)
    return $msgs;
}

/**
 * Redireciona o navegador para outra URL e encerra o script.
 * Sempre chame redirect() apos um POST bem sucedido (padrao PRG).
 */
function redirect(string $caminho): void
{
    header('Location: ' . $caminho);
    exit; // exit obrigatorio para o script nao continuar processando
}

/**
 * Devolve a URL base do projeto com / no final.
 * Funciona tanto na raiz do servidor (http://localhost/) quanto em
 * subpasta (http://localhost/graceful-shutdown/) - util para o XAMPP.
 */
function base_url(): string
{
    // dirname() do script atual, normalizando barras (Windows usa \)
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));

    // Se o script atual estiver em /pages, sobe um nivel para a raiz
    if (substr($script, -6) === '/pages') {
        $script = substr($script, 0, -6);
    }

    // Garante que termine com exatamente uma barra
    return rtrim($script, '/') . '/';
}
