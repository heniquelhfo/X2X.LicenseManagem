// Esta função será chamada pelo script inline no dashboard.php
function initializeDashboardCharts(licencasStatusChartData, licencasRecentesChartData) {
    // Gráfico de Licenças por Status
    const ctxLicencasStatus = document.getElementById('licencasStatusChart');
    if (ctxLicencasStatus && licencasStatusChartData) {
        new Chart(ctxLicencasStatus, {
            type: 'pie', // ou 'doughnut'
            data: {
                labels: licencasStatusChartData.labels,
                datasets: [{
                    label: 'Licenças por Status',
                    data: licencasStatusChartData.data,
                    backgroundColor: licencasStatusChartData.colors,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: '#e5e7eb' } // Cor do texto da legenda para tema escuro
                    },
                    title: {
                        display: false,
                        text: 'Distribuição de Licenças por Status'
                    }
                }
            }
        });
    }

    // Gráfico de Licenças Criadas Recentemente
    const ctxLicencasRecentes = document.getElementById('licencasRecentesChart');
    if (ctxLicencasRecentes && licencasRecentesChartData) {
        new Chart(ctxLicencasRecentes, {
            type: 'bar',
            data: {
                labels: licencasRecentesChartData.labels,
                datasets: [{
                    label: 'Licenças Criadas',
                    data: licencasRecentesChartData.data,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)', // Azul com opacidade
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    borderRadius: 4, // Bordas arredondadas para as barras
                    hoverBackgroundColor: 'rgba(54, 162, 235, 0.9)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            color: '#9ca3af' // Cor dos ticks do eixo Y
                        },
                        grid: {
                            color: 'rgba(107, 114, 128, 0.3)' // Cor das linhas de grade do eixo Y
                        }
                    },
                    x: {
                        ticks: {
                            color: '#9ca3af' // Cor dos ticks do eixo X
                        },
                        grid: {
                            display: false // Ocultar linhas de grade do eixo X
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false // Legenda já está no label do dataset
                    },
                    title: {
                        display: false // Título do gráfico
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 24, 39, 0.8)', // Fundo do tooltip
                        titleColor: '#f3f4f6',
                        bodyColor: '#d1d5db',
                        borderColor: 'rgba(55, 65, 81, 0.8)',
                        borderWidth: 1
                    }
                }
            }
        });
    }
}
