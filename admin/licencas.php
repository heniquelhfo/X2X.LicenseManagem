<?php
/**
 * Página de Gerenciamento de Licenças
 *
 * Permite listar, adicionar, editar e gerenciar o status das licenças.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';
require_once __DIR__ . '/../includes/license_control_types.php';

/** Listagem: filtros e página na sessão (sem parâmetros na URL) */
$LIST_FILTERS_PAGE_ID = 'admin_licencas';
$LIST_FILTERS_DEFAULTS = [
    'filtro_codigo' => '',
    'filtro_produto_id' => '',
    'filtro_cliente_id' => '',
    'filtro_status' => '',
    'filtro_tipo' => '',
    'filtro_status_assinatura' => '',
    'pagina' => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao'])) {
    $la = $_POST['listagem_acao'];
    if (in_array($la, ['aplicar_filtros', 'limpar_filtros', 'paginacao', 'tab_status'], true)) {
        if (!csrf_validate()) {
            $_SESSION['licenca_feedback'] = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Token de segurança inválido. Recarregue a página e tente novamente.</div>';
            header('Location: licencas.php');
            exit;
        }
        if ($la === 'limpar_filtros') {
            list_filter_session_clear($LIST_FILTERS_PAGE_ID);
            header('Location: licencas.php');
            exit;
        }
        if ($la === 'aplicar_filtros') {
            list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                'filtro_codigo' => trim($_POST['filtro_codigo'] ?? ''),
                'filtro_produto_id' => trim($_POST['filtro_produto_id'] ?? ''),
                'filtro_cliente_id' => trim($_POST['filtro_cliente_id'] ?? ''),
                'filtro_status' => trim($_POST['filtro_status'] ?? ''),
                'filtro_tipo' => trim($_POST['filtro_tipo'] ?? ''),
                'filtro_status_assinatura' => trim($_POST['filtro_status_assinatura'] ?? ''),
                'pagina' => 1,
            ], $LIST_FILTERS_DEFAULTS);
            header('Location: licencas.php');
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
            header('Location: licencas.php');
            exit;
        }
        if ($la === 'tab_status') {
            $tab = trim($_POST['tab_filtro_status'] ?? '');
            if ($tab === '') {
                list_filter_session_clear($LIST_FILTERS_PAGE_ID);
            } else {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_codigo' => '',
                    'filtro_produto_id' => '',
                    'filtro_cliente_id' => '',
                    'filtro_status' => $tab,
                    'filtro_tipo' => '',
                    'filtro_status_assinatura' => '',
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
            }
            header('Location: licencas.php');
            exit;
        }
    }
}

$mensagem_feedback = '';
if (!empty($_SESSION['licenca_feedback'])) {
    $mensagem_feedback = $_SESSION['licenca_feedback'];
    unset($_SESSION['licenca_feedback']);
}
$licenca_para_editar = null;
$edit_mode = false;

// Buscar Produtos para o dropdown
$stmt_produtos_all = $pdo->query("SELECT id, nome, versao FROM produtos WHERE ativo = 1 ORDER BY nome ASC"); // Apenas produtos ativos
$produtos_disponiveis = $stmt_produtos_all->fetchAll();

// Buscar Clientes (Contatos) para o dropdown
$stmt_clientes_all = $pdo->query("SELECT c.id, c.nome_cliente as nome_contato, e.nome_fantasia as nome_empresa 
                              FROM clientes c 
                              LEFT JOIN empresas e ON c.empresa_id = e.id 
                              ORDER BY c.nome_cliente ASC");
$clientes_disponiveis = $stmt_clientes_all->fetchAll();

// Tipos de Licença: do banco (tabela tipos_licenca) ou fallback
$tipos_licenca = ['Anual', 'Semestral', 'Trimestral', 'Mensal', 'Vitalícia', 'Por Usuário', 'Por Instância', 'Demonstração', 'Personalizada'];
try {
    $r = $pdo->query("SELECT id, nome, slug FROM tipos_licenca WHERE ativo = 1 ORDER BY id");
    if ($r && $r->rowCount() > 0) {
        $tipos_licenca = $r->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) { /* tabela pode não existir */ }
// Módulos (entitlement) para seleção nas licenças
$modulos_disponiveis = [];
try {
    $r = $pdo->query("SELECT id, codigo, nome FROM modulos WHERE ativo = 1 ORDER BY nome");
    if ($r) $modulos_disponiveis = $r->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { }

// Pré-carregar módulos por produto para a grid (evita depender de AJAX na tela de licenças)
$modulos_por_produto_json = [];
try {
    $st_pm = $pdo->prepare("SELECT m.id, m.codigo, m.nome FROM produto_modulos pm JOIN modulos m ON m.id = pm.modulo_id AND m.ativo = 1 WHERE pm.produto_id = ? ORDER BY m.nome");
    foreach ($produtos_disponiveis as $prod) {
        $st_pm->execute([$prod['id']]);
        $rows = $st_pm->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            $r_all = $pdo->query("SELECT id, codigo, nome FROM modulos WHERE ativo = 1 ORDER BY nome");
            $rows = $r_all ? $r_all->fetchAll(PDO::FETCH_ASSOC) : [];
        }
        $modulos_por_produto_json[(string)$prod['id']] = $rows;
    }
} catch (PDOException $e) {
    foreach ($produtos_disponiveis as $prod) {
        $modulos_por_produto_json[(string)$prod['id']] = $modulos_disponiveis;
    }
}

$status_licenca_options = ['' => 'Todos os Status', 'Pendente Ativação' => 'Pendente Ativação', 'Ativa' => 'Ativa', 'Expirada' => 'Expirada', 'Cancelada' => 'Cancelada', 'Renovada' => 'Renovada', 'Desativada' => 'Desativada', 'Bloqueada' => 'Bloqueada'];
$status_licenca_form = ['Pendente Ativação', 'Ativa', 'Expirada', 'Cancelada', 'Renovada', 'Desativada', 'Bloqueada'];
$status_assinatura_options = ['ativa' => 'Ativa', 'pendente_renovacao' => 'Pendente renovação', 'cancelada' => 'Cancelada', 'expirada' => 'Expirada'];

// URLs antigas com query string: importa para a sessão e redireciona para URL canônica
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bloquear_migracao_url = isset($_GET['acao']) && in_array($_GET['acao'], ['editar', 'excluir'], true) && isset($_GET['id']);
    $tem_legacy_query = isset($_GET['pagina'])
        || isset($_GET['filtro_codigo'])
        || isset($_GET['filtro_produto_id'])
        || isset($_GET['filtro_cliente_id'])
        || isset($_GET['filtro_status'])
        || isset($_GET['filtro_tipo'])
        || isset($_GET['filtro_status_assinatura']);
    if ($tem_legacy_query && !$bloquear_migracao_url) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_codigo' => trim($_GET['filtro_codigo'] ?? ''),
            'filtro_produto_id' => trim($_GET['filtro_produto_id'] ?? ''),
            'filtro_cliente_id' => trim($_GET['filtro_cliente_id'] ?? ''),
            'filtro_status' => trim($_GET['filtro_status'] ?? ''),
            'filtro_tipo' => trim($_GET['filtro_tipo'] ?? ''),
            'filtro_status_assinatura' => trim($_GET['filtro_status_assinatura'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: licencas.php');
        exit;
    }
}

// Parâmetros de filtro/busca (sessão; evita expor filtros na URL)
$_lic_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_codigo = $_lic_fs['filtro_codigo'];
$filtro_produto_id = $_lic_fs['filtro_produto_id'];
$filtro_cliente_id = $_lic_fs['filtro_cliente_id'];
$filtro_status = $_lic_fs['filtro_status'];
$filtro_tipo = $_lic_fs['filtro_tipo'];
$filtro_status_assinatura = $_lic_fs['filtro_status_assinatura'];

// Configurações de Paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_lic_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;


// Função para gerar código de licença (exemplo simples)
function gerarCodigoLicenca($produto_id, $cliente_id, $sufixo_unico = '') {
    // Adiciona mais entropia para geração em lote
    $base = $produto_id . $cliente_id . microtime(true) . rand(1000, 9999) . $sufixo_unico;
    $hash_curto = strtoupper(substr(hash('sha256', $base), 0, 30)); // Hash mais forte e mais longo
    // Formato XXXXX-XXXXX-XXXXX-XXXXX-XXXXX-XXXXX
    return 'LIC-' . substr($hash_curto, 0, 5) . 
           '-' . substr($hash_curto, 5, 5) . 
           '-' . substr($hash_curto, 10, 5) . 
           '-' . substr($hash_curto, 15, 5) . 
           '-' . substr($hash_curto, 20, 5) . 
           '-' . substr($hash_curto, 25, 5);

}

// Adicionar ou Editar Licença
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if (!csrf_validate()) {
        $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Token de segurança inválido. Recarregue a página e tente novamente.</div>';
    } else {
    $acao_atual = $_POST['acao'];

    if ($acao_atual === 'adicionar') {
        $produto_id = trim($_POST['produto_id'] ?? '');
        $cliente_id = trim($_POST['cliente_id'] ?? '');
        $codigo_licenca = trim($_POST['codigo_licenca'] ?? '');
        $tipo_licenca_post = trim($_POST['tipo_licenca'] ?? '');
        $data_inicio_validade = !empty($_POST['data_inicio_validade']) ? trim($_POST['data_inicio_validade']) : null;
        $data_termino_validade = !empty($_POST['data_termino_validade']) ? trim($_POST['data_termino_validade']) : null;
        $status_licenca_post = trim($_POST['status_licenca'] ?? 'Pendente Ativação');
        $status_assinatura_post = trim($_POST['status_assinatura'] ?? 'ativa');
        $vitalicia = isset($_POST['vitalicia']) ? 1 : 0;
        $versao_software = trim($_POST['versao_software_associada'] ?? '') ?: null;
        $numero_usuarios = isset($_POST['numero_usuarios']) && $_POST['numero_usuarios'] !== '' ? (int)$_POST['numero_usuarios'] : null;
        $numero_ativacoes_permitidas = !empty($_POST['numero_ativacoes_permitidas']) ? (int)$_POST['numero_ativacoes_permitidas'] : 1;
        $limite_processos_demo = isset($_POST['limite_processos_demo']) && $_POST['limite_processos_demo'] !== '' ? (int)$_POST['limite_processos_demo'] : null;
        $observacoes = trim($_POST['observacoes'] ?? '');
        $api_permite_reutilizacao_slot = isset($_POST['api_permite_reutilizacao_slot']) ? 1 : 0;
        $modo_lic_raw = trim($_POST['modo_controle_licenca'] ?? '');
        $modo_controle_licenca_db = $modo_lic_raw === '' ? null : normalize_modo_controle_licenca($modo_lic_raw);
        $modulos_quantidade = [];
        if (!empty($_POST['modulos_quantidade_json'])) {
            $dec = json_decode($_POST['modulos_quantidade_json'], true);
            if (is_array($dec)) $modulos_quantidade = $dec;
        }
        if (empty($modulos_quantidade) && isset($_POST['modulos_quantidade']) && is_array($_POST['modulos_quantidade'])) {
            $modulos_quantidade = $_POST['modulos_quantidade'];
        }
        $modulos_volume_quota = [];
        if (!empty($_POST['modulos_volume_json'])) {
            $decv = json_decode($_POST['modulos_volume_json'], true);
            if (is_array($decv)) {
                foreach ($decv as $k => $v) {
                    $modulos_volume_quota[(int) $k] = max(0, (int) $v);
                }
            }
        }
        if (empty($modulos_volume_quota) && isset($_POST['modulos_volume_quota']) && is_array($_POST['modulos_volume_quota'])) {
            foreach ($_POST['modulos_volume_quota'] as $mid => $v) {
                $modulos_volume_quota[(int) $mid] = max(0, (int) $v);
            }
        }

        if (empty($produto_id) || empty($cliente_id) || empty($tipo_licenca_post)) {
            $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Produto, Cliente e Tipo de Licença são obrigatórios.</div>';
        } else {
            if (empty($codigo_licenca)) {
                $codigo_licenca = gerarCodigoLicenca($produto_id, $cliente_id);
            }
            try {
                $sql = "INSERT INTO licencas (produto_id, cliente_id, modo_controle_licenca, codigo_licenca, tipo_licenca, data_inicio_validade, 
                                            data_termino_validade, status_licenca, status_assinatura, vitalicia, versao_software_associada,
                                            numero_usuarios, numero_ativacoes_permitidas, limite_processos_demo, observacoes, api_permite_reutilizacao_slot) 
                        VALUES (:pid, :cid, :modo_lic, :cod, :tipo, :inicio, :fim, :status, :status_assin, :vitalicia, :versao, :nuser, :nativ, :limite_demo, :obs, :api_reuso)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'pid' => $produto_id, 'cid' => $cliente_id, 'modo_lic' => $modo_controle_licenca_db, 'cod' => $codigo_licenca, 'tipo' => $tipo_licenca_post,
                    'inicio' => $data_inicio_validade, 'fim' => $data_termino_validade, 'status' => $status_licenca_post,
                    'status_assin' => $status_assinatura_post, 'vitalicia' => $vitalicia, 'versao' => $versao_software,
                    'nuser' => $numero_usuarios, 'nativ' => $numero_ativacoes_permitidas, 'limite_demo' => $limite_processos_demo,
                    'obs' => $observacoes, 'api_reuso' => $api_permite_reutilizacao_slot
                ]);
                if ($stmt->rowCount() > 0) {
                    $id_nova_licenca = $pdo->lastInsertId();
                    $ins_mod = $pdo->prepare('INSERT INTO licenca_modulos (licenca_id, modulo_id, quantidade, volume_quota) VALUES (?, ?, ?, ?)');
                    foreach ($modulos_quantidade as $mod_id => $qty) {
                        $mod_id = (int) $mod_id;
                        $qty = (int) $qty;
                        $vq = (int) ($modulos_volume_quota[$mod_id] ?? 0);
                        if ($mod_id > 0 && $qty >= 1) {
                            $ins_mod->execute([$id_nova_licenca, $mod_id, $qty, $vq]);
                        }
                    }
                    registrar_log_admin(
                        $pdo,
                        "Criação de Licença",
                        "Licenca",
                        $id_nova_licenca,
                        [
                            'codigo_licenca' => $codigo_licenca, 'produto_id' => $produto_id, 'cliente_id' => $cliente_id,
                            'tipo_licenca' => $tipo_licenca_post, 'status' => $status_licenca_post, 'api_reuso' => $api_permite_reutilizacao_slot
                        ]
                    );
                    $mensagem_feedback = '<div class="bg-green-500 bg-opacity-20 text-green-300 border border-green-700 px-4 py-3 rounded relative" role="alert">Licença adicionada com sucesso! Código: <strong>' . htmlspecialchars($codigo_licenca) . '</strong></div>';
                }
            } catch (PDOException $e) {
                if ($e->errorInfo[1] == 1062) { 
                     $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Erro: Já existe uma licença com este código. Tente gerar novamente ou verifique os dados.</div>';
                } else {
                     $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Erro ao adicionar licença: ' . $e->getMessage() . '</div>';
                }
            }
        }
    } elseif ($acao_atual === 'editar') {
        $produto_id = trim($_POST['produto_id'] ?? '');
        $cliente_id = trim($_POST['cliente_id'] ?? '');
        $codigo_licenca = trim($_POST['codigo_licenca'] ?? '');
        $tipo_licenca_post = trim($_POST['tipo_licenca'] ?? '');
        $data_inicio_validade = !empty($_POST['data_inicio_validade']) ? trim($_POST['data_inicio_validade']) : null;
        $data_termino_validade = !empty($_POST['data_termino_validade']) ? trim($_POST['data_termino_validade']) : null;
        $status_licenca_post = trim($_POST['status_licenca'] ?? 'Pendente Ativação');
        $status_assinatura_post = trim($_POST['status_assinatura'] ?? 'ativa');
        $vitalicia = isset($_POST['vitalicia']) ? 1 : 0;
        $versao_software = trim($_POST['versao_software_associada'] ?? '') ?: null;
        $numero_usuarios = isset($_POST['numero_usuarios']) && $_POST['numero_usuarios'] !== '' ? (int)$_POST['numero_usuarios'] : null;
        $numero_ativacoes_permitidas = !empty($_POST['numero_ativacoes_permitidas']) ? (int)$_POST['numero_ativacoes_permitidas'] : 1;
        $limite_processos_demo = isset($_POST['limite_processos_demo']) && $_POST['limite_processos_demo'] !== '' ? (int)$_POST['limite_processos_demo'] : null;
        $observacoes = trim($_POST['observacoes'] ?? '');
        $api_permite_reutilizacao_slot = isset($_POST['api_permite_reutilizacao_slot']) ? 1 : 0;
        $modo_lic_raw = trim($_POST['modo_controle_licenca'] ?? '');
        $modo_controle_licenca_db = $modo_lic_raw === '' ? null : normalize_modo_controle_licenca($modo_lic_raw);
        $modulos_quantidade = [];
        if (!empty($_POST['modulos_quantidade_json'])) {
            $dec = json_decode($_POST['modulos_quantidade_json'], true);
            if (is_array($dec)) $modulos_quantidade = $dec;
        }
        if (empty($modulos_quantidade) && isset($_POST['modulos_quantidade']) && is_array($_POST['modulos_quantidade'])) {
            $modulos_quantidade = $_POST['modulos_quantidade'];
        }
        $modulos_volume_quota = [];
        if (!empty($_POST['modulos_volume_json'])) {
            $decv = json_decode($_POST['modulos_volume_json'], true);
            if (is_array($decv)) {
                foreach ($decv as $k => $v) {
                    $modulos_volume_quota[(int) $k] = max(0, (int) $v);
                }
            }
        }
        if (empty($modulos_volume_quota) && isset($_POST['modulos_volume_quota']) && is_array($_POST['modulos_volume_quota'])) {
            foreach ($_POST['modulos_volume_quota'] as $mid => $v) {
                $modulos_volume_quota[(int) $mid] = max(0, (int) $v);
            }
        }
        $id_licenca = $_POST['id_licenca'] ?? null;

        if (empty($produto_id) || empty($cliente_id) || empty($tipo_licenca_post) || empty($id_licenca)) {
            $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Produto, Cliente, Tipo de Licença e ID são obrigatórios para edição.</div>';
        } else {
            try {
                $sql = "UPDATE licencas SET produto_id = :pid, cliente_id = :cid, modo_controle_licenca = :modo_lic, codigo_licenca = :cod, tipo_licenca = :tipo, 
                        data_inicio_validade = :inicio, data_termino_validade = :fim, status_licenca = :status, 
                        status_assinatura = :status_assin, vitalicia = :vitalicia, versao_software_associada = :versao,
                        numero_usuarios = :nuser, numero_ativacoes_permitidas = :nativ, limite_processos_demo = :limite_demo,
                        observacoes = :obs, api_permite_reutilizacao_slot = :api_reuso, data_atualizacao = CURRENT_TIMESTAMP 
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'pid' => $produto_id, 'cid' => $cliente_id, 'modo_lic' => $modo_controle_licenca_db, 'cod' => $codigo_licenca, 'tipo' => $tipo_licenca_post,
                    'inicio' => $data_inicio_validade, 'fim' => $data_termino_validade, 'status' => $status_licenca_post,
                    'status_assin' => $status_assinatura_post, 'vitalicia' => $vitalicia, 'versao' => $versao_software,
                    'nuser' => $numero_usuarios, 'nativ' => $numero_ativacoes_permitidas, 'limite_demo' => $limite_processos_demo,
                    'obs' => $observacoes, 'api_reuso' => $api_permite_reutilizacao_slot, 'id' => $id_licenca
                ]);
                $pdo->prepare("DELETE FROM licenca_modulos WHERE licenca_id = ?")->execute([$id_licenca]);
                $ins_mod = $pdo->prepare('INSERT INTO licenca_modulos (licenca_id, modulo_id, quantidade, volume_quota) VALUES (?, ?, ?, ?)');
                foreach ($modulos_quantidade as $mod_id => $qty) {
                    $mod_id = (int) $mod_id;
                    $qty = (int) $qty;
                    $vq = (int) ($modulos_volume_quota[$mod_id] ?? 0);
                    if ($mod_id > 0 && $qty >= 1) {
                        $ins_mod->execute([$id_licenca, $mod_id, $qty, $vq]);
                    }
                }
                if ($stmt->rowCount() > 0) {
                     registrar_log_admin(
                        $pdo,
                        "Edição de Licença",
                        "Licenca",
                        $id_licenca,
                        [
                            'dados_novos' => [
                                'codigo_licenca' => $codigo_licenca, 'produto_id' => $produto_id, 'cliente_id' => $cliente_id,
                                'tipo_licenca' => $tipo_licenca_post, 'status' => $status_licenca_post,
                                'data_inicio' => $data_inicio_validade, 'data_fim' => $data_termino_validade, 'api_reuso' => $api_permite_reutilizacao_slot,
                                'num_usuarios' => $numero_usuarios, 'num_ativacoes' => $numero_ativacoes_permitidas
                            ]
                        ]
                    );
                    $mensagem_feedback = '<div class="bg-green-500 bg-opacity-20 text-green-300 border border-green-700 px-4 py-3 rounded relative" role="alert">Licença atualizada com sucesso!</div>';
                } else {
                    $mensagem_feedback = '<div class="bg-yellow-500 bg-opacity-20 text-yellow-300 border border-yellow-700 px-4 py-3 rounded relative" role="alert">Nenhuma alteração detectada na licença.</div>';
                }
            } catch (PDOException $e) {
                 if ($e->errorInfo[1] == 1062) {
                     $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Erro: Já existe uma licença com este código.</div>';
                } else {
                    $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Erro ao atualizar licença: ' . $e->getMessage() . '</div>';
                }
            }
        }
    } elseif ($acao_atual === 'adicionar_lote') {
            $produto_id_lote = trim($_POST['produto_id_lote'] ?? '');
            $cliente_id_lote = trim($_POST['cliente_id_lote'] ?? '');
            $tipo_licenca_lote = trim($_POST['tipo_licenca_lote'] ?? '');
            $quantidade_lote = filter_input(INPUT_POST, 'quantidade_lote', FILTER_VALIDATE_INT);
            $data_inicio_lote = !empty($_POST['data_inicio_validade_lote']) ? trim($_POST['data_inicio_validade_lote']) : null;
            $data_termino_lote = !empty($_POST['data_termino_validade_lote']) ? trim($_POST['data_termino_validade_lote']) : null;
            $status_lote = trim($_POST['status_licenca_lote'] ?? 'Pendente Ativação');
            $num_usuarios_lote = !empty($_POST['numero_usuarios_lote']) ? (int)$_POST['numero_usuarios_lote'] : null;
            $api_permite_reutilizacao_slot_lote = isset($_POST['api_permite_reutilizacao_slot_lote']) ? 1 : 0;
            $num_ativacoes_lote = !empty($_POST['numero_ativacoes_permitidas_lote']) ? (int)$_POST['numero_ativacoes_permitidas_lote'] : 1;
            $obs_lote = trim($_POST['observacoes_lote'] ?? '');
            $modulos_quantidade_lote = isset($_POST['modulos_quantidade_lote']) && is_array($_POST['modulos_quantidade_lote']) ? $_POST['modulos_quantidade_lote'] : [];
            $modulos_volume_lote = [];
            if (!empty($_POST['modulos_volume_lote_json'])) {
                $decvl = json_decode($_POST['modulos_volume_lote_json'], true);
                if (is_array($decvl)) {
                    foreach ($decvl as $k => $v) {
                        $modulos_volume_lote[(int) $k] = max(0, (int) $v);
                    }
                }
            }
            if (empty($modulos_volume_lote) && isset($_POST['modulos_volume_quota_lote']) && is_array($_POST['modulos_volume_quota_lote'])) {
                foreach ($_POST['modulos_volume_quota_lote'] as $mid => $v) {
                    $modulos_volume_lote[(int) $mid] = max(0, (int) $v);
                }
            }

            if (empty($produto_id_lote) || empty($cliente_id_lote) || empty($tipo_licenca_lote) || $quantidade_lote === false || $quantidade_lote <= 0) {
                $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Para geração em lote, Produto, Cliente, Tipo de Licença e Quantidade (maior que zero) são obrigatórios.</div>';
            } else {
                try {
                    $pdo->beginTransaction();
                    $sql_lote = "INSERT INTO licencas (produto_id, cliente_id, codigo_licenca, tipo_licenca, data_inicio_validade, 
                                                data_termino_validade, status_licenca, status_assinatura, vitalicia, numero_usuarios, numero_ativacoes_permitidas, observacoes, api_permite_reutilizacao_slot) 
                                VALUES (:pid, :cid, :cod, :tipo, :inicio, :fim, :status, 'ativa', 0, :nuser, :nativ, :obs, :api_reuso)";
                    $stmt_lote = $pdo->prepare($sql_lote);
                    $licencas_criadas_count = 0;

                    for ($i = 0; $i < $quantidade_lote; $i++) {
                        $codigo_licenca_lote = gerarCodigoLicenca($produto_id_lote, $cliente_id_lote, $i . uniqid());
                        $stmt_lote->execute([
                            'pid' => $produto_id_lote, 'cid' => $cliente_id_lote, 'cod' => $codigo_licenca_lote, 
                            'tipo' => $tipo_licenca_lote, 'inicio' => $data_inicio_lote, 'fim' => $data_termino_lote, 
                            'status' => $status_lote, 'nuser' => $num_usuarios_lote, 'nativ' => $num_ativacoes_lote, 'obs' => $obs_lote,
                            'api_reuso' => $api_permite_reutilizacao_slot_lote
                        ]);
                        if ($stmt_lote->rowCount() > 0) {
                            $id_lic_lote = $pdo->lastInsertId();
                            $ins_mod_lote = $pdo->prepare('INSERT INTO licenca_modulos (licenca_id, modulo_id, quantidade, volume_quota) VALUES (?, ?, ?, ?)');
                            foreach ($modulos_quantidade_lote as $mod_id => $qty) {
                                $mod_id = (int) $mod_id;
                                $qty = (int) $qty;
                                $vq = (int) ($modulos_volume_lote[$mod_id] ?? 0);
                                if ($mod_id > 0 && $qty >= 1) {
                                    $ins_mod_lote->execute([$id_lic_lote, $mod_id, $qty, $vq]);
                                }
                            }
                            $licencas_criadas_count++;
                        }
                    }
                    $pdo->commit();
                    if ($licencas_criadas_count > 0) {
                        registrar_log_admin(
                            $pdo, "Criação de Licenças em Lote", "Licenca", null,
                            ['quantidade' => $licencas_criadas_count, 'produto_id' => $produto_id_lote, 'cliente_id' => $cliente_id_lote, 'tipo_licenca' => $tipo_licenca_lote, 'api_reuso' => $api_permite_reutilizacao_slot_lote]
                        );
                        $mensagem_feedback = '<div class="bg-green-500 bg-opacity-20 text-green-300 border border-green-700 px-4 py-3 rounded relative" role="alert">' . $licencas_criadas_count . ' licença(s) adicionada(s) em lote com sucesso!</div>';
                    } else {
                        $mensagem_feedback = '<div class="bg-yellow-500 bg-opacity-20 text-yellow-300 border border-yellow-700 px-4 py-3 rounded relative" role="alert">Nenhuma licença foi criada no lote. Verifique os dados.</div>';
                    }
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Erro ao adicionar licenças em lote: ' . $e->getMessage() . '</div>';
                }
            }
    }
    }
}

// Excluir Licença (POST a partir do modal; GET mantido para compatibilidade)
$excluir_via_post = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'excluir' && !empty($_POST['id_licenca']);
$excluir_via_get = $_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id']);
if ($excluir_via_post || $excluir_via_get) {
    $id_licenca_excluir = $excluir_via_post ? (int)$_POST['id_licenca'] : (int)$_GET['id'];
    if (!csrf_validate()) {
        $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Token de segurança inválido. Recarregue a página e tente novamente.</div>';
    } else {
        try {
            $stmt_dados_licenca = $pdo->prepare("SELECT codigo_licenca, produto_id, cliente_id FROM licencas WHERE id = :id");
            $stmt_dados_licenca->execute(['id' => $id_licenca_excluir]);
            $dados_licenca_excluida = $stmt_dados_licenca->fetch(PDO::FETCH_ASSOC);

            $pdo->prepare("DELETE FROM licenca_modulos WHERE licenca_id = ?")->execute([$id_licenca_excluir]);
            $stmt = $pdo->prepare("DELETE FROM licencas WHERE id = :id");
            $stmt->execute(['id' => $id_licenca_excluir]);

            if ($stmt->rowCount() > 0) {
                registrar_log_admin(
                    $pdo,
                    "Exclusão de Licença",
                    "Licenca",
                    $id_licenca_excluir,
                    [
                        'codigo_licenca_excluida' => $dados_licenca_excluida['codigo_licenca'] ?? 'N/A',
                        'produto_id_excluido' => $dados_licenca_excluida['produto_id'] ?? 'N/A',
                        'cliente_id_excluido' => $dados_licenca_excluida['cliente_id'] ?? 'N/A'
                    ]
                );
                $mensagem_feedback = '<div class="bg-green-500 bg-opacity-20 text-green-300 border border-green-700 px-4 py-3 rounded relative" role="alert">Licença excluída com sucesso!</div>';
            } else {
                $mensagem_feedback = '<div class="bg-yellow-500 bg-opacity-20 text-yellow-300 border border-yellow-700 px-4 py-3 rounded relative" role="alert">Licença não encontrada para exclusão.</div>';
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'FOREIGN KEY constraint fails') !== false && strpos($e->getMessage(), 'Ativacoes') !== false) {
                $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Erro ao excluir licença: Esta licença possui ativações registradas e não pode ser excluída. Considere desativá-la.</div>';
            } else {
                $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Erro ao excluir licença: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
    if ($excluir_via_post) {
        $_SESSION['licenca_feedback'] = $mensagem_feedback;
        header('Location: licencas.php');
        exit;
    }
}

// Preparar para Edição (para abrir o modal preenchido)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'editar' && isset($_GET['id'])) {
    $id_licenca_editar = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM licencas WHERE id = :id");
    $stmt->execute(['id' => $id_licenca_editar]);
    $licenca_para_editar = $stmt->fetch();
    if ($licenca_para_editar) {
        $edit_mode = true;
    } else {
        $mensagem_feedback = '<div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded relative" role="alert">Licença não encontrada para edição.</div>';
        $edit_mode = false; 
    }
}

// Buscar todas as licenças para listar
$base_sql_licencas = "SELECT l.*, p.nome as nome_produto, cl.nome_cliente as nome_contato, 
                 DATE_FORMAT(l.data_criacao, '%d/%m/%Y %H:%i') as data_criacao_fmt,
                 DATE_FORMAT(l.data_inicio_validade, '%d/%m/%Y') as data_inicio_validade_fmt,
                 DATE_FORMAT(l.data_termino_validade, '%d/%m/%Y') as data_termino_validade_fmt,
                 DATE_FORMAT(l.ultimo_heartbeat, '%d/%m/%Y %H:%i') as ultimo_heartbeat_fmt,
                 l.api_permite_reutilizacao_slot
                 FROM licencas l
                 JOIN produtos p ON l.produto_id = p.id
                 JOIN clientes cl ON l.cliente_id = cl.id";

$where_clauses = [];
$params_filter = [];

if (!empty($filtro_codigo)) {
    $where_clauses[] = "l.codigo_licenca LIKE :codigo_licenca";
    $params_filter['codigo_licenca'] = "%" . $filtro_codigo . "%";
}
if (!empty($filtro_produto_id)) {
    $where_clauses[] = "l.produto_id = :produto_id";
    $params_filter['produto_id'] = $filtro_produto_id;
}
if (!empty($filtro_cliente_id)) {
    $where_clauses[] = "l.cliente_id = :cliente_id";
    $params_filter['cliente_id'] = $filtro_cliente_id;
}
if (!empty($filtro_status)) {
    $where_clauses[] = "l.status_licenca = :status_licenca";
    $params_filter['status_licenca'] = $filtro_status;
}
if (!empty($filtro_tipo)) {
    $where_clauses[] = "l.tipo_licenca = :filtro_tipo";
    $params_filter['filtro_tipo'] = $filtro_tipo;
}
if (!empty($filtro_status_assinatura)) {
    $where_clauses[] = "l.status_assinatura = :filtro_status_assinatura";
    $params_filter['filtro_status_assinatura'] = $filtro_status_assinatura;
}

$sql_licencas = $base_sql_licencas;
if (!empty($where_clauses)) {
    $sql_licencas .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql_licencas_sem_limit = $sql_licencas; // Guardar para contagem

$page_title = 'Gerenciamento de Licenças';
require_once __DIR__ . '/../includes/admin_header.php'; 

// Contar total de registros com os filtros aplicados para paginação
$sql_count_base = "SELECT COUNT(l.id) 
                 FROM licencas l
                 JOIN produtos p ON l.produto_id = p.id
                 JOIN clientes cl ON l.cliente_id = cl.id";
$sql_total_registros = $sql_count_base;
if (!empty($where_clauses)) {
    $sql_total_registros .= " WHERE " . implode(" AND ", $where_clauses);
}
$stmt_total = $pdo->prepare($sql_total_registros);
$stmt_total->execute($params_filter);
$total_registros = $stmt_total->fetchColumn();
$total_paginas = ceil($total_registros / $limite_por_pagina);

// Modificar a consulta principal para incluir LIMIT e OFFSET
$sql_licencas_paginada = $sql_licencas_sem_limit . " ORDER BY l.data_criacao DESC LIMIT :limit OFFSET :offset";
$stmt_licencas_paginada = $pdo->prepare($sql_licencas_paginada);

// Bind dos parâmetros de filtro
foreach ($params_filter as $key => $value) {
    $stmt_licencas_paginada->bindValue($key, $value);
}
$stmt_licencas_paginada->bindValue(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_licencas_paginada->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt_licencas_paginada->execute();
$licencas = $stmt_licencas_paginada->fetchAll();

require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Licenças -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">


    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                 <div class="mb-4 p-4 rounded-md <?php echo strpos($mensagem_feedback, 'sucesso') !== false ? 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700' : (strpos($mensagem_feedback, 'Nenhuma alteração') !== false ? 'bg-yellow-500 bg-opacity-20 text-yellow-300 border border-yellow-700' : 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'); ?>" role="alert">
                    <?php echo $mensagem_feedback; ?>
                </div>
            <?php endif; ?>

            <style>
            /* Grid de módulos do produto (entitlement) - igual ao exemplo */
            .modulos-grid-table { border-collapse: collapse; width: 100%; background: rgba(31, 41, 55, 0.5); border: 1px solid rgb(75, 85, 99); border-radius: 6px; overflow: hidden; }
            .modulos-grid-table thead { background: rgb(55, 65, 81); }
            .modulos-grid-table thead th { text-align: left; font-weight: 700; color: rgb(229, 231, 235); padding: 10px 12px; border-bottom: 1px solid rgb(75, 85, 99); }
            .modulos-grid-table tbody tr { border-bottom: 1px solid rgb(75, 85, 99); }
            .modulos-grid-table tbody tr:last-child { border-bottom: none; }
            .modulos-grid-table tbody td { padding: 10px 12px; color: rgb(209, 213, 219); vertical-align: middle; }
            .modulos-grid-table .modulo-qty, .modulos-grid-table .modulo-vol { width: 5rem; min-width: 4rem; }
            </style>
            <!-- Modal para Adicionar/Editar Licença -->
            <div id="licenseModalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
            <div id="licenseModal" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
                <div class="bg-primary-light glass w-full max-w-4xl rounded-lg shadow-xl max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center p-6 border-b border-gray-700">
                        <h3 id="licenseModalTitle" class="text-xl font-bold text-white"><?php echo $edit_mode ? 'Editar Licença' : 'Adicionar Nova Licença'; ?></h3>
                        <button id="closeLicenseModal" type="button" class="text-gray-400 hover:text-white text-2xl">&times;</button>
                    </div>
                    <form id="licenseForm" action="licencas.php" method="POST" class="p-6 overflow-y-auto modal-body-scrollable flex-grow">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="acao" id="formAcaoLicense" value="<?php echo $edit_mode ? 'editar' : 'adicionar'; ?>">
                        <input type="hidden" name="modulos_quantidade_json" id="modulos_quantidade_json" value="">
                        <input type="hidden" name="modulos_volume_json" id="modulos_volume_json" value="">
                        <?php if ($edit_mode && $licenca_para_editar): ?>
                            <input type="hidden" name="id_licenca" id="formIdLicense" value="<?php echo htmlspecialchars($licenca_para_editar['id']); ?>">
                        <?php else: ?>
                            <input type="hidden" name="id_licenca" id="formIdLicense" value="">
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-gray-400 mb-2" for="produto_id_lic_modal">Produto <span class="text-accent-red">*</span></label>
                                <select id="produto_id_lic_modal" name="produto_id" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" required>
                                    <option value="">Selecione um Produto</option>
                                    <?php foreach ($produtos_disponiveis as $produto): ?>
                                        <option value="<?php echo $produto['id']; ?>" <?php echo (isset($licenca_para_editar['produto_id']) && $licenca_para_editar['produto_id'] == $produto['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($produto['nome'] . ($produto['versao'] ? ' - v' . $produto['versao'] : '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="cliente_id_lic_modal">Cliente <span class="text-accent-red">*</span></label>
                                <select id="cliente_id_lic_modal" name="cliente_id" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" required>
                                    <option value="">Selecione um Cliente</option>
                                    <?php foreach ($clientes_disponiveis as $cliente): ?>
                                        <option value="<?php echo $cliente['id']; ?>" <?php echo (isset($licenca_para_editar['cliente_id']) && $licenca_para_editar['cliente_id'] == $cliente['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cliente['nome_contato'] . ($cliente['nome_empresa'] ? ' (' . $cliente['nome_empresa'] . ')' : '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="codigo_licenca_lic_modal">
                                    Código da Licença <?php echo $edit_mode ? '' : '(auto)'; ?>
                                </label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none <?php echo $edit_mode ? 'bg-gray-700 cursor-not-allowed' : ''; ?>" id="codigo_licenca_lic_modal" name="codigo_licenca" type="text" value="<?php echo htmlspecialchars($licenca_para_editar['codigo_licenca'] ?? ''); ?>" <?php echo $edit_mode ? 'readonly' : ''; ?>>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="tipo_licenca_lic_modal">Tipo de Licença <span class="text-accent-red">*</span></label>
                                <select id="tipo_licenca_lic_modal" name="tipo_licenca" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" required>
                                    <?php foreach ($tipos_licenca as $t): $val = is_array($t) ? $t['nome'] : $t; ?>
                                        <option value="<?php echo htmlspecialchars($val); ?>" <?php echo (isset($licenca_para_editar['tipo_licenca']) && $licenca_para_editar['tipo_licenca'] == $val) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($val); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="modo_controle_licenca_lic_modal">Modo de controlo (API)</label>
                                <select id="modo_controle_licenca_lic_modal" name="modo_controle_licenca" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none">
                                    <?php $ml_sel = $licenca_para_editar['modo_controle_licenca'] ?? ''; ?>
                                    <option value="" <?php echo $ml_sel === '' || $ml_sel === null ? 'selected' : ''; ?>>Herda do produto</option>
                                    <option value="station" <?php echo $ml_sel === 'station' ? 'selected' : ''; ?>>Station</option>
                                    <option value="system" <?php echo $ml_sel === 'system' ? 'selected' : ''; ?>>System</option>
                                    <option value="volume" <?php echo $ml_sel === 'volume' ? 'selected' : ''; ?>>Volume</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="data_inicio_validade_lic_modal">Início da Validade</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="data_inicio_validade_lic_modal" name="data_inicio_validade" type="date" value="<?php echo htmlspecialchars($licenca_para_editar['data_inicio_validade'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="data_termino_validade_lic_modal">Término da Validade</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="data_termino_validade_lic_modal" name="data_termino_validade" type="date" value="<?php echo htmlspecialchars($licenca_para_editar['data_termino_validade'] ?? ''); ?>" placeholder="Vitalícia: deixar vazio">
                            </div>
                            <div>
                                <label class="flex items-center text-gray-300 mt-6">
                                    <input type="checkbox" id="vitalicia_lic_modal" name="vitalicia" value="1" class="form-checkbox h-5 w-5 text-accent-yellow rounded" <?php echo !empty($licenca_para_editar['vitalicia']) ? 'checked' : ''; ?>>
                                    <span class="ml-2">Vitalícia (sem data de expiração)</span>
                                </label>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="versao_software_lic_modal">Versão software (vitalícia)</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="versao_software_lic_modal" name="versao_software_associada" type="text" placeholder="ex.: 1.x" value="<?php echo htmlspecialchars($licenca_para_editar['versao_software_associada'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="status_licenca_form_lic_modal">Status da Licença</label>
                                <select id="status_licenca_form_lic_modal" name="status_licenca" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none">
                                    <?php foreach ($status_licenca_form as $status): ?>
                                        <option value="<?php echo $status; ?>" <?php echo (isset($licenca_para_editar['status_licenca']) && $licenca_para_editar['status_licenca'] == $status) ? 'selected' : ($status == 'Pendente Ativação' && !$edit_mode ? 'selected' : ''); ?>>
                                            <?php echo htmlspecialchars($status); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="status_assinatura_lic_modal">Status assinatura</label>
                                <select id="status_assinatura_lic_modal" name="status_assinatura" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none">
                                    <?php foreach ($status_assinatura_options as $k => $v): ?>
                                        <option value="<?php echo htmlspecialchars($k); ?>" <?php echo (isset($licenca_para_editar['status_assinatura']) && $licenca_para_editar['status_assinatura'] === $k) ? 'selected' : ($k === 'ativa' && !$edit_mode ? 'selected' : ''); ?>><?php echo htmlspecialchars($v); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="numero_usuarios_lic_modal">Nº de Usuários (limite)</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="numero_usuarios_lic_modal" name="numero_usuarios" type="number" min="0" value="<?php echo htmlspecialchars($licenca_para_editar['numero_usuarios'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="numero_ativacoes_permitidas_lic_modal">Nº Ativações/Instâncias</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="numero_ativacoes_permitidas_lic_modal" name="numero_ativacoes_permitidas" type="number" min="1" value="<?php echo htmlspecialchars($licenca_para_editar['numero_ativacoes_permitidas'] ?? '1'); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="limite_processos_demo_lic_modal">Limite processos (demo)</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="limite_processos_demo_lic_modal" name="limite_processos_demo" type="number" min="0" value="<?php echo htmlspecialchars($licenca_para_editar['limite_processos_demo'] ?? ''); ?>">
                            </div>
                            <?php
                            $modulos_licenca_quantidade = [];
                            $modulos_licenca_volume_prefill = [];
                            if ($edit_mode && !empty($licenca_para_editar['id'])) {
                                try {
                                    $st = $pdo->prepare('SELECT modulo_id, COALESCE(quantidade, 1) AS quantidade, COALESCE(volume_quota, 0) AS volume_quota FROM licenca_modulos WHERE licenca_id = ?');
                                    $st->execute([$licenca_para_editar['id']]);
                                    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                                        $modulos_licenca_quantidade[(int) $row['modulo_id']] = (int) $row['quantidade'];
                                        $modulos_licenca_volume_prefill[(int) $row['modulo_id']] = (int) $row['volume_quota'];
                                    }
                                } catch (PDOException $e) { }
                            }
                            $modulos_produto_edit = [];
                            $mostrar_grid_edit = false;
                            if ($edit_mode && !empty($licenca_para_editar['produto_id'])) {
                                try {
                                    $pid = (int)$licenca_para_editar['produto_id'];
                                    $st = $pdo->prepare("SELECT m.id, m.codigo, m.nome FROM produto_modulos pm JOIN modulos m ON m.id = pm.modulo_id AND m.ativo = 1 WHERE pm.produto_id = :pid ORDER BY m.nome");
                                    $st->execute(['pid' => $pid]);
                                    $modulos_produto_edit = $st->fetchAll(PDO::FETCH_ASSOC);
                                    if (empty($modulos_produto_edit)) {
                                        $r = $pdo->query("SELECT id, codigo, nome FROM modulos WHERE ativo = 1 ORDER BY nome");
                                        $modulos_produto_edit = $r ? $r->fetchAll(PDO::FETCH_ASSOC) : [];
                                    }
                                    $mostrar_grid_edit = count($modulos_produto_edit) > 0;
                                } catch (PDOException $e) { }
                            }
                            ?>
                            <div class="lg:col-span-3">
                                <label class="block text-gray-400 mb-2">Módulos do produto (entitlement)</label>
                                <p class="text-gray-500 text-sm mb-2">Selecione o produto para carregar os módulos disponíveis. Marque os que deseja incluir na licença, a <strong class="text-gray-300">quantidade</strong> (entitlement) e, em modo volume, a coluna <strong class="text-gray-300">Volume</strong> (quota modelo por módulo, também usada ao criar período em Detalhes da licença). <a href="produtos.php" class="text-yellow-500 hover:text-yellow-400" target="_blank" rel="noopener">Cadastrar módulos por produto</a> (abre em nova aba)</p>
                                <div id="licencaModulosContainer" class="border border-gray-600 rounded-lg p-3 min-h-[80px] bg-gray-800/50">
                                    <?php
                                    $placeholder_text = 'Selecione um produto acima para carregar os módulos.';
                                    if (!$mostrar_grid_edit && $edit_mode && !empty($licenca_para_editar['produto_id']) && empty($modulos_produto_edit)) {
                                        $placeholder_text = 'Nenhum módulo disponível para este produto. Associe módulos ao produto em Produtos > Editar.';
                                    }
                                    ?>
                                    <div id="licencaModulosPlaceholderWrap" class="<?php echo $mostrar_grid_edit ? 'hidden' : ''; ?>">
                                        <p class="text-gray-500 text-sm" id="licencaModulosPlaceholder"><?php echo htmlspecialchars($placeholder_text); ?></p>
                                        <p class="text-sm mt-2"><button type="button" id="licencaModulosBtnCarregar" class="bg-gray-600 hover:bg-gray-500 text-white px-3 py-1.5 rounded no-underline border border-gray-500 focus:outline-none focus:ring-2 focus:ring-yellow-500">Carregar módulos do produto selecionado</button></p>
                                    </div>
                                    <div id="licencaModulosGrid" class="<?php echo $mostrar_grid_edit ? '' : 'hidden'; ?> overflow-x-auto rounded-lg border border-gray-600">
                                        <table class="modulos-grid-table w-full text-sm">
                                            <thead><tr><th>Módulo</th><th class="w-28">Incluir</th><th class="w-28">Quantidade</th><th class="w-28">Volume</th></tr></thead>
                                            <tbody id="licencaModulosGridBody">
                                            <?php
                                            if ($mostrar_grid_edit) {
                                                foreach ($modulos_produto_edit as $m) {
                                                    $qty = isset($modulos_licenca_quantidade[$m['id']]) ? (int)$modulos_licenca_quantidade[$m['id']] : 0;
                                                    $vol = isset($modulos_licenca_volume_prefill[$m['id']]) ? (int)$modulos_licenca_volume_prefill[$m['id']] : 0;
                                                    $checked = $qty >= 1 ? ' checked' : '';
                                                    $nome_esc = htmlspecialchars($m['nome']);
                                                    echo "<tr><td>{$nome_esc}</td><td><label class=\"flex items-center gap-2\"><input type=\"checkbox\" class=\"modulo-incluir form-checkbox h-4 w-4 text-accent-yellow rounded\" data-modulo-id=\"{$m['id']}\"{$checked}><span>Incluir</span></label></td><td><input type=\"number\" min=\"0\" value=\"" . (int)$qty . "\" name=\"modulos_quantidade[{$m['id']}]\" class=\"modulo-qty input-field glass-light px-2 py-1.5 rounded text-sm\" data-modulo-id=\"{$m['id']}\"></td><td><input type=\"number\" min=\"0\" value=\"" . (int)$vol . "\" name=\"modulos_volume_quota[{$m['id']}]\" class=\"modulo-vol input-field glass-light px-2 py-1.5 rounded text-sm\" data-modulo-id=\"{$m['id']}\" title=\"Quota volume (modo volume)\"></td></tr>";
                                                }
                                            }
                                            ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <script>
                            window.licencaModulosPreload = <?php echo json_encode($modulos_licenca_quantidade); ?>;
                            window.licencaModulosVolumePreload = <?php echo json_encode($modulos_licenca_volume_prefill); ?>;
                            window.licencaProdutoIdPreload = <?php echo json_encode($edit_mode && isset($licenca_para_editar['produto_id']) ? (int)$licenca_para_editar['produto_id'] : 0); ?>;
                            </script>
                             <div class="lg:col-span-3">
                                <label class="block text-gray-400 mb-2" for="observacoes_lic_modal">Observações</label>
                                <textarea class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="observacoes_lic_modal" name="observacoes" placeholder="Detalhes adicionais, termos específicos, etc."><?php echo htmlspecialchars($licenca_para_editar['observacoes'] ?? ''); ?></textarea>
                            </div>
                            <div class="lg:col-span-3">
                                <label class="flex items-center text-gray-300">
                                    <input type="checkbox" id="api_permite_reutilizacao_slot_modal" name="api_permite_reutilizacao_slot" value="1" class="form-checkbox h-5 w-5 text-accent-yellow rounded focus:ring-accent-yellow focus:ring-opacity-50" 
                                        <?php echo (isset($licenca_para_editar['api_permite_reutilizacao_slot']) && $licenca_para_editar['api_permite_reutilizacao_slot'] || !isset($licenca_para_editar['api_permite_reutilizacao_slot']) && !$edit_mode) ? 'checked' : ''; ?>>
                                    <span class="ml-2">Permitir reutilização de slot via API</span>
                                </label>
                            </div>
                        </div>
                        <div class="mt-6 pt-6 border-t border-gray-700 flex items-center justify-end space-x-3">
                            <button type="button" id="cancelLicenseModal" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">
                                Cancelar
                            </button>
                            <button id="submitLicenseFormButton" class="bg-gradient-to-r from-accent-yellow to-accent-orange text-primary-dark px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-plus-circle'; ?> mr-2"></i>
                                <?php echo $edit_mode ? 'Atualizar Licença' : 'Adicionar Licença'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal para Adicionar Licenças em Lote -->
            <div id="batchLicenseModalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
            <div id="batchLicenseModal" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
                <div class="bg-primary-light glass w-full max-w-3xl rounded-lg shadow-xl max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center p-6 border-b border-gray-700">
                        <h3 id="batchLicenseModalTitle" class="text-xl font-bold text-white">Gerar Licenças em Lote</h3>
                        <button id="closeBatchLicenseModal" type="button" class="text-gray-400 hover:text-white text-2xl">&times;</button>
                    </div>
                    <form id="batchLicenseForm" action="licencas.php" method="POST" class="p-6 overflow-y-auto modal-body-scrollable flex-grow">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="acao" value="adicionar_lote">
                        <input type="hidden" name="modulos_volume_lote_json" id="modulos_volume_lote_json" value="">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-gray-400 mb-2" for="produto_id_lote_modal">Produto <span class="text-accent-red">*</span></label>
                                <select id="produto_id_lote_modal" name="produto_id_lote" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" required>
                                    <option value="">Selecione um Produto</option>
                                    <?php foreach ($produtos_disponiveis as $produto): ?>
                                        <option value="<?php echo $produto['id']; ?>"><?php echo htmlspecialchars($produto['nome'] . ($produto['versao'] ? ' - v' . $produto['versao'] : '')); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="cliente_id_lote_modal">Cliente <span class="text-accent-red">*</span></label>
                                <select id="cliente_id_lote_modal" name="cliente_id_lote" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" required>
                                    <option value="">Selecione um Cliente</option>
                                    <?php foreach ($clientes_disponiveis as $cliente): ?>
                                        <option value="<?php echo $cliente['id']; ?>"><?php echo htmlspecialchars($cliente['nome_contato'] . ($cliente['nome_empresa'] ? ' (' . $cliente['nome_empresa'] . ')' : '')); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="quantidade_lote_modal">Quantidade <span class="text-accent-red">*</span></label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="quantidade_lote_modal" name="quantidade_lote" type="number" min="1" value="10" required>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="tipo_licenca_lote_modal">Tipo de Licença <span class="text-accent-red">*</span></label>
                                <select id="tipo_licenca_lote_modal" name="tipo_licenca_lote" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" required>
                                    <?php foreach ($tipos_licenca as $t): $val = is_array($t) ? $t['nome'] : $t; ?><option value="<?php echo htmlspecialchars($val); ?>"><?php echo htmlspecialchars($val); ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="data_inicio_validade_lote_modal">Início da Validade</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="data_inicio_validade_lote_modal" name="data_inicio_validade_lote" type="date">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="data_termino_validade_lote_modal">Término da Validade</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="data_termino_validade_lote_modal" name="data_termino_validade_lote" type="date">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="status_licenca_lote_modal">Status Inicial</label>
                                <select id="status_licenca_lote_modal" name="status_licenca_lote" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none">
                                    <?php foreach ($status_licenca_form as $status): ?><option value="<?php echo $status; ?>" <?php echo ($status == 'Pendente Ativação') ? 'selected' : ''; ?>><?php echo htmlspecialchars($status); ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="numero_usuarios_lote_modal">Nº de Usuários</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="numero_usuarios_lote_modal" name="numero_usuarios_lote" type="number" min="1">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="numero_ativacoes_permitidas_lote_modal">Nº Ativações Permitidas</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="numero_ativacoes_permitidas_lote_modal" name="numero_ativacoes_permitidas_lote" type="number" min="1" value="1">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-gray-400 mb-2" for="observacoes_lote_modal">Observações (para todas)</label>
                                <textarea class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="observacoes_lote_modal" name="observacoes_lote" placeholder="Será aplicada a todas as licenças geradas neste lote."></textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-gray-400 mb-2">Módulos do produto (entitlement) <a href="produtos.php" class="text-sm text-yellow-500 hover:text-yellow-400 ml-2" target="_blank" rel="noopener">Cadastrar módulos por produto</a></label>
                                <p class="text-gray-500 text-sm mb-2">Selecione o produto para carregar os módulos disponíveis. Marque os que deseja incluir na licença, a quantidade e a coluna Volume quando aplicável (aplicado a todas as licenças do lote).</p>
                                <div id="batchModulosContainer" class="border border-gray-600 rounded-lg p-3 min-h-[80px] bg-gray-800/50">
                                    <p class="text-gray-500 text-sm" id="batchModulosPlaceholder">Selecione um produto acima para carregar os módulos.</p>
                                    <div id="batchModulosGrid" class="hidden overflow-x-auto rounded-lg border border-gray-600">
                                        <table class="modulos-grid-table w-full text-sm">
                                            <thead><tr><th>Módulo</th><th class="w-28">Incluir</th><th class="w-28">Quantidade</th><th class="w-28">Volume</th></tr></thead>
                                            <tbody id="batchModulosGridBody"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label class="flex items-center text-gray-300">
                                    <input type="checkbox" id="api_permite_reutilizacao_slot_lote_modal" name="api_permite_reutilizacao_slot_lote" value="1" class="form-checkbox h-5 w-5 text-accent-yellow rounded focus:ring-accent-yellow focus:ring-opacity-50" checked>
                                    <span class="ml-2">Permitir reutilização de slot via API (para todas no lote)</span>
                                </label>
                            </div>
                        </div>
                        <div class="mt-6 pt-6 border-t border-gray-700 flex items-center justify-end space-x-3">
                            <button type="button" id="cancelBatchLicenseModal" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">Cancelar</button>
                            <button id="submitBatchLicenseFormButton" class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                                <i class="fas fa-layer-group mr-2"></i> Gerar Lote de Licenças
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmação de exclusão de licença -->
            <div id="excluirLicencaModalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
            <div id="excluirLicencaModal" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
                <div class="bg-primary-light glass w-full max-w-md rounded-lg shadow-xl border border-gray-700">
                    <div class="p-6 border-b border-gray-700">
                        <h3 class="text-xl font-bold text-white">Excluir licença</h3>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-300 mb-2">Tem certeza que deseja excluir esta licença?</p>
                        <p class="text-gray-400 text-sm mb-4">Código: <strong id="excluirLicencaCodigo" class="text-white"></strong></p>
                        <p class="text-red-400 text-sm">Esta ação geralmente não é recomendada e pode ser irreversível.</p>
                    </div>
                    <form id="formExcluirLicenca" action="licencas.php" method="POST" class="p-6 pt-0 flex items-center justify-end gap-3 border-t border-gray-700">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="acao" value="excluir">
                        <input type="hidden" name="id_licenca" id="excluirLicencaId" value="">
                        <button type="button" id="cancelExcluirLicenca" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">Cancelar</button>
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-lg transition">
                            <i class="fas fa-trash-alt mr-2"></i>Excluir
                        </button>
                    </form>
                </div>
            </div>

            <!-- Modal para Detalhes da Licença com iFrame -->
            <div id="licenseDetailsModalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
            <div id="licenseDetailsModal" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
                <div class="bg-primary-light glass w-full max-w-6xl rounded-lg shadow-xl h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center p-4 border-b border-gray-700">
                        <h3 id="licenseDetailsModalTitle" class="text-xl font-bold text-white">Detalhes da Licença</h3>
                        <button id="closeLicenseDetailsModal" type="button" class="text-gray-400 hover:text-white text-2xl">&times;</button>
                    </div>
                    <div class="flex-grow p-2">
                        <iframe id="licenseDetailsFrame" src="about:blank" class="w-full h-full border-0 rounded-b-lg"></iframe>
                    </div>
                </div>
            </div>

            <!-- License Management Section -->
            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white"><i class="fas fa-key mr-2 text-yellow-500"></i> Gerenciamento de Licenças</h2>
                    <div class="flex space-x-3">
                        <button id="addLicenseButton" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                            <i class="fas fa-plus mr-2"></i> Nova Licença
                        </button>
                        <button id="addBatchLicenseButton" class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:opacity-90 transition">
                            <i class="fas fa-layer-group mr-2"></i> Gerar em Lote
                        </button>
                    </div>
                </div>

                <!-- Tabs (POST — sem query string) -->
                <div class="border-b border-gray-700 mb-6">
                    <div class="flex flex-wrap gap-x-8 gap-y-2 items-end">
                        <form method="post" action="licencas.php" class="inline">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="listagem_acao" value="tab_status">
                            <input type="hidden" name="tab_filtro_status" value="">
                            <button type="submit" class="pb-2 font-medium <?php echo empty($filtro_status) ? 'tab-active text-yellow-500' : 'text-gray-400 hover:text-yellow-500'; ?> transition bg-transparent border-0 cursor-pointer">Todas</button>
                        </form>
                        <form method="post" action="licencas.php" class="inline">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="listagem_acao" value="tab_status">
                            <input type="hidden" name="tab_filtro_status" value="Ativa">
                            <button type="submit" class="pb-2 font-medium <?php echo ($filtro_status === 'Ativa') ? 'tab-active text-yellow-500' : 'text-gray-400 hover:text-yellow-500'; ?> transition bg-transparent border-0 cursor-pointer">Ativas</button>
                        </form>
                        <form method="post" action="licencas.php" class="inline">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="listagem_acao" value="tab_status">
                            <input type="hidden" name="tab_filtro_status" value="Pendente Ativação">
                            <button type="submit" class="pb-2 font-medium <?php echo ($filtro_status === 'Pendente Ativação') ? 'tab-active text-yellow-500' : 'text-gray-400 hover:text-yellow-500'; ?> transition bg-transparent border-0 cursor-pointer">Pendente Ativação</button>
                        </form>
                        <form method="post" action="licencas.php" class="inline">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="listagem_acao" value="tab_status">
                            <input type="hidden" name="tab_filtro_status" value="Expirada">
                            <button type="submit" class="pb-2 font-medium <?php echo ($filtro_status === 'Expirada') ? 'tab-active text-yellow-500' : 'text-gray-400 hover:text-yellow-500'; ?> transition bg-transparent border-0 cursor-pointer">Expiradas</button>
                        </form>
                    </div>
                </div>

                <!-- Search and Filter -->
                <form action="licencas.php" method="POST" id="formFiltrosLicencas">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="aplicar_filtros">
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6 space-y-4 md:space-y-0">
                        <div class="relative w-full md:w-1/3">
                            <input type="text" name="filtro_codigo" placeholder="Buscar por código da licença..." class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-gray-300" value="<?php echo htmlspecialchars($filtro_codigo); ?>">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-500"></i>
                        </div>
                        <div class="flex flex-wrap md:flex-nowrap space-x-0 md:space-x-4 space-y-4 md:space-y-0 w-full md:w-auto">
                            <select name="filtro_produto_id" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto">
                                <option value="" class="bg-gray-800">Todos os Produtos</option>
                                <?php foreach ($produtos_disponiveis as $produto): ?>
                                    <option value="<?php echo $produto['id']; ?>" <?php echo ($filtro_produto_id == $produto['id']) ? 'selected' : ''; ?> class="bg-gray-800">
                                        <?php echo htmlspecialchars($produto['nome'] . ($produto['versao'] ? ' - v' . $produto['versao'] : '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="filtro_cliente_id" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto">
                                <option value="" class="bg-gray-800">Todos os Clientes</option>
                                <?php foreach ($clientes_disponiveis as $cliente): ?>
                                    <option value="<?php echo $cliente['id']; ?>" <?php echo ($filtro_cliente_id == $cliente['id']) ? 'selected' : ''; ?> class="bg-gray-800">
                                        <?php echo htmlspecialchars($cliente['nome_contato'] . ($cliente['nome_empresa'] ? ' (' . $cliente['nome_empresa'] . ')' : '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                             <select name="filtro_status" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto">
                                <?php foreach ($status_licenca_options as $value => $label): ?>
                                    <option value="<?php echo $value; ?>" <?php echo ($filtro_status === $value) ? 'selected' : ''; ?> class="bg-gray-800"><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="filtro_tipo" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto">
                                <option value="" class="bg-gray-800">Todos os tipos</option>
                                <?php foreach ($tipos_licenca as $t): $val = is_array($t) ? $t['nome'] : $t; ?>
                                    <option value="<?php echo htmlspecialchars($val); ?>" <?php echo $filtro_tipo === $val ? 'selected' : ''; ?> class="bg-gray-800"><?php echo htmlspecialchars($val); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="filtro_status_assinatura" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto">
                                <option value="" class="bg-gray-800">Status assinatura</option>
                                <?php foreach ($status_assinatura_options as $k => $v): ?>
                                    <option value="<?php echo htmlspecialchars($k); ?>" <?php echo $filtro_status_assinatura === $k ? 'selected' : ''; ?> class="bg-gray-800"><?php echo htmlspecialchars($v); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <!-- O select "Ordenar por" precisaria de lógica PHP no backend para funcionar -->
                            <select class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto" disabled title="Funcionalidade de ordenação a ser implementada">
                                <option class="bg-gray-800">Ordenar por...</option>
                                <option class="bg-gray-800">Data de Expiração</option>
                                <option class="bg-gray-800">Data de Criação</option>
                                <option class="bg-gray-800">Nome do Cliente</option>
                            </select>
                        </div>
                    </div>
                </form>
                <div class="flex justify-end flex-wrap gap-2 mt-4" style="padding-bottom: 10px;">
                    <button class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition" type="submit" form="formFiltrosLicencas">
                        <i class="fas fa-filter mr-1"></i> Aplicar Filtros
                    </button>
                    <form method="post" action="licencas.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="limpar_filtros">
                        <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition">
                            Limpar
                        </button>
                    </form>
                </div>

                <div></div>

                <!-- Tabela de Listagem de Licenças -->
                <div class="glass-light rounded-lg overflow-hidden mb-8">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">ID</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Licença</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Cliente</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Produto</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Tipo</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Status</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Expiração</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ativações</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($licencas)): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td colspan="9" class="py-3 px-4 text-center text-gray-400">
                                            Nenhuma licença encontrada com os filtros aplicados.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($licencas as $licenca): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($licenca['id']); ?></td>
                                        <td class="py-3 px-4 font-medium text-xs font-mono"><?php echo htmlspecialchars($licenca['codigo_licenca']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($licenca['nome_contato']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($licenca['nome_produto']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($licenca['tipo_licenca']); ?></td>
                                        <td class="py-3 px-4 text-xs">
                                            <span class="px-2 py-1 rounded-full text-xs
                                                <?php
                                                switch ($licenca['status_licenca']) {
                                                    case 'Ativa': echo 'text-green-400 bg-green-500/10'; break;
                                                    case 'Pendente Ativação': echo 'text-yellow-400 bg-yellow-500/10'; break;
                                                    case 'Expirada': echo 'text-red-400 bg-red-500/10'; break;
                                                    case 'Cancelada': case 'Bloqueada': case 'Desativada': echo 'text-gray-400 bg-gray-500/10'; break;
                                                    default: echo 'text-blue-400 bg-blue-500/10'; break;
                                                }
                                                ?>">
                                                <?php echo htmlspecialchars($licenca['status_licenca']); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-xs"><?php echo $licenca['data_termino_validade_fmt'] ?? 'N/A'; ?></td>
                                        <td class="py-3 px-4 text-xs text-center">
                                            <?php echo (int)$licenca['numero_ativacoes_realizadas']; ?>/<?php echo (int)$licenca['numero_ativacoes_permitidas']; ?>
                                        </td>
                                        <td class="py-3 px-4 text-xs">
                                            <button type="button" onclick="openLicenseDetailsModal(<?php echo $licenca['id']; ?>, '<?php echo htmlspecialchars(addslashes($licenca['codigo_licenca'])); ?>')" class="text-blue-400 hover:text-blue-300 mr-3" title="Ver Detalhes">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <!--

                                            <a href="licencas.php?acao=editar&id=<?php echo $licenca['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-3" title="Detalhes">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            -->

                                            <a href="licencas.php?acao=editar&id=<?php echo $licenca['id']; ?>" class="text-yellow-400 hover:text-yellow-300 mr-3" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn-excluir-licenca text-red-400 hover:text-red-300 bg-transparent border-0 p-0 cursor-pointer" title="Excluir" data-id="<?php echo (int)$licenca['id']; ?>" data-codigo="<?php echo htmlspecialchars($licenca['codigo_licenca']); ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>   
                </div>

                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                <div class="flex justify-between items-center mt-4 p-4 border-t border-gray-700">
                    <div class="text-sm text-gray-400">
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_registros; ?> licenças)
                    </div>
                    <div class="flex items-center space-x-1 flex-wrap">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="licencas.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual - 1); ?>">
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Página anterior"><i class="fas fa-chevron-left"></i></button>
                            </form>
                        <?php else: ?>
                            <button class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled type="button"><i class="fas fa-chevron-left"></i></button>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <?php if ($i === (int) $pagina_atual): ?>
                                <span class="bg-yellow-500 text-black px-3 py-1 rounded-lg font-medium"><?php echo $i; ?></span>
                            <?php else: ?>
                                <form method="post" action="licencas.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="licencas.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual + 1); ?>">
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Próxima página"><i class="fas fa-chevron-right"></i></button>
                            </form>
                        <?php else: ?>
                            <button class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled type="button"><i class="fas fa-chevron-right"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>                    
                    
                </div>
   
            </div>


        </div>
    </main>
</div>

<script>
window.MODULOS_POR_PRODUTO = <?php echo json_encode($modulos_por_produto_json); ?>;
var LICENCAS_AJAX_BASE = '<?php echo rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/"); ?>';
document.addEventListener('DOMContentLoaded', function() {
    // --- Grid de módulos por produto (Nova Licença, Editar, Gerar em Lote) ---
    function renderModulosGridBody(body, modulos, inputNameQty, prefillQty, inputNameVol, prefillVol) {
        body.innerHTML = '';
        if (!modulos || modulos.length === 0) return false;
        prefillQty = prefillQty || {};
        prefillVol = prefillVol || {};
        function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
        modulos.forEach(function(m) {
            var qty = (prefillQty && (m.id in prefillQty)) ? prefillQty[m.id] : 0;
            var vol = (prefillVol && (m.id in prefillVol)) ? prefillVol[m.id] : 0;
            var volTd = '';
            if (inputNameVol) {
                volTd = '<td><input type="number" min="0" value="' + (vol >= 0 ? vol : 0) + '" name="' + inputNameVol + '[' + m.id + ']" class="modulo-vol input-field glass-light px-2 py-1.5 rounded text-sm" data-modulo-id="' + m.id + '" title="Quota volume (modo volume)"></td>';
            }
            var tr = document.createElement('tr');
            tr.innerHTML = '<td>' + escapeHtml(m.nome) + '</td>' +
                '<td><label class="flex items-center gap-2"><input type="checkbox" class="modulo-incluir form-checkbox h-4 w-4 text-accent-yellow rounded" data-modulo-id="' + m.id + '" ' + (qty >= 1 ? 'checked' : '') + '><span>Incluir</span></label></td>' +
                '<td><input type="number" min="0" value="' + (qty >= 0 ? qty : 1) + '" name="' + inputNameQty + '[' + m.id + ']" class="modulo-qty input-field glass-light px-2 py-1.5 rounded text-sm" data-modulo-id="' + m.id + '"></td>' + volTd;
            body.appendChild(tr);
            var cb = tr.querySelector('.modulo-incluir');
            var inp = tr.querySelector('.modulo-qty');
            if (cb && inp) cb.addEventListener('change', function() { inp.value = this.checked ? (inp.value || '1') : '0'; });
        });
        return true;
    }
    function loadModulosGrid(produtoId, placeholderId, gridId, bodyId, inputNameQty, prefillQty, inputNameVol, prefillVol) {
        var placeholder = document.getElementById(placeholderId);
        var placeholderWrap = (placeholderId === 'licencaModulosPlaceholder') ? document.getElementById('licencaModulosPlaceholderWrap') : null;
        var grid = document.getElementById(gridId);
        var body = document.getElementById(bodyId);
        if (!placeholder || !grid || !body) return;
        if (!produtoId) {
            if (placeholderWrap) placeholderWrap.classList.remove('hidden'); else placeholder.classList.remove('hidden');
            placeholder.textContent = 'Selecione um produto acima para carregar os módulos.';
            grid.classList.add('hidden');
            body.innerHTML = '';
            return;
        }
        var pidStr = String(produtoId);
        var preload = (typeof window.MODULOS_POR_PRODUTO === 'object' && window.MODULOS_POR_PRODUTO !== null && !Array.isArray(window.MODULOS_POR_PRODUTO)) ? window.MODULOS_POR_PRODUTO[pidStr] : undefined;
        var modulos = (preload !== undefined) ? preload : null;
        if (modulos !== null) {
            placeholder.textContent = 'Carregando...';
            if (placeholderWrap) placeholderWrap.classList.remove('hidden'); else placeholder.classList.remove('hidden');
            grid.classList.add('hidden');
            if (renderModulosGridBody(body, modulos, inputNameQty, prefillQty, inputNameVol, prefillVol)) {
                if (placeholderWrap) placeholderWrap.classList.add('hidden'); else placeholder.classList.add('hidden');
                grid.classList.remove('hidden');
            } else {
                placeholder.textContent = 'Nenhum módulo disponível para este produto. Associe módulos ao produto em Produtos > Editar.';
                if (placeholderWrap) placeholderWrap.classList.remove('hidden'); else placeholder.classList.remove('hidden');
            }
            return;
        }
        placeholder.textContent = 'Carregando...';
        if (placeholderWrap) placeholderWrap.classList.remove('hidden'); else placeholder.classList.remove('hidden');
        grid.classList.add('hidden');
        var base = window.location.pathname.replace(/\/[^/]*$/, '');
        var url = base + '/ajax_handlers/get_modulos_produto.php?produto_id=' + encodeURIComponent(produtoId);
        fetch(url)
            .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function(data) {
                body.innerHTML = '';
                var modulosAjax = Array.isArray(data) ? data : (data && data.error ? null : []);
                if (!modulosAjax || modulosAjax.length === 0) {
                    placeholder.textContent = (data && data.error) ? data.error : 'Nenhum módulo disponível para este produto. Associe módulos ao produto em Produtos > Editar.';
                    if (placeholderWrap) placeholderWrap.classList.remove('hidden'); else placeholder.classList.remove('hidden');
                    grid.classList.add('hidden');
                    return;
                }
                if (renderModulosGridBody(body, modulosAjax, inputNameQty, prefillQty, inputNameVol, prefillVol)) {
                    if (placeholderWrap) placeholderWrap.classList.add('hidden'); else placeholder.classList.add('hidden');
                    grid.classList.remove('hidden');
                }
            })
            .catch(function(err) {
                placeholder.textContent = 'Erro ao carregar módulos. Verifique o console (F12) ou tente novamente.';
                if (placeholderWrap) placeholderWrap.classList.remove('hidden'); else placeholder.classList.remove('hidden');
                grid.classList.add('hidden');
                if (typeof console !== 'undefined' && console.error) console.error('loadModulosGrid:', err);
            });
    }

    function syncLicencaModulosBeforeSubmit() {
        var body = document.getElementById('licencaModulosGridBody');
        if (!body) return;
        var obj = {};
        var volObj = {};
        body.querySelectorAll('tr').forEach(function(tr) {
            var cb = tr.querySelector('.modulo-incluir');
            var inp = tr.querySelector('.modulo-qty');
            var vInp = tr.querySelector('.modulo-vol');
            if (cb && inp) {
                var val = cb.checked ? (inp.value || '1') : '0';
                inp.value = val;
                var mid = inp.getAttribute('data-modulo-id') || inp.name.replace(/^[^\[]*\[|\]$/g, '');
                if (mid) obj[mid] = parseInt(val, 10) || 0;
            }
            if (vInp) {
                var midV = vInp.getAttribute('data-modulo-id') || (vInp.name && vInp.name.replace(/^[^\[]*\[|\]$/g, ''));
                if (midV) volObj[midV] = parseInt(vInp.value, 10) || 0;
            }
        });
        var hid = document.getElementById('modulos_quantidade_json');
        if (hid) hid.value = JSON.stringify(obj);
        var hidVol = document.getElementById('modulos_volume_json');
        if (hidVol) hidVol.value = JSON.stringify(volObj);
    }
    function syncBatchModulosBeforeSubmit() {
        var body = document.getElementById('batchModulosGridBody');
        if (!body) return;
        var volObj = {};
        body.querySelectorAll('tr').forEach(function(tr) {
            var cb = tr.querySelector('.modulo-incluir');
            var inp = tr.querySelector('.modulo-qty');
            var vInp = tr.querySelector('.modulo-vol');
            if (cb && inp) inp.value = cb.checked ? (inp.value || '1') : '0';
            if (vInp) {
                var midV = vInp.getAttribute('data-modulo-id') || (vInp.name && vInp.name.replace(/^[^\[]*\[|\]$/g, ''));
                if (midV) volObj[midV] = parseInt(vInp.value, 10) || 0;
            }
        });
        var hidVol = document.getElementById('modulos_volume_lote_json');
        if (hidVol) hidVol.value = JSON.stringify(volObj);
    }

    var licenseForm = document.getElementById('licenseForm');
    if (licenseForm) licenseForm.addEventListener('submit', function(e) {
        syncLicencaModulosBeforeSubmit();
    });
    var batchLicenseForm = document.getElementById('batchLicenseForm');
    if (batchLicenseForm) batchLicenseForm.addEventListener('submit', function() { syncBatchModulosBeforeSubmit(); });

    document.getElementById('licencaModulosGridBody') && document.getElementById('licencaModulosGridBody').addEventListener('change', function(e) {
        if (e.target && e.target.classList.contains('modulo-incluir')) {
            var tr = e.target.closest('tr');
            var inp = tr && tr.querySelector('.modulo-qty');
            if (inp) inp.value = e.target.checked ? (inp.value || '1') : '0';
        }
    });
    document.getElementById('batchModulosGridBody') && document.getElementById('batchModulosGridBody').addEventListener('change', function(e) {
        if (e.target && e.target.classList.contains('modulo-incluir')) {
            var tr = e.target.closest('tr');
            var inp = tr && tr.querySelector('.modulo-qty');
            if (inp) inp.value = e.target.checked ? (inp.value || '1') : '0';
        }
    });

    function carregarGridSeProdutoSelecionado() {
        var sel = document.getElementById('produto_id_lic_modal');
        var body = document.getElementById('licencaModulosGridBody');
        if (!sel || !sel.value || !body) return;
        var pid = parseInt(sel.value, 10);
        if (!pid) return;
        if (body.children.length > 0) return;
        var prefill = (window.licencaProdutoIdPreload && pid === window.licencaProdutoIdPreload && window.licencaModulosPreload) ? window.licencaModulosPreload : null;
        var prefillVol = (window.licencaProdutoIdPreload && pid === window.licencaProdutoIdPreload && window.licencaModulosVolumePreload) ? window.licencaModulosVolumePreload : null;
        loadModulosGrid(pid, 'licencaModulosPlaceholder', 'licencaModulosGrid', 'licencaModulosGridBody', 'modulos_quantidade', prefill, 'modulos_volume_quota', prefillVol);
    }
    var produtoIdLicModal = document.getElementById('produto_id_lic_modal');
    if (produtoIdLicModal) {
        produtoIdLicModal.addEventListener('change', carregarGridSeProdutoSelecionado);
        produtoIdLicModal.addEventListener('input', carregarGridSeProdutoSelecionado);
        if (window.licencaProdutoIdPreload && produtoIdLicModal.value) {
            var body = document.getElementById('licencaModulosGridBody');
            if (body && body.children.length > 0) { }
            else {
                var pid = parseInt(produtoIdLicModal.value, 10);
                loadModulosGrid(pid, 'licencaModulosPlaceholder', 'licencaModulosGrid', 'licencaModulosGridBody', 'modulos_quantidade', window.licencaModulosPreload || null, 'modulos_volume_quota', window.licencaModulosVolumePreload || null);
                setTimeout(function() {
                    var b = document.getElementById('licencaModulosGridBody');
                    if (b && b.children.length === 0 && produtoIdLicModal.value) {
                        loadModulosGrid(pid, 'licencaModulosPlaceholder', 'licencaModulosGrid', 'licencaModulosGridBody', 'modulos_quantidade', window.licencaModulosPreload || null, 'modulos_volume_quota', window.licencaModulosVolumePreload || null);
                    }
                }, 600);
            }
        }
    }

    var produtoIdLoteModal = document.getElementById('produto_id_lote_modal');
    if (produtoIdLoteModal) {
        produtoIdLoteModal.addEventListener('change', function() {
            var pid = this.value ? parseInt(this.value, 10) : 0;
            loadModulosGrid(pid, 'batchModulosPlaceholder', 'batchModulosGrid', 'batchModulosGridBody', 'modulos_quantidade_lote', null, 'modulos_volume_quota_lote', null);
        });
    }

    window.licencasCarregarGridModulos = function() {
        var body = document.getElementById('licencaModulosGridBody');
        if (body && body.children.length > 0) return;
        var sel = document.getElementById('produto_id_lic_modal');
        if (!sel || !sel.value) return;
        var pid = parseInt(sel.value, 10);
        if (!pid) return;
        loadModulosGrid(pid, 'licencaModulosPlaceholder', 'licencaModulosGrid', 'licencaModulosGridBody', 'modulos_quantidade', window.licencaModulosPreload || null, 'modulos_volume_quota', window.licencaModulosVolumePreload || null);
    };

    window.licencasResetGridModulos = function() {
        var phWrap = document.getElementById('licencaModulosPlaceholderWrap');
        var ph = document.getElementById('licencaModulosPlaceholder');
        var gr = document.getElementById('licencaModulosGrid');
        var bd = document.getElementById('licencaModulosGridBody');
        if (phWrap) phWrap.classList.remove('hidden');
        if (ph) ph.textContent = 'Selecione um produto acima para carregar os módulos.';
        if (gr) gr.classList.add('hidden');
        if (bd) bd.innerHTML = '';
    };

    var btnCarregarModulos = document.getElementById('licencaModulosBtnCarregar');
    if (btnCarregarModulos) {
        btnCarregarModulos.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            carregarGridSeProdutoSelecionado();
            return false;
        });
    }

    // Lógica para o modal de Geração em Lote
    const addBatchLicenseButton = document.getElementById('addBatchLicenseButton');
    const batchLicenseModalOverlay = document.getElementById('batchLicenseModalOverlay');
    const batchLicenseModal = document.getElementById('batchLicenseModal');
    const closeBatchLicenseModal = document.getElementById('closeBatchLicenseModal');
    const cancelBatchLicenseModal = document.getElementById('cancelBatchLicenseModal');

    function openBatchLicenseModal() {
        var f = document.getElementById('batchLicenseForm');
        if (f) f.reset();
        var apiReusoLoteCheckbox = document.getElementById('api_permite_reutilizacao_slot_lote_modal');
        if (apiReusoLoteCheckbox) apiReusoLoteCheckbox.checked = true;
        var ph = document.getElementById('batchModulosPlaceholder');
        var gr = document.getElementById('batchModulosGrid');
        var bd = document.getElementById('batchModulosGridBody');
        if (ph) { ph.classList.remove('hidden'); ph.textContent = 'Selecione um produto acima para carregar os módulos.'; }
        if (gr) gr.classList.add('hidden');
        if (bd) bd.innerHTML = '';
        batchLicenseModalOverlay.classList.remove('hidden');
        batchLicenseModal.classList.remove('hidden');
        void batchLicenseModal.offsetWidth;
        batchLicenseModal.classList.add('modal-active');
    }

    function closeTheBatchLicenseModal() {
        batchLicenseModal.classList.remove('modal-active');
        setTimeout(() => {
            batchLicenseModalOverlay.classList.add('hidden');
            batchLicenseModal.classList.add('hidden');
        }, 300);
    }

    addBatchLicenseButton?.addEventListener('click', openBatchLicenseModal);
    closeBatchLicenseModal?.addEventListener('click', closeTheBatchLicenseModal);
    cancelBatchLicenseModal?.addEventListener('click', closeTheBatchLicenseModal);
    batchLicenseModalOverlay?.addEventListener('click', closeTheBatchLicenseModal);

    // --- Lógica para o Modal de Detalhes da Licença (com iFrame) ---
    const licenseDetailsModalOverlay = document.getElementById('licenseDetailsModalOverlay');
    const licenseDetailsModal = document.getElementById('licenseDetailsModal');
    const closeLicenseDetailsModalBtn = document.getElementById('closeLicenseDetailsModal');
    const licenseDetailsModalTitle = document.getElementById('licenseDetailsModalTitle');
    const licenseDetailsFrame = document.getElementById('licenseDetailsFrame');

    function openLicenseDetailsModal(licencaId, codigoLicenca) {
        if (!licenseDetailsModal || !licenseDetailsFrame) return;

        //licenseDetailsModalTitle.textContent = 'Detalhes da Licença: ' + codigoLicenca;
        licenseDetailsModalTitle.textContent = 'Detalhes da Licença: ';
        
        // Define o src do iframe. Adicionamos um parâmetro 'view=modal' para que a página de detalhes possa se adaptar.
        const detailUrl = `licenca_detalhes.php?id=${licencaId}&view=modal`;
        licenseDetailsFrame.src = detailUrl;

        licenseDetailsModalOverlay.classList.remove('hidden');
        licenseDetailsModal.classList.remove('hidden');
        void licenseDetailsModal.offsetWidth; // Força reflow para a transição funcionar
        licenseDetailsModal.classList.add('modal-active');
    }

    function closeTheLicenseDetailsModal() {
        if (!licenseDetailsModal) return;
        licenseDetailsModal.classList.remove('modal-active');
        setTimeout(() => {
            licenseDetailsModalOverlay.classList.add('hidden');
            licenseDetailsModal.classList.add('hidden');
            licenseDetailsFrame.src = 'about:blank'; // Limpa o iframe para liberar memória
        }, 300);
    }

    closeLicenseDetailsModalBtn?.addEventListener('click', closeTheLicenseDetailsModal);
    licenseDetailsModalOverlay?.addEventListener('click', closeTheLicenseDetailsModal);

    // --- Modal de exclusão de licença ---
    const excluirLicencaModalOverlay = document.getElementById('excluirLicencaModalOverlay');
    const excluirLicencaModal = document.getElementById('excluirLicencaModal');
    const excluirLicencaId = document.getElementById('excluirLicencaId');
    const excluirLicencaCodigo = document.getElementById('excluirLicencaCodigo');
    const cancelExcluirLicenca = document.getElementById('cancelExcluirLicenca');

    function openExcluirLicencaModal(id, codigo) {
        if (excluirLicencaId) excluirLicencaId.value = id;
        if (excluirLicencaCodigo) excluirLicencaCodigo.textContent = codigo || '';
        if (excluirLicencaModalOverlay) excluirLicencaModalOverlay.classList.remove('hidden');
        if (excluirLicencaModal) {
            excluirLicencaModal.classList.remove('hidden');
            void excluirLicencaModal.offsetWidth;
            excluirLicencaModal.classList.add('modal-active');
        }
    }

    function closeExcluirLicencaModal() {
        if (excluirLicencaModal) {
            excluirLicencaModal.classList.remove('modal-active');
            setTimeout(function() {
                if (excluirLicencaModalOverlay) excluirLicencaModalOverlay.classList.add('hidden');
                if (excluirLicencaModal) excluirLicencaModal.classList.add('hidden');
            }, 300);
        }
    }

    document.addEventListener('click', function(e) {
        var btn = e.target && (e.target.closest && e.target.closest('.btn-excluir-licenca'));
        if (btn) {
            e.preventDefault();
            var id = btn.getAttribute('data-id');
            var codigo = btn.getAttribute('data-codigo') || '';
            if (id) openExcluirLicencaModal(id, codigo);
        }
    });
    cancelExcluirLicenca?.addEventListener('click', closeExcluirLicencaModal);
    excluirLicencaModalOverlay?.addEventListener('click', closeExcluirLicencaModal);

    // Expor a função globalmente para ser chamada pelo onclick
    window.openLicenseDetailsModal = openLicenseDetailsModal;
});
</script>
<?php
if (isset($_GET['acao']) && $_GET['acao'] == 'editar' && isset($licenca_para_editar) && $licenca_para_editar) {
    echo "<script>document.addEventListener('DOMContentLoaded', function() { setTimeout(function() { if (typeof window.openLicenseModalInEditMode === 'function') window.openLicenseModalInEditMode(); }, 0); });</script>";
}
?>
<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
