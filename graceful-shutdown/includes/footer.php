<?php
/**
 * includes/footer.php
 * ---------------------------------------------------------------------
 * Rodape e carregamento de scripts globais.
 * ---------------------------------------------------------------------
 */
$BASE = base_url();
?>
        </div><!-- /.app-content -->

        <footer class="app-footer">
            <span>
                &copy; <?= date('Y') ?> &middot; Sistema Automatizado de Desligamento Seguro
            </span>
            <span class="text-muted-2">
                <i class="fa-solid fa-microchip"></i> v1.0 &middot; PHP <?= h(PHP_VERSION) ?>
            </span>
        </footer>
    </main><!-- /.app-main -->
</div><!-- /.app-shell -->

<!-- Bootstrap JS (modais, toasts, dropdown, etc.) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js (usado pelo dashboard; carregado em todas as paginas pra simplificar) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<!-- Utilidades globais do sistema (relogio, toast, sidebar mobile) -->
<script src="<?= h($BASE) ?>assets/js/app.js"></script>

<?php
// Cada pagina pode declarar $scripts_extra = ['shutdown.js', 'dashboard.js', ...]
// para carregar JavaScript especifico. Aqui geramos as tags <script>.
if (!empty($scripts_extra) && is_array($scripts_extra)) {
    foreach ($scripts_extra as $arquivo) {
        echo '<script src="' . h($BASE . 'assets/js/' . $arquivo) . '"></script>' . "\n";
    }
}
?>
</body>
</html>
