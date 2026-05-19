# Sistema Automatizado de Desligamento Seguro (Graceful Shutdown)

Sistema web para monitorar servidores e simular procedimentos de **desligamento seguro em caso de queda de energia**, garantindo a integridade dos dados.

> Projeto acadêmico — Extensão em Programação.
> Stack: **PHP puro 8+**, **MySQL/MariaDB**, **Bootstrap 5**, **Chart.js**, **Font Awesome**.

---

## Sumário

1. [Pré-requisitos](#1-pré-requisitos)
2. [Instalação no XAMPP](#2-instalação-no-xampp)
3. [Acesso ao sistema](#3-acesso-ao-sistema)
4. [Estrutura do projeto](#4-estrutura-do-projeto)
5. [Finalidade de cada arquivo](#5-finalidade-de-cada-arquivo)
6. [Funcionalidades](#6-funcionalidades)
7. [Segurança implementada](#7-segurança-implementada)
8. [Roteiro de apresentação](#8-roteiro-de-apresentação)

---

## 1. Pré-requisitos

- [XAMPP](https://www.apachefriends.org/) com Apache + MySQL/MariaDB
- PHP 8.0 ou superior (já incluído no XAMPP recente)
- Navegador moderno (Chrome, Edge, Firefox)
- Conexão de internet **na primeira vez** (CDNs do Bootstrap, Chart.js e Font Awesome)

---

## 2. Instalação no XAMPP

### Passo 1 — Copiar os arquivos

Copie a pasta `graceful-shutdown/` inteira para dentro de `htdocs` do XAMPP:

```
C:\xampp\htdocs\graceful-shutdown\
```

### Passo 2 — Iniciar Apache e MySQL

No **XAMPP Control Panel**, clique em **Start** em **Apache** e **MySQL**.

### Passo 3 — Importar o banco de dados

1. Abra `http://localhost/phpmyadmin` no navegador
2. Clique em **Importar**
3. Selecione o arquivo `database/graceful_shutdown_db.sql`
4. Clique em **Executar**

O banco `graceful_shutdown_db` será criado com 3 tabelas (`usuarios`, `servidores`, `log_eventos`) e 8 servidores de exemplo.

### Passo 4 — Criar o usuário administrador

Acesse uma única vez:

```
http://localhost/graceful-shutdown/instalar.php
```

Esse script cria (ou redefine) o usuário admin com a senha `admin123` usando `password_hash()` em tempo real — garante que o hash bcrypt funciona perfeitamente no seu ambiente PHP.

### Passo 5 — Acessar o sistema

```
http://localhost/graceful-shutdown/
```

> Caso receba erro de conexão, verifique `config/conexao.php` e ajuste `DB_HOST`, `DB_USER` e `DB_PASS` se sua instalação do MySQL usar credenciais diferentes (o padrão do XAMPP é `root` sem senha).

---

## 3. Acesso ao sistema

| Campo  | Valor      |
|--------|------------|
| Usuário | `admin`    |
| Senha   | `admin123` |

Após o login, o usuário cai automaticamente no **Dashboard**.

---

## 4. Estrutura do projeto

```
graceful-shutdown/
├── index.php                     # Redirecionamento (login / dashboard)
├── login.php                     # Tela de login
├── logout.php                    # Encerramento de sessão
├── dashboard.php                 # Painel principal
├── instalar.php                  # Cria/atualiza o usuário admin
│
├── config/
│   └── conexao.php               # Conexão PDO + constantes
│
├── includes/
│   ├── auth.php                  # require_login / current_user / logout
│   ├── helpers.php               # sanitize, CSRF, badges, log_evento
│   ├── header.php                # <head>, navbar, abertura
│   ├── sidebar.php               # Menu lateral
│   └── footer.php                # Rodapé + scripts globais
│
├── pages/
│   ├── servidores_listar.php     # Listagem + busca
│   ├── servidores_cadastrar.php  # Cadastro (CREATE)
│   ├── servidores_editar.php     # Edição (UPDATE)
│   ├── servidores_excluir.php    # Exclusão (DELETE) - POST
│   ├── servidores_visualizar.php # Detalhes + histórico
│   ├── monitoramento.php         # Tela de simulação
│   └── api_status.php            # Endpoint AJAX (transições)
│
├── assets/
│   ├── css/
│   │   └── style.css             # Tema escuro tecnológico
│   ├── js/
│   │   ├── app.js                # Utilidades globais (relógio, toasts)
│   │   ├── dashboard.js          # Gráficos Chart.js
│   │   └── shutdown.js           # Motor da simulação
│   └── img/
│       └── logo.svg              # Logotipo do sistema
│
├── database/
│   └── graceful_shutdown_db.sql  # Script de criação do banco
│
└── README.md
```

---

## 5. Finalidade de cada arquivo

| Arquivo | Função |
|---|---|
| `index.php` | Redireciona o visitante para login ou dashboard. |
| `login.php` | Form de autenticação. Valida com `password_verify()` e cria a sessão. |
| `logout.php` | Destroi a sessão e o cookie de sessão. |
| `instalar.php` | Cria/atualiza o admin com `password_hash('admin123')`. Pode ser removido após instalado. |
| `dashboard.php` | Painel principal: cards, gráficos e eventos recentes. |
| `config/conexao.php` | Cria a conexão PDO (singleton) com `ATTR_EMULATE_PREPARES=false`. |
| `includes/auth.php` | Funções de sessão: `require_login()`, `current_user()`, `do_logout()`. |
| `includes/helpers.php` | Helpers: `h()` (escape HTML), CSRF (`csrf_token`, `csrf_field`, `csrf_check`), badges visuais, `log_evento()`, `flash_set/get()`, `redirect()`. |
| `includes/header.php` | Cabeçalho HTML + navbar (carregado em todas as páginas privadas). |
| `includes/sidebar.php` | Menu lateral fixo. |
| `includes/footer.php` | Rodapé + carregamento de scripts. |
| `pages/servidores_listar.php` | Listagem com busca prepared (`LIKE :q`). |
| `pages/servidores_cadastrar.php` | Cadastro com validação completa. |
| `pages/servidores_editar.php` | Edição (`UPDATE`) com validação. |
| `pages/servidores_excluir.php` | Exclusão via POST + CSRF + modal de confirmação. |
| `pages/servidores_visualizar.php` | Tela de detalhes com histórico de eventos. |
| `pages/monitoramento.php` | Grade de cards com botões de simulação. |
| `pages/api_status.php` | Endpoint JSON que aplica transições de estado (autenticado + CSRF). |
| `assets/css/style.css` | Tema escuro com paleta NOC (cyan/lime sobre navy). |
| `assets/js/app.js` | Relógio, toggle de sidebar, toasts. |
| `assets/js/dashboard.js` | Inicializa donut e barras Chart.js. |
| `assets/js/shutdown.js` | Sequência automática de queda → backup → desligando → offline. |
| `database/graceful_shutdown_db.sql` | Script SQL completo com seeds. |

---

## 6. Funcionalidades

- **Autenticação** com senha em hash bcrypt (`password_hash` / `password_verify`)
- **CRUD completo** de servidores: incluir, listar, visualizar, editar, excluir
- **Pesquisa** por nome do servidor ou IP (prepared statement com `LIKE`)
- **Dashboard** com cards de totais, gráfico donut e barras (Chart.js), eventos recentes
- **Simulação de queda de energia** automatizada:
  - `ONLINE → EM BACKUP → DESLIGANDO → OFFLINE`
  - Cada transição grava no banco e no log de eventos
  - Botão **Religar** restaura o servidor para ONLINE/NORMAL
- **Histórico de eventos** por servidor (na tela de detalhes)
- **Mensagens flash** após cada operação (toasts e alertas)
- **Interface responsiva** (sidebar colapsa em mobile)
- **Relógio em tempo real** na navbar

---

## 7. Segurança implementada

- **PDO + prepared statements** em **100%** das queries (sem concatenação)
- `ATTR_EMULATE_PREPARES = false` para prepared statements **reais** no MySQL
- Senha em **hash bcrypt** via `password_hash()` / `password_verify()`
- `session_regenerate_id(true)` após o login (anti session fixation)
- **CSRF token** em todos os formulários POST + validação com `hash_equals()`
- **Escape HTML** (`htmlspecialchars` com `ENT_QUOTES`) em toda saída
- Validação de **IP** com `filter_var(..., FILTER_VALIDATE_IP)`
- Validação de faixa numérica para prioridade (1–5) e tempo de backup (0–3600)
- Mensagens genéricas no login (não revela se o usuário existe)
- Bloqueio de acesso direto ao endpoint AJAX sem sessão (resposta HTTP 401)
- `redirect()` para `login.php` em todas as páginas privadas

---

## 8. Roteiro de apresentação

Sugestão para a banca:

1. **Tela de login** — mostre as credenciais e tente uma senha errada (mensagem genérica) → entre com `admin/admin123`.
2. **Dashboard** — comente os KPIs, os gráficos e o painel de eventos.
3. **Servidores → Lista** — busque por `DB` para mostrar o filtro funcionando; abra um detalhe.
4. **Cadastrar** — crie um servidor novo; mostre a validação tentando um IP inválido.
5. **Editar / Excluir** — altere um campo e exclua o registro recém-criado.
6. **Monitoramento** — clique em **Simular Queda de Energia** em um servidor e narre as transições visuais (LED piscando, barra de progresso do backup, status mudando).
7. **Dashboard de novo** — volte e mostre que os eventos da simulação foram registrados.
8. **Logout** — encerre e tente acessar `dashboard.php` diretamente (redirecionado para login).

Bom projeto!
