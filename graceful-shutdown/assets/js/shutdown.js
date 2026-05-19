/* =====================================================================
   shutdown.js
   Motor da simulacao de queda de energia / graceful shutdown.
   - Cada card de servidor em monitoramento.php carrega este script.
   - Ao clicar em "Simular Queda", inicia uma sequencia:
        ONLINE -> EM BACKUP -> DESLIGANDO -> OFFLINE
   - "Religar" volta o servidor para ONLINE.
   - Cada transicao chama o endpoint api_status.php (POST).
   ===================================================================== */
// IIFE: tudo dentro fica isolado do escopo global
(function () {
    'use strict';

    // URL relativa do endpoint (estamos dentro de /pages/, irmao do api)
    var API_URL    = 'api_status.php';
    // Le o token CSRF do <meta> embutido em monitoramento.php
    var CSRF_TOKEN = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    // Tabela: status do servidor -> classes CSS de card, LED e badge
    var STATUS_INFO = {
        'ONLINE':     { cardClass: 'is-online',   ledClass: 'led-online',   badgeClass: 'badge-online',   badgeIcon: 'fa-check-circle' },
        'EM BACKUP':  { cardClass: 'is-backup',   ledClass: 'led-backup',   badgeClass: 'badge-backup',   badgeIcon: 'fa-database' },
        'DESLIGANDO': { cardClass: 'is-shutting', ledClass: 'led-shutting', badgeClass: 'badge-shutting', badgeIcon: 'fa-power-off' },
        'OFFLINE':    { cardClass: 'is-offline',  ledClass: 'led-offline',  badgeClass: 'badge-offline',  badgeIcon: 'fa-circle-xmark' }
    };

    var ENERGIA_INFO = {
        'NORMAL':        { badgeClass: 'badge-energia-normal', badgeIcon: 'fa-plug-circle-check', label: 'NORMAL' },
        'QUEDA':         { badgeClass: 'badge-energia-queda',  badgeIcon: 'fa-plug-circle-xmark', label: 'QUEDA' },
        'RESTABELECIDO': { badgeClass: 'badge-energia-ok',     badgeIcon: 'fa-plug-circle-bolt',  label: 'RESTABELECIDO' }
    };

    // =================================================================
    // HELPERS DE UI - atualizam o card sem precisar recarregar a pagina
    // =================================================================

    // Atualiza visualmente um card com base no novo status retornado pela API
    function updateCardUI(card, statusServidor, statusEnergia) {
        var info = STATUS_INFO[statusServidor] || STATUS_INFO.OFFLINE;

        // 1) Troca a borda colorida do card
        card.classList.remove('is-online', 'is-backup', 'is-shutting', 'is-offline');
        card.classList.add(info.cardClass);

        // 2) Troca a animacao do LED (verde piscando, amarelo, etc.)
        var led = card.querySelector('[data-role="led"]');
        if (led) {
            led.className = 'led ' + info.ledClass;
        }

        // 3) Substitui o badge "ONLINE / EM BACKUP / DESLIGANDO / OFFLINE"
        var badgeWrap = card.querySelector('[data-role="status-badge"]');
        if (badgeWrap) {
            badgeWrap.innerHTML =
                '<span class="badge-status ' + info.badgeClass + '">' +
                    '<i class="fa-solid ' + info.badgeIcon + '"></i> ' + statusServidor +
                '</span>';
        }

        // 4) Atualiza o badge de energia (NORMAL / QUEDA / RESTABELECIDO)
        if (statusEnergia) {
            var energiaInfo = ENERGIA_INFO[statusEnergia];
            var energiaWrap = card.querySelector('[data-role="energia-badge"]');
            if (energiaWrap && energiaInfo) {
                energiaWrap.innerHTML =
                    '<span class="badge-energia ' + energiaInfo.badgeClass + '">' +
                        '<i class="fa-solid ' + energiaInfo.badgeIcon + '"></i> ' + energiaInfo.label +
                    '</span>';
            }
        }
    }

    // Mostra a barra de progresso do backup, animando de 0% a 100%
    // ao longo de "durationSec" segundos (CSS transition).
    function showProgress(card, durationSec) {
        var prog = card.querySelector('[data-role="progress"]');
        if (!prog) { return; }
        var bar = prog.querySelector('.progress-bar');
        prog.style.display = 'block';
        bar.style.transition = 'none';     // zera animacao anterior
        bar.style.width = '0%';
        // Forca o navegador a aplicar o "width:0%" imediatamente,
        // antes de instalar a nova transicao (truque do reflow).
        void bar.offsetWidth;
        bar.style.transition = 'width ' + durationSec + 's linear';
        bar.style.width = '100%';          // dispara a animacao
    }

    // Esconde a barra de progresso e zera o preenchimento
    function hideProgress(card) {
        var prog = card.querySelector('[data-role="progress"]');
        if (!prog) { return; }
        prog.style.display = 'none';
        var bar = prog.querySelector('.progress-bar');
        bar.style.width = '0%';
    }

    // Desabilita/reabilita os botoes durante a simulacao
    // (evita cliques duplos que bagunçariam a sequencia)
    function setBusy(card, busy) {
        card.querySelectorAll('button[data-action]').forEach(function (b) {
            b.disabled = !!busy;
            b.classList.toggle('disabled', !!busy);
        });
    }

    // =================================================================
    // CHAMADA AO BACKEND (api_status.php)
    // Envia POST com csrf, id e acao. Retorna uma Promise com o JSON.
    // =================================================================
    function transition(servidorId, acao) {
        var fd = new FormData();
        fd.append('csrf_token', CSRF_TOKEN);
        fd.append('id', servidorId);
        fd.append('acao', acao);

        return fetch(API_URL, {
            method: 'POST',
            credentials: 'same-origin',     // envia cookie de sessao
            body: fd
        }).then(function (r) {
            // Se o backend devolveu erro (401/403/500), levanta excecao
            // para cair no .catch()
            if (!r.ok) {
                return r.json().then(function (j) {
                    throw new Error(j.erro || 'Erro HTTP');
                });
            }
            return r.json();
        });
    }

    // =================================================================
    // SEQUENCIA AUTOMATICA DE QUEDA DE ENERGIA
    // ONLINE -> EM BACKUP -> DESLIGANDO -> OFFLINE
    // Tres chamadas encadeadas com setTimeout entre elas.
    // =================================================================
    function simularQueda(card) {
        // Evita disparar 2x ao mesmo tempo no mesmo card
        if (card.dataset.running === '1') { return; }
        card.dataset.running = '1';
        setBusy(card, true);

        var id         = card.dataset.id;
        // Tempo de backup vindo do banco (data-attribute)
        var backupSecs = parseInt(card.dataset.backupSecs || '5', 10);
        // Limita o tempo visual entre 3 e 8 segundos para a apresentacao
        // nao ficar nem rapida demais (P5 com 3s) nem lenta demais
        var visualSecs = Math.max(3, Math.min(8, backupSecs));

        if (window.AppUI && AppUI.toast) {
            AppUI.toast('Queda de energia detectada. Iniciando backup...', 'aviso');
        }

        // ETAPA 1: muda para EM BACKUP no banco e na UI
        transition(id, 'queda').then(function (r) {
            updateCardUI(card, r.status_servidor, r.status_energia);
            showProgress(card, visualSecs);  // barra animando

            // ETAPA 2: apos o tempo de backup, muda para DESLIGANDO
            setTimeout(function () {
                transition(id, 'desligando').then(function (r2) {
                    updateCardUI(card, r2.status_servidor, r2.status_energia);
                    hideProgress(card);

                    // ETAPA 3: apos 2s no estado "desligando", vai para OFFLINE
                    setTimeout(function () {
                        transition(id, 'offline').then(function (r3) {
                            updateCardUI(card, r3.status_servidor, r3.status_energia);
                            // Libera o card para nova interacao
                            setBusy(card, false);
                            card.dataset.running = '0';
                            if (window.AppUI && AppUI.toast) {
                                AppUI.toast('Servidor desligado com seguranca.', 'sucesso');
                            }
                        }).catch(handleErr.bind(null, card));
                    }, 2000);  // 2s para o usuario ver "DESLIGANDO" antes do OFFLINE
                }).catch(handleErr.bind(null, card));
            }, visualSecs * 1000);   // converte segundos em ms
        }).catch(handleErr.bind(null, card));
    }

    // RELIGAR: volta o servidor para ONLINE/NORMAL em uma unica chamada
    function religar(card) {
        if (card.dataset.running === '1') { return; }  // nao mexe durante simulacao
        setBusy(card, true);
        hideProgress(card);

        transition(card.dataset.id, 'religar').then(function (r) {
            updateCardUI(card, r.status_servidor, r.status_energia);
            setBusy(card, false);
            if (window.AppUI && AppUI.toast) {
                AppUI.toast('Servidor religado.', 'sucesso');
            }
        }).catch(handleErr.bind(null, card));
    }

    // Tratador de erros: libera o card e mostra um toast vermelho
    function handleErr(card, err) {
        console.error('[shutdown]', err);
        setBusy(card, false);
        card.dataset.running = '0';
        if (window.AppUI && AppUI.toast) {
            AppUI.toast('Falha na operacao: ' + (err.message || err), 'erro');
        }
    }

    // =================================================================
    // BIND dos botoes via DELEGATION (1 listener para todos os cards).
    // Mais leve que adicionar um listener em cada card.
    // =================================================================
    document.addEventListener('click', function (e) {
        // Encontra o botao "data-action" mais proximo do click
        var btn = e.target.closest('button[data-action]');
        if (!btn) { return; }
        // E o card que contem esse botao
        var card = btn.closest('.monitor-card');
        if (!card) { return; }

        // Dispara a acao correspondente
        var acao = btn.getAttribute('data-action');
        if (acao === 'queda')   { simularQueda(card); }
        if (acao === 'religar') { religar(card); }
    });
})();
