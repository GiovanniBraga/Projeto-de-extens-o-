/* =====================================================================
   dashboard.js
   Inicializa os graficos do dashboard com Chart.js.
   ===================================================================== */
// IIFE: isola o codigo do escopo global
(function () {
    'use strict';

    // Verifica se Chart.js foi carregado (vem via CDN do footer.php)
    if (typeof Chart === 'undefined') {
        console.error('[dashboard] Chart.js nao carregado.');
        return;
    }
    // Verifica se o PHP injetou os dados (objeto criado em dashboard.php)
    if (!window.DASHBOARD_DATA) {
        console.warn('[dashboard] DASHBOARD_DATA ausente.');
        return;
    }

    // Tema escuro padrao para todos os graficos desta pagina
    Chart.defaults.color = '#94a3b8';            // cor do texto (labels)
    Chart.defaults.borderColor = '#1f2a48';      // cor das linhas/bordas
    Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";

    var dados = window.DASHBOARD_DATA;

    // -------------------- GRAFICO DONUT (status dos servidores) --------------------
    var ctxStatus = document.getElementById('chartStatus');
    if (ctxStatus) {
        // Cria um grafico do tipo "doughnut" (rosca)
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: dados.statusLabels,          // ['ONLINE','EM BACKUP',...]
                datasets: [{
                    data: dados.statusValues,        // [3, 1, 0, 2]
                    // Uma cor por fatia (mesma ordem dos labels)
                    backgroundColor: [
                        '#22c55e', // ONLINE
                        '#facc15', // EM BACKUP
                        '#fb923c', // DESLIGANDO
                        '#64748b'  // OFFLINE
                    ],
                    borderColor: '#0b1020',
                    borderWidth: 3,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1.6,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 14, usePointStyle: true, pointStyle: 'circle' }
                    },
                    tooltip: {
                        backgroundColor: '#131a2e',
                        borderColor: '#1f2a48',
                        borderWidth: 1,
                        titleColor: '#e5e7eb',
                        bodyColor: '#94a3b8',
                        padding: 12
                    }
                }
            }
        });
    }

    // -------------------- GRAFICO DE BARRAS (por prioridade P1..P5) --------------------
    var ctxPrio = document.getElementById('chartPrio');
    if (ctxPrio) {
        // Grafico de barras verticais - uma barra por prioridade
        new Chart(ctxPrio, {
            type: 'bar',
            data: {
                labels: dados.prioLabels,
                datasets: [{
                    label: 'Servidores',
                    data: dados.prioValues,
                    backgroundColor: [
                        'rgba(239,68,68,.7)',   // P1
                        'rgba(251,146,60,.7)',  // P2
                        'rgba(250,204,21,.7)',  // P3
                        'rgba(34,211,238,.7)',  // P4
                        'rgba(100,116,139,.7)'  // P5
                    ],
                    borderColor: [
                        '#ef4444', '#fb923c', '#facc15', '#22d3ee', '#64748b'
                    ],
                    borderWidth: 1.5,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#131a2e',
                        borderColor: '#1f2a48',
                        borderWidth: 1,
                        titleColor: '#e5e7eb',
                        bodyColor: '#94a3b8',
                        padding: 12,
                        callbacks: {
                            title: function (items) { return 'Prioridade ' + items[0].label; }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(255,255,255,.05)' }
                    }
                }
            }
        });
    }
})();
