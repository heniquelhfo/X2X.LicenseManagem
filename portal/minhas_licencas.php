<?php
/**
 * Página do Portal do Cliente: Minhas Licenças
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$LIST_FILTERS_PAGE_ID = 'portal_minhas_licencas';
$LIST_FILTERS_DEFAULTS = [
    'filtro_codigo' => '',
    'filtro_produto_id' => '',
    'filtro_status' => '',
    'pagina' => 1,
];

// Definir $project_base_url localmente para uso em redirecionamentos ANTES de incluir o portal_header
$protocol_ml = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host_ml = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base_project_path_ml = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($base_project_path_ml === '/' || $base_project_path_ml === '\\') {
    $base_project_path_ml = '';
}
$project_base_url_for_redirect = $protocol_ml . $host_ml . $base_project_path_ml;

$cliente_id_associado = $_SESSION['cliente_id_associado'] ?? null; // Será verificado pelo portal_header
$dias_notificacao_expiracao = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao'])) {
    $la = $_POST['listagem_acao'];
    if (in_array($la, ['aplicar_filtros', 'limpar_filtros', 'paginacao'], true)) {
        if (!csrf_validate()) {
            $_SESSION['feedback_message'] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
            $_SESSION['feedback_type'] = 'error';
            header('Location: minhas_licencas.php');
            exit;
        }
        if ($la === 'limpar_filtros') {
            list_filter_session_clear($LIST_FILTERS_PAGE_ID);
            header('Location: minhas_licencas.php');
            exit;
        }
        if ($la === 'aplicar_filtros') {
            list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                'filtro_codigo' => trim($_POST['filtro_codigo'] ?? ''),
                'filtro_produto_id' => trim($_POST['filtro_produto_id'] ?? ''),
                'filtro_status' => trim($_POST['filtro_status'] ?? ''),
                'pagina' => 1,
            ], $LIST_FILTERS_DEFAULTS);
            header('Location: minhas_licencas.php');
            exit;
        }
        if ($la === 'paginacao') {
            $p = isset($_POST['pagina']) ? (int) $_POST['pagina'] : 1;
            if ($p < 1) {
                $p = 1;
            }
            $cur = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
            $cur['pagina'] = $p;
            list_filter_session_set($LIST_FILTERS_PAGE_ID, $cur, $LIST_FILTERS_DEFAULTS);
            header('Location: minhas_licencas.php');
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (
    isset($_GET['filtro_codigo'])
    || isset($_GET['filtro_produto_id'])
    || isset($_GET['filtro_status'])
    || isset($_GET['pagina'])
)) {
    $pag = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
    list_filter_session_set($LIST_FILTERS_PAGE_ID, [
        'filtro_codigo' => trim($_GET['filtro_codigo'] ?? ''),
        'filtro_produto_id' => trim($_GET['filtro_produto_id'] ?? ''),
        'filtro_status' => trim($_GET['filtro_status'] ?? ''),
        'pagina' => $pag,
    ], $LIST_FILTERS_DEFAULTS);
    header('Location: minhas_licencas.php');
    exit;
}

// Lógica para processar a solicitação de renovação (do modal) - MOVIDA PARA O TOPO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'solicitar_renovacao_confirmado') {
    if (!csrf_validate()) {
        $_SESSION['feedback_message'] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
        $_SESSION['feedback_type'] = 'error';
        header('Location: minhas_licencas.php');
        exit;
    }
    $licenca_id_para_renovar = filter_input(INPUT_POST, 'licenca_id_modal_renovacao', FILTER_VALIDATE_INT);

    if ($licenca_id_para_renovar && $cliente_id_associado) { // Adicionada verificação de $cliente_id_associado
        $stmt_check_licenca = $pdo->prepare("SELECT id, codigo_licenca, status_licenca, data_termino_validade, tipo_licenca 
                                             FROM licencas 
                                             WHERE id = :licenca_id AND cliente_id = :cliente_id_associado");
        $stmt_check_licenca->execute([
            'licenca_id' => $licenca_id_para_renovar,
            'cliente_id_associado' => $cliente_id_associado
        ]);
        $licenca_info = $stmt_check_licenca->fetch(PDO::FETCH_ASSOC);

        if ($licenca_info) {
            $status_real_check = $licenca_info['status_licenca'];
            if ($licenca_info['data_termino_validade'] && strtotime($licenca_info['data_termino_validade']) < time()) {
                $status_real_check = 'Expirada';
            }

            $pode_renovar_check = false;
            if ($status_real_check === 'Expirada' && $licenca_info['tipo_licenca'] !== 'Vitalicia') {
                $pode_renovar_check = true;
            } elseif (($status_real_check === 'Ativa' || $status_real_check === 'Renovada') && $licenca_info['data_termino_validade'] && $licenca_info['tipo_licenca'] !== 'Vitalicia') {
                $data_termino_ts = strtotime($licenca_info['data_termino_validade']);
                $limite_renovacao_ts = strtotime("+$dias_notificacao_expiracao days");
                if ($data_termino_ts <= $limite_renovacao_ts) {
                    $pode_renovar_check = true;
                }
            }

            if ($pode_renovar_check) {
                try {
                    $stmt_insert_solicitacao = $pdo->prepare("INSERT INTO solicitacoesrenovacao (licenca_id, cliente_id, status_solicitacao) VALUES (:licenca_id, :cliente_id, 'Pendente')");
                    $stmt_insert_solicitacao->execute([
                        'licenca_id' => $licenca_id_para_renovar,
                        'cliente_id' => $cliente_id_associado
                    ]);
                    $_SESSION['feedback_message'] = 'Sua solicitação de renovação para a licença ' . htmlspecialchars($licenca_info['codigo_licenca']) . ' foi enviada com sucesso. Entraremos em contato em breve.';
                    $_SESSION['feedback_type'] = 'success';
                    registrar_log_portal($pdo, $cliente_id_associado, "Solicitação Renovação Sucesso", "Licenca", $licenca_id_para_renovar, ['codigo_licenca' => $licenca_info['codigo_licenca']]);
                } catch (PDOException $e) {
                    $_SESSION['feedback_message'] = 'Erro ao registrar sua solicitação de renovação. Tente novamente ou contate o suporte.';
                    $_SESSION['feedback_type'] = 'error';
                    error_log("Erro ao inserir solicitação de renovação (minhas_licencas): " . $e->getMessage());
                    registrar_log_portal($pdo, $cliente_id_associado, "Solicitação Renovação Falha BD", "Licenca", $licenca_id_para_renovar, ['codigo_licenca' => $licenca_info['codigo_licenca'] ?? null, 'erro' => $e->getMessage()]);
                }
            } else {
                $_SESSION['feedback_message'] = 'Esta licença não está elegível para renovação no momento.';
                $_SESSION['feedback_type'] = 'warning';
                registrar_log_portal($pdo, $cliente_id_associado, "Tentativa Renovação Não Elegível", "Licenca", $licenca_id_para_renovar, ['codigo_licenca' => $licenca_info['codigo_licenca'] ?? null, 'status_licenca' => $status_real_check]);
            }
        } else {
            $_SESSION['feedback_message'] = 'Licença não encontrada ou não pertence a você.';
            $_SESSION['feedback_type'] = 'error';
            registrar_log_portal($pdo, $cliente_id_associado, "Tentativa Renovação Licença Inválida", "Licenca", $licenca_id_para_renovar);
        }
    } else {
        $_SESSION['feedback_message'] = 'ID da licença inválido ou ID do cliente não encontrado para renovação.';
        $_SESSION['feedback_type'] = 'error';
        registrar_log_portal($pdo, $cliente_id_associado, "Tentativa Renovação Dados Inválidos", "Licenca", $licenca_id_para_renovar);
    }
    header('Location: minhas_licencas.php');
    exit;
}

$page_title = 'Minhas Licenças';
require_once __DIR__ . '/includes/portal_header.php'; // Protege a página e define $project_base_url

// $cliente_id_associado já foi definido acima, mas portal_header.php também o define/verifica.
// Se portal_header.php redirecionar por falta de login, o código abaixo não será executado.
$licencas_cliente = [];
$mensagem_feedback = $_SESSION['feedback_message'] ?? '';
$tipo_feedback = $_SESSION['feedback_type'] ?? '';

unset($_SESSION['feedback_message']);
unset($_SESSION['feedback_type']);

$_ml_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_codigo_url = $_ml_fs['filtro_codigo'];
$filtro_produto_id_url = $_ml_fs['filtro_produto_id'];
$filtro_status_url = $_ml_fs['filtro_status'];

// Configurações de Paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_ml_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Construir query de busca com filtros
$base_sql_select_licencas = "SELECT l.*, 
                            p.nome as nome_produto, 
                            p.versao as versao_produto,
                            p.pacote_instalacao,
                            sr.status_solicitacao,
                            DATE_FORMAT(l.data_criacao, '%d/%m/%Y %H:%i') as data_criacao_fmt,
                            DATE_FORMAT(l.data_inicio_validade, '%d/%m/%Y') as data_inicio_validade_fmt,
                            DATE_FORMAT(l.data_termino_validade, '%d/%m/%Y') as data_termino_validade_fmt,
                            (SELECT COUNT(*) FROM ativacoes a WHERE a.licenca_id = l.id AND a.ativa = 1) as current_active_activations,
                            (CASE 
                                WHEN l.status_licenca = 'Expirada' THEN 'Expirada'
                                WHEN l.data_termino_validade IS NOT NULL AND l.data_termino_validade < CURDATE() THEN 'Expirada'
                                ELSE l.status_licenca 
                            END) as status_real";
$base_sql_from_licencas = " FROM licencas l 
                            LEFT JOIN produtos p ON l.produto_id = p.id
                            LEFT JOIN (SELECT licenca_id, status_solicitacao FROM solicitacoesrenovacao sr_inner WHERE sr_inner.id = (SELECT MAX(id) FROM solicitacoesrenovacao sr_max WHERE sr_max.licenca_id = sr_inner.licenca_id)) sr ON sr.licenca_id = l.id";
$base_sql_where_licencas = " WHERE l.cliente_id = :cliente_id";

$params_sql = [':cliente_id' => $cliente_id_associado];
$where_clauses_sql = [];

if (!empty($filtro_codigo_url)) {
    $where_clauses_sql[] = "l.codigo_licenca LIKE :codigo_licenca";
    $params_sql[':codigo_licenca'] = "%" . $filtro_codigo_url . "%";
}
if (!empty($filtro_produto_id_url)) {
    $where_clauses_sql[] = "l.produto_id = :produto_id";
    $params_sql[':produto_id'] = $filtro_produto_id_url;
}
if (!empty($filtro_status_url)) {
    $where_clauses_sql[] = "l.status_licenca = :status_licenca"; // Ou use status_real se preferir
    $params_sql[':status_licenca'] = $filtro_status_url;
}

if (!empty($where_clauses_sql)) {
    $base_sql_where_licencas .= " AND " . implode(" AND ", $where_clauses_sql);
}

// Contar total de licenças do cliente para a paginação (com filtros)
$total_licencas_cliente = 0;
try {
    if (!empty($cliente_id_associado)) {
        $sql_total = "SELECT COUNT(l.id) " . $base_sql_from_licencas . $base_sql_where_licencas;
        $stmt_total = $pdo->prepare($sql_total);
        $stmt_total->execute($params_sql);
        $total_licencas_cliente = $stmt_total->fetchColumn();
    }
} catch (PDOException $e) {
    error_log("Erro ao contar licenças do cliente para paginação (minhas_licencas): " . $e->getMessage());
}
$total_paginas = ceil($total_licencas_cliente / $limite_por_pagina);


// Lógica para buscar licenças do cliente (com filtros e paginação)
try {
    $licencas_cliente = []; 

    if (empty($cliente_id_associado)) {
        throw new Exception("ID do cliente associado não encontrado na sessão.");
    }
    
    $sql_licencas_paginada = $base_sql_select_licencas . $base_sql_from_licencas . $base_sql_where_licencas . 
                             " ORDER BY l.data_criacao DESC LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql_licencas_paginada);
    
    // Bind dos parâmetros de filtro
    foreach ($params_sql as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    // Bind dos parâmetros de paginação
    $stmt->bindValue(':limit', $limite_por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $licencas_cliente = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($licencas_cliente as $key => $lic) {
        $licencas_cliente[$key]['numero_ativacoes_realizadas'] = $lic['current_active_activations'];
    }

} catch (PDOException $e) {
    $mensagem_feedback = "Erro ao buscar suas licenças: " . $e->getMessage();
    $tipo_feedback = "error";
} catch (Exception $e) { 
    $mensagem_feedback = "Erro ao buscar suas licenças: " . $e->getMessage();
    $tipo_feedback = "error";
}

?>

<div class="container mx-auto p-2 md:p-2 text-white"> <!-- Ajustado para texto branco e padding responsivo -->
    <!--<h1 class="text-3xl font-bold mb-8"><?php echo htmlspecialchars($page_title); ?></h1>-->

    <?php if ($mensagem_feedback): ?>
        <div class="mb-2 p-4 rounded-md <?php  // Mantido o estilo de feedback do portal
            if ($tipo_feedback === 'success') echo 'bg-green-100 border-green-400 text-green-700';
            elseif ($tipo_feedback === 'info') echo 'bg-blue-100 border-blue-400 text-blue-700';
            elseif ($tipo_feedback === 'warning') echo 'bg-yellow-100 border-yellow-400 text-yellow-700';
            else echo 'bg-red-100 border-red-400 text-red-700';
        ?>" role="alert">
            <?php echo htmlspecialchars($mensagem_feedback); ?>
        </div>
    <?php endif; ?>

    <!-- License Management Section -->
    <div class="glass p-4 rounded-lg mb-4">
        <div class="flex justify-between items-center mb-2">
            <h2 class="text-xl font-bold text-white"><i class="fas fa-key mr-2 text-yellow-500"></i> Minhas Licenças</h2>
            <!-- Botão Nova Licença removido do portal do cliente -->
        </div>

        <!-- Search and Filter -->
        <form id="formFiltrosMinhasLicencas" action="minhas_licencas.php" method="POST" class="mb-0">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="listagem_acao" value="aplicar_filtros">
            <div class="flex flex-col md:flex-row justify-between items-center mb-4 space-y-4 md:space-y-0">
                <div class="relative w-full md:w-1/3">
                    <input type="text" name="filtro_codigo" placeholder="Buscar por código..." class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-white placeholder-gray-400" value="<?php echo htmlspecialchars($filtro_codigo_url); ?>">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500"></i>
                </div>
                <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4 w-full md:w-auto">
                    <?php
                        // Buscar Produtos que o cliente possui licença para o dropdown de filtro
                        $produtos_disponiveis_cliente_filtro = [];
                        try {
                            $stmt_produtos_cliente_filtro = $pdo->prepare("SELECT DISTINCT p.id, p.nome, p.versao 
                                                                    FROM produtos p 
                                                                    JOIN licencas l ON p.id = l.produto_id 
                                                                    WHERE l.cliente_id = :cliente_id AND p.ativo = 1 
                                                                    ORDER BY p.nome ASC");
                            $stmt_produtos_cliente_filtro->execute(['cliente_id' => $cliente_id_associado]);
                            $produtos_disponiveis_cliente_filtro = $stmt_produtos_cliente_filtro->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                            error_log("Erro ao buscar produtos do cliente para filtro (minhas_licencas): " . $e->getMessage());
                        }
                        $status_licenca_options_filtro = ['' => 'Todos Status', 'Pendente Ativação' => 'Pendente', 'Ativa' => 'Ativa', 'Renovada' => 'Renovada', 'Expirada' => 'Expirada', 'Cancelada' => 'Cancelada', 'Desativada' => 'Desativada', 'Bloqueada' => 'Bloqueada'];
                    ?>
                    <select name="filtro_produto_id" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-white">
                        <option value="" class="bg-gray-800">Todos Produtos</option>
                        <?php foreach ($produtos_disponiveis_cliente_filtro as $produto_filtro): ?>
                            <option value="<?php echo $produto_filtro['id']; ?>" <?php echo ($filtro_produto_id_url == $produto_filtro['id']) ? 'selected' : ''; ?> class="bg-gray-800">
                                <?php echo htmlspecialchars($produto_filtro['nome'] . ($produto_filtro['versao'] ? ' - v' . $produto_filtro['versao'] : '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="filtro_status" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-white">
                        <?php foreach ($status_licenca_options_filtro as $value_status => $label_status): ?>
                            <option value="<?php echo $value_status; ?>" <?php echo ($filtro_status_url === $value_status) ? 'selected' : ''; ?> class="bg-gray-800"><?php echo htmlspecialchars($label_status); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                        <i class="fas fa-filter mr-1"></i> Filtrar
                    </button>
                    <button type="submit" form="formLimparMinhasLicencas" class="glass-light text-white px-4 py-2 rounded-lg font-medium hover:bg-gray-700 transition flex items-center justify-center">
                        Limpar
                    </button>
                </div>
            </div>
        </form>
        <form id="formLimparMinhasLicencas" method="post" action="minhas_licencas.php" class="hidden" aria-hidden="true">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="listagem_acao" value="limpar_filtros">
        </form>

        <!-- License List Table -->
        <div class="glass-light rounded-lg overflow-hidden mb-8">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-700">
                        <th class="text-left py-3 px-4 text-gray-400 text-xs uppercase">Código Licença</th>
                        <th class="text-left py-3 px-4 text-gray-400 text-xs uppercase">Produto</th>
                        <th class="text-left py-3 px-4 text-gray-400 text-xs uppercase">Status</th>
                        <th class="text-left py-3 px-4 text-gray-400 text-xs uppercase">Validade</th>
                        <th class="text-center py-3 px-4 text-gray-400 text-xs uppercase">Ativações</th>
                        <th class="text-center py-3 px-4 text-gray-400 text-xs uppercase">Download</th>
                        <th class="text-left py-3 px-4 text-gray-400 text-xs uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($licencas_cliente) && $tipo_feedback !== 'error'): ?>
                        <tr class="border-b border-gray-700 table-row">
                            <td colspan="7" class="py-4 px-4 text-center text-gray-400">Nenhuma licença encontrada.</td>
                        </tr>
                    <?php elseif (!empty($licencas_cliente)): ?>
                        <?php foreach ($licencas_cliente as $licenca): ?>
                            <tr class="border-b border-gray-700 table-row">
                                <td class="py-3 px-4 font-mono text-xs"><?php echo htmlspecialchars($licenca['codigo_licenca']); ?></td>
                                <td class="py-3 px-4 text-sm"><?php echo htmlspecialchars($licenca['nome_produto'] ? ($licenca['nome_produto'] . ($licenca['versao_produto'] ? ' v' . $licenca['versao_produto'] : '')) : 'N/D'); ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    <?php
                                        $status_solicitacao = $licenca['status_solicitacao'] ?? null;
                                        $status_real = $licenca['status_real'];
                                        $status_final = $status_real; // Padrão
                                        $cor_final = 'text-gray-400 bg-gray-500/20'; // Padrão

                                        if ($status_solicitacao && $status_solicitacao !== 'Rejeitada') {
                                            $status_final = "Renovação " . $status_solicitacao;
                                            $cor_final = ($status_solicitacao === 'Pendente') ? 'text-blue-800 bg-gray-400' : 'text-blue-400 bg-blue-500/20';
                                            if ($status_solicitacao === 'em analise') $cor_final = 'text-purple-400 bg-purple-500/20'; // Cor para "em analise"
                                        } else {
                                            if ($status_real === 'Ativa' || $status_real === 'Renovada') $cor_final = 'text-green-400 bg-green-500/20';
                                            elseif ($status_real === 'Expirada') $cor_final = 'text-red-400 bg-red-500/20';
                                            elseif ($status_solicitacao === 'Rejeitada') $cor_final = 'text-red-400 bg-red-500/20'; // Se rejeitada, pode mostrar em vermelho
                                            elseif ($status_real === 'Pendente Ativação') $cor_final = 'text-yellow-400 bg-yellow-500/20';
                                            elseif ($status_real === 'Bloqueada') $cor_final = 'text-red-300 bg-red-600/30';
                                        }
                                        echo $cor_final;
                                    ?>">
                                        <?php echo htmlspecialchars($status_final); ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-sm"><?php echo $licenca['data_inicio_validade_fmt'] ? htmlspecialchars($licenca['data_inicio_validade_fmt']) . ' até ' : ''; ?><?php echo $licenca['data_termino_validade_fmt'] ?: 'Vitalícia'; ?></td>
                                <td class="py-3 px-4 text-sm text-center"><?php echo (int)$licenca['numero_ativacoes_realizadas']; ?>/<?php echo (int)$licenca['numero_ativacoes_permitidas']; ?></td>
                                <td class="py-3 px-4 text-sm text-center">
                                    <?php if (!empty($licenca['pacote_instalacao'])): ?>
                                        <a href="<?php echo htmlspecialchars($project_base_url . '/licensemanager/uploads/pacotes/' . $licenca['pacote_instalacao']); ?>" 
                                           class="text-green-400 hover:text-green-300" 
                                           title="Baixar pacote de instalação: <?php echo htmlspecialchars($licenca['pacote_instalacao']); ?>" download>
                                            <i class="text-green-400 fas fa-download"></i>
                                        </a>
                                    <?php else: echo '-'; endif; ?>
                                </td>                                
                                <td class="py-3 px-4">
                                    <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/licenca_detalhes.php?id=<?php echo $licenca['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-2" title="Ver Detalhes">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php
                                    $pode_renovar = false; // Lógica de renovação mantida
                                    $solicitacao_em_andamento = isset($licenca['status_solicitacao']) && $licenca['status_solicitacao'] !== 'Rejeitada';
                                    if ($licenca['tipo_licenca'] !== 'Vitalicia') {
                                        if ($licenca['status_real'] === 'Expirada') {
                                            $pode_renovar = true;
                                        } elseif (($licenca['status_real'] === 'Ativa' || $licenca['status_real'] === 'Renovada') && $licenca['data_termino_validade']) {
                                            $data_termino_ts = strtotime($licenca['data_termino_validade']);
                                            $limite_renovacao_ts = strtotime("+$dias_notificacao_expiracao days");
                                            if ($data_termino_ts <= $limite_renovacao_ts) {
                                                $pode_renovar = true;
                                            }
                                        }
                                    }
                                    if ($pode_renovar && !$solicitacao_em_andamento): ?>
                                        <button type="button" 
                                                onclick="abrirModalRenovacao(<?php echo $licenca['id']; ?>, '<?php echo htmlspecialchars(addslashes($licenca['codigo_licenca'])); ?>', '<?php echo htmlspecialchars(addslashes($licenca['nome_produto'] ? ($licenca['nome_produto'] . ($licenca['versao_produto'] ? ' v' . $licenca['versao_produto'] : '')) : 'Produto Indisponível')); ?>', '<?php echo htmlspecialchars($licenca['data_termino_validade_fmt'] ?: 'Vitalícia'); ?>')"
                                                class="text-yellow-400 hover:text-yellow-300" title="Solicitar Renovação">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_paginas > 1 && $total_licencas_cliente > 0): ?>
        <div class="flex justify-between items-center mt-6">
            <div class="text-sm text-gray-400">
                Mostrando página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total: <?php echo $total_licencas_cliente; ?> licenças)
            </div>
            <div class="flex items-center space-x-2">
                <?php if ($pagina_atual > 1): ?>
                    <form method="post" action="minhas_licencas.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="paginacao">
                        <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual - 1); ?>">
                        <input type="hidden" name="filtro_codigo" value="<?php echo htmlspecialchars((string) $filtro_codigo_url); ?>">
                        <input type="hidden" name="filtro_produto_id" value="<?php echo htmlspecialchars((string) $filtro_produto_id_url); ?>">
                        <input type="hidden" name="filtro_status" value="<?php echo htmlspecialchars((string) $filtro_status_url); ?>">
                        <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition" title="Página anterior">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                    </form>
                <?php else: ?>
                    <span class="glass-light px-3 py-1 rounded-lg text-gray-600 cursor-not-allowed">
                        <i class="fas fa-chevron-left"></i>
                    </span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <?php if ($i === (int) $pagina_atual): ?>
                        <span class="bg-yellow-500 text-black px-3 py-1 rounded-lg font-medium"><?php echo $i; ?></span>
                    <?php else: ?>
                    <form method="post" action="minhas_licencas.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="paginacao">
                        <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                        <input type="hidden" name="filtro_codigo" value="<?php echo htmlspecialchars((string) $filtro_codigo_url); ?>">
                        <input type="hidden" name="filtro_produto_id" value="<?php echo htmlspecialchars((string) $filtro_produto_id_url); ?>">
                        <input type="hidden" name="filtro_status" value="<?php echo htmlspecialchars((string) $filtro_status_url); ?>">
                        <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition"><?php echo $i; ?></button>
                    </form>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($pagina_atual < $total_paginas): ?>
                    <form method="post" action="minhas_licencas.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="paginacao">
                        <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual + 1); ?>">
                        <input type="hidden" name="filtro_codigo" value="<?php echo htmlspecialchars((string) $filtro_codigo_url); ?>">
                        <input type="hidden" name="filtro_produto_id" value="<?php echo htmlspecialchars((string) $filtro_produto_id_url); ?>">
                        <input type="hidden" name="filtro_status" value="<?php echo htmlspecialchars((string) $filtro_status_url); ?>">
                        <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition" title="Próxima página">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </form>
                <?php else: ?>
                     <span class="glass-light px-3 py-1 rounded-lg text-gray-600 cursor-not-allowed">
                        <i class="fas fa-chevron-right"></i>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Solicitar Renovação -->
<div id="solicitarRenovacaoModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 overflow-y-auto h-full w-full flex items-center justify-center hidden z-50 transition-opacity duration-300 ease-in-out" style="backdrop-filter: blur(4px);">
    <div class="relative p-6 border w-full max-w-lg shadow-xl rounded-lg bg-white transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="solicitarRenovacaoModalContent">
        <button onclick="fecharModalRenovacao()" class="absolute top-0 right-0 mt-4 mr-4 text-gray-400 hover:text-gray-600">
            <i class="fas fa-times fa-lg"></i> <!-- Ícone de fechar -->
        </button>
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100">
                <i class="fas fa-sync-alt fa-2x text-blue-600"></i>
            </div>
            <h3 class="text-xl leading-6 font-medium text-gray-900 mt-3">Solicitar Renovação de Licença</h3>
            <div class="mt-2 px-7 py-3 text-left">
                <p class="text-sm text-gray-700 mb-2">
                    Você está prestes a solicitar a renovação para a seguinte licença:
                </p>
                <p class="text-sm text-gray-600"><strong>Produto:</strong> <span id="renovacaoProdutoNome"></span></p>
                <p class="text-sm text-gray-600"><strong>Código da Licença:</strong> <code id="renovacaoCodigoLicenca" class="font-mono bg-gray-200 p-1 rounded"></code></p>
                <p class="text-sm text-gray-600"><strong>Expira em:</strong> <span id="renovacaoDataExpiracao"></span></p>
                <p class="text-xs text-gray-500 mt-4">Após a confirmação, nossa equipe entrará em contato para finalizar o processo de renovação.</p>
            </div>
            <form id="formSolicitarRenovacao" action="minhas_licencas.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="acao" value="solicitar_renovacao_confirmado">
                <input type="hidden" name="licenca_id_modal_renovacao" id="licencaIdInputModalRenovacao">
                <div class="mt-6 flex justify-center space-x-4">
                    <button type="button" onclick="fecharModalRenovacao()" class="px-4 py-2 bg-gray-200 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                        <i class="fas fa-check-circle mr-2"></i>Confirmar Solicitação
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/portal_footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const solicitarRenovacaoModal = document.getElementById('solicitarRenovacaoModal');
    const solicitarRenovacaoModalContent = document.getElementById('solicitarRenovacaoModalContent');
    const licencaIdInputModalRenovacao = document.getElementById('licencaIdInputModalRenovacao');
    const renovacaoProdutoNome = document.getElementById('renovacaoProdutoNome');
    const renovacaoCodigoLicenca = document.getElementById('renovacaoCodigoLicenca');
    const renovacaoDataExpiracao = document.getElementById('renovacaoDataExpiracao');

    window.abrirModalRenovacao = function(licencaId, codigoLicenca, produtoNome, dataExpiracao) {
        if (solicitarRenovacaoModal && solicitarRenovacaoModalContent && licencaIdInputModalRenovacao && renovacaoProdutoNome && renovacaoCodigoLicenca && renovacaoDataExpiracao) {
            licencaIdInputModalRenovacao.value = licencaId;
            renovacaoProdutoNome.textContent = produtoNome;
            renovacaoCodigoLicenca.textContent = codigoLicenca;
            renovacaoDataExpiracao.textContent = dataExpiracao;
            
            solicitarRenovacaoModal.classList.remove('hidden');
            void solicitarRenovacaoModalContent.offsetWidth; 
            solicitarRenovacaoModalContent.classList.remove('scale-95', 'opacity-0');
            solicitarRenovacaoModalContent.classList.add('scale-100', 'opacity-100');
        }
    }

    window.fecharModalRenovacao = function() {
        if (solicitarRenovacaoModal && solicitarRenovacaoModalContent) {
            solicitarRenovacaoModalContent.classList.remove('scale-100', 'opacity-100');
            solicitarRenovacaoModalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                solicitarRenovacaoModal.classList.add('hidden');
            }, 300); // Tempo da transição
        }
    }

    if (solicitarRenovacaoModal) {
        solicitarRenovacaoModal.addEventListener('click', function(event) {
            if (event.target === solicitarRenovacaoModal) {
                fecharModalRenovacao();
            }
        });
    }
    
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && solicitarRenovacaoModal && !solicitarRenovacaoModal.classList.contains('hidden')) {
            fecharModalRenovacao();
        }
    });
});
</script>
