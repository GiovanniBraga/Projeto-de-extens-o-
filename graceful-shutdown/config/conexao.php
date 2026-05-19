<?php
/**
 * config/conexao.php
 * ---------------------------------------------------------------------
 * Conexao com o banco de dados MySQL via PDO.
 * - Charset UTF-8
 * - PDO em modo EXCEPTION (lanca erros como excecoes)
 * - Fetch padrao em modo associativo
 * - Prepared statements REAIS (nao emulados)
 * ---------------------------------------------------------------------
 */

// ---------------------------------------------------------------------
// Constantes de conexao com o banco de dados.
// Se voce mudar o usuario/senha do MySQL no XAMPP, ajuste aqui.
// ---------------------------------------------------------------------
define('DB_HOST', '127.0.0.1');             // Host onde roda o MySQL (XAMPP: localhost)
define('DB_PORT', '3306');                   // Porta padrao do MySQL
define('DB_NAME', 'graceful_shutdown_db');   // Nome do banco criado pelo SQL
define('DB_USER', 'root');                   // Usuario padrao do XAMPP
define('DB_PASS', '');                       // Senha padrao do XAMPP eh vazia
define('DB_CHARSET', 'utf8mb4');             // Charset que suporta acentos e emojis

/**
 * Retorna uma instancia unica (singleton simples) de PDO.
 */
function get_pdo(): PDO
{
    // "static" mantem a mesma instancia entre chamadas (padrao singleton)
    static $pdo = null;

    if ($pdo === null) {
        // Monta a string DSN do PDO no formato esperado pelo driver mysql
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        // Opcoes de seguranca/comportamento do PDO
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // lanca excecao em erros SQL
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // retorna arrays associativos
            PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statements REAIS (anti SQL Injection)
        ];

        try {
            // Tenta abrir a conexao
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Em caso de falha: grava detalhe tecnico no log e mostra
            // uma pagina amigavel para o usuario (sem expor a query/erro)
            error_log('[GracefulShutdown] Falha PDO: ' . $e->getMessage());
            http_response_code(500);
            die(
                '<div style="font-family:sans-serif;background:#0b1020;color:#e5e7eb;padding:40px;">'
                . '<h2 style="color:#ef4444;">Erro de conexao com o banco</h2>'
                . '<p>Verifique se o MySQL do XAMPP esta rodando e se o banco '
                . '<code>graceful_shutdown_db</code> foi importado.</p>'
                . '<p>Apos importar o SQL, acesse <a style="color:#22d3ee;" href="instalar.php">instalar.php</a> '
                . 'para criar o usuario administrador.</p>'
                . '</div>'
            );
        }
    }

    return $pdo;
}
