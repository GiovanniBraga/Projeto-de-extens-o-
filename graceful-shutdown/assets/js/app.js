/* =====================================================================
   app.js - Utilidades globais do sistema
   - Relogio em tempo real na navbar
   - Toggle da sidebar em mobile
   - Helper AppUI.toast() para mensagens flutuantes
   ===================================================================== */
// IIFE (funcao executada imediatamente) - mantem nosso codigo isolado
// do escopo global, evitando colisao de nomes com bibliotecas.
(function () {
    'use strict';   // modo estrito: detecta erros silenciosos do JS

    // =================================================================
    // RELOGIO em tempo real na navbar (HH:MM:SS)
    // =================================================================

    // Helper: garante 2 digitos com zero a esquerda (5 -> "05")
    function pad(n) { return (n < 10 ? '0' : '') + n; }

    // Funcao chamada a cada segundo
    function tick() {
        var el = document.getElementById('appClock');
        if (!el) { return; }   // pagina sem o elemento? sai silenciosamente
        var d = new Date();
        el.innerHTML =
            '<i class="fa-regular fa-clock"></i> ' +
            pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }
    tick();                     // primeira chamada imediata (sem esperar 1s)
    setInterval(tick, 1000);    // depois repete a cada 1000ms

    // =================================================================
    // TOGGLE DA SIDEBAR em telas pequenas (mobile)
    // =================================================================
    var toggleBtn = document.getElementById('toggleSidebar');
    var sidebar   = document.getElementById('appSidebar');
    if (toggleBtn && sidebar) {
        // Click no botao da navbar abre/fecha o menu lateral
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        // Click FORA do menu aberto = fecha (UX comum em mobile)
        document.addEventListener('click', function (e) {
            if (window.innerWidth < 992
                && sidebar.classList.contains('open')
                && !sidebar.contains(e.target)
                && e.target !== toggleBtn
                && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // =================================================================
    // TOAST - mensagens flutuantes (estilo notificacao do Windows)
    // Usadas pelo shutdown.js para avisos rapidos.
    // =================================================================

    // Cria/retorna o container que agrupa os toasts (canto inferior direito)
    function getContainer() {
        var c = document.getElementById('appToastContainer');
        if (!c) {
            c = document.createElement('div');
            c.id = 'appToastContainer';
            c.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            c.style.zIndex = 1100;
            document.body.appendChild(c);
        }
        return c;
    }

    // Dispara um toast. Tipos: 'sucesso', 'erro', 'aviso', 'info'.
    function toast(mensagem, tipo) {
        tipo = tipo || 'info';
        // Mapeia tipo -> classe Bootstrap (cores)
        var cores = {
            sucesso: 'text-bg-success',
            erro:    'text-bg-danger',
            aviso:   'text-bg-warning',
            info:    'text-bg-info'
        };
        var icones = {
            sucesso: 'fa-circle-check',
            erro:    'fa-circle-xmark',
            aviso:   'fa-triangle-exclamation',
            info:    'fa-circle-info'
        };
        var classeCor   = cores[tipo]  || cores.info;
        var classeIcone = icones[tipo] || icones.info;

        var el = document.createElement('div');
        el.className = 'toast align-items-center ' + classeCor + ' border-0 fade-in';
        el.setAttribute('role', 'alert');
        el.innerHTML =
            '<div class="d-flex">' +
                '<div class="toast-body">' +
                    '<i class="fa-solid ' + classeIcone + '"></i> ' + mensagem +
                '</div>' +
                '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
            '</div>';
        getContainer().appendChild(el);

        if (window.bootstrap && bootstrap.Toast) {
            var t = new bootstrap.Toast(el, { delay: 4000 });
            t.show();
            el.addEventListener('hidden.bs.toast', function () { el.remove(); });
        } else {
            setTimeout(function () { el.remove(); }, 4500);
        }
    }

    // Exposicao global: outros scripts podem chamar AppUI.toast('Ola', 'info')
    window.AppUI = { toast: toast };
})();
