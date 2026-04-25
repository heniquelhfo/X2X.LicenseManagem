<?php
// A linha abaixo deve estar comentada ou removida para evitar o erro.
// require_once __DIR__ . '/includes/admin_footer.php';

// O script do gráfico de pizza do dashboard foi movido para o próprio dashboard.php
// para ser condicional à existência dos dados.
// Se você tiver outros scripts JS globais para o rodapé, adicione-os aqui.
?>


<!-- Scripts Globais do Admin -->
<script src="<?php echo htmlspecialchars($project_base_url); ?>/assets/js/admin_global.js?v=<?php echo filemtime(dirname(__DIR__) . '/assets/js/admin_global.js'); ?>"></script>



<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$modalPages = ['produtos.php', 'licencas.php', 'clientes.php', 'empresas.php', 'solicitacoes_renovacao.php', 'usuarios.php']; // Adicione outras páginas que usam modais genéricos aqui
// Incluir script de modais se estiver em uma página que os utiliza
if (in_array($currentPage, $modalPages)) {
    echo '<script src="' . htmlspecialchars($project_base_url) . '/assets/js/admin_modals.js?v=' . filemtime(dirname(__DIR__) . '/assets/js/admin_modals.js') . '"></script>';
}

// Incluir script dos gráficos do dashboard e passar dados
if ($currentPage == 'dashboard.php') {
    echo '<script src="' . htmlspecialchars($project_base_url) . '/assets/js/admin_dashboard_charts.js?v=' . filemtime(dirname(__DIR__) . '/assets/js/admin_dashboard_charts.js') . '"></script>';
    // Passar dados para os gráficos
    // Esses dados devem ser definidos no dashboard.php antes de incluir o footer
    if (isset($licencas_status_labels) && isset($licencas_status_data) && isset($licencas_status_colors) &&
        isset($licencas_ultimos_dias_labels) && isset($licencas_ultimos_dias_data)) {
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const licencasStatusChartData = {
        labels: <?php echo json_encode($licencas_status_labels); ?>,
        data: <?php echo json_encode($licencas_status_data); ?>,
        colors: <?php echo json_encode(array_slice($licencas_status_colors, 0, count($licencas_status_labels))); ?>
    };
    const licencasRecentesChartData = {
        labels: <?php echo json_encode($licencas_ultimos_dias_labels); ?>,
        data: <?php echo json_encode($licencas_ultimos_dias_data); ?>
    };
    initializeDashboardCharts(licencasStatusChartData, licencasRecentesChartData);
});
</script>
<?php
    }
}
?>    
        </div> <!-- Fecha a div#content (wrapper da área de conteúdo) aberta no admin_header.php -->
    </div> <!-- Fecha a div.flex.h-screen (principal) aberta no admin_header.php -->
</body>
</html>
