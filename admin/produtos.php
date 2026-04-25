<?php
/**
 * Página de Gerenciamento de Produtos
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';
require_once __DIR__ . '/../includes/license_control_types.php';

$LIST_FILTERS_PAGE_ID = 'admin_produtos';
$LIST_FILTERS_DEFAULTS = [
    'filtro_nome_produto' => '',
    'filtro_status_produto' => '',
    'pagina' => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao'])) {
    $la = $_POST['listagem_acao'];
    if (in_array($la, ['aplicar_filtros', 'limpar_filtros', 'paginacao'], true)) {
        if (!csrf_validate()) {
            $mensagem_feedback = 'Token de segurança inválido. Recarregue a página e tente novamente.';
            $tipo_feedback = 'error';
        } else {
            if ($la === 'limpar_filtros') {
                list_filter_session_clear($LIST_FILTERS_PAGE_ID);
                header('Location: produtos.php');
                exit;
            }
            if ($la === 'aplicar_filtros') {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_nome_produto' => trim($_POST['filtro_nome_produto'] ?? ''),
                    'filtro_status_produto' => trim($_POST['filtro_status_produto'] ?? ''),
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
                header('Location: produtos.php');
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
                header('Location: produtos.php');
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bloquear_migracao_url = isset($_GET['acao']) && in_array($_GET['acao'], ['editar', 'excluir'], true) && isset($_GET['id']);
    $tem_legacy_query = isset($_GET['pagina'])
        || isset($_GET['filtro_nome_produto'])
        || isset($_GET['filtro_status_produto']);
    if ($tem_legacy_query && !$bloquear_migracao_url) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_nome_produto' => trim($_GET['filtro_nome_produto'] ?? ''),
            'filtro_status_produto' => trim($_GET['filtro_status_produto'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: produtos.php');
        exit;
    }
}

$mensagem_feedback = $mensagem_feedback ?? '';
$tipo_feedback = $tipo_feedback ?? '';
$produto_para_editar = null;
$edit_mode = false;

define('PACOTES_UPLOAD_DIR', __DIR__ . '/../uploads/pacotes/');
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500 MB (ajuste conforme necessário)
define('ALLOWED_MIME_TYPES', [
    'application/zip', 'application/x-zip-compressed', 'application/octet-stream',
    'application/x-rar-compressed', 'application/rar',
    'application/x-7z-compressed',
    'application/vnd.microsoft.portable-executable', 'application/x-msdownload', // .exe
    'application/x-msi' // .msi
]);
define('ALLOWED_EXTENSIONS', ['zip', 'rar', '7z', 'exe', 'msi']);


// Filtros (sessão)
$_prod_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_nome_produto = $_prod_fs['filtro_nome_produto'];
$filtro_status_produto = $_prod_fs['filtro_status_produto'];

// Adicionar ou Editar Produto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $nome = trim($_POST['nome'] ?? '');
    $versao = trim($_POST['versao'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $modo_controle_licenca = normalize_modo_controle_licenca($_POST['modo_controle_licenca'] ?? 'station');
    $remover_pacote_atual = isset($_POST['remover_pacote_atual']) ? 1 : 0;
    $id_produto = $_POST['id_produto'] ?? null;

    if (empty($nome)) {
        $mensagem_feedback = 'O nome do produto é obrigatório.';
        $tipo_feedback = 'error';
    } else {
        if ($_POST['acao'] === 'adicionar') {
            $nome_pacote_db = null;
            $upload_com_sucesso = false; // Indica se um arquivo foi efetivamente salvo no servidor

            if (isset($_FILES['pacote_instalacao_upload']) && $_FILES['pacote_instalacao_upload']['error'] == UPLOAD_ERR_OK) {
                $file_info = $_FILES['pacote_instalacao_upload'];
                $file_extension = strtolower(pathinfo($file_info['name'], PATHINFO_EXTENSION));

                if ($file_info['size'] > MAX_FILE_SIZE) {
                    $mensagem_feedback = 'Erro no upload: O arquivo do pacote excede o tamanho máximo permitido (500MB).';
                    $tipo_feedback = 'error';
                } elseif (!in_array($file_info['type'], ALLOWED_MIME_TYPES) && !in_array($file_extension, ALLOWED_EXTENSIONS)) {
                    $mensagem_feedback = 'Erro no upload: Tipo de arquivo do pacote não permitido. Permitidos: ZIP, RAR, 7Z, EXE, MSI. (MIME: '.$file_info['type'].', Ext: '.$file_extension.')';
                    $tipo_feedback = 'error';
                } else {
                    if (!is_dir(PACOTES_UPLOAD_DIR)) {
                        if (!mkdir(PACOTES_UPLOAD_DIR, 0775, true)) {
                            $mensagem_feedback = 'Erro crítico: Não foi possível criar o diretório de uploads. Verifique as permissões.';
                            $tipo_feedback = 'error';
                        }
                    }
                    if (is_dir(PACOTES_UPLOAD_DIR) && is_writable(PACOTES_UPLOAD_DIR)) {
                        $nome_arquivo_original = basename($file_info['name']);
                        $nome_arquivo_seguro = preg_replace("/[^a-zA-Z0-9-_\.]/", "_", str_replace(" ", "_", $nome_arquivo_original));
                        $nome_pacote_db_temporario = time() . '_' . $nome_arquivo_seguro;
                        $caminho_destino = PACOTES_UPLOAD_DIR . $nome_pacote_db_temporario;

                        if (move_uploaded_file($file_info['tmp_name'], $caminho_destino)) {
                            $nome_pacote_db = $nome_pacote_db_temporario; // Atribui o nome do arquivo para salvar no DB
                            $upload_com_sucesso = true;
                        } else {
                            $mensagem_feedback = 'Erro ao mover o arquivo do pacote para o diretório de uploads.';
                            $tipo_feedback = 'error';
                        }
                    } elseif ($tipo_feedback !== 'error') { // Se não houve erro anterior, mas o diretório não é gravável
                        $mensagem_feedback = 'Erro crítico: O diretório de uploads não tem permissão de escrita.';
                        $tipo_feedback = 'error';
                    }
                }
            } elseif (isset($_FILES['pacote_instalacao_upload']) && $_FILES['pacote_instalacao_upload']['error'] != UPLOAD_ERR_NO_FILE) {
                 $mensagem_feedback = 'Erro no upload do arquivo: Código ' . $_FILES['pacote_instalacao_upload']['error'] . '. Consulte a documentação do PHP.';
                 $tipo_feedback = 'error';
            }

            // Só tenta salvar no DB se não houve erro de upload
            if ($tipo_feedback !== 'error') {
                try {
                    $sql = "INSERT INTO produtos (nome, versao, descricao, ativo, modo_controle_licenca, pacote_instalacao) VALUES (:nome, :versao, :descricao, :ativo, :modo, :pacote)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['nome' => $nome, 'versao' => $versao, 'descricao' => $descricao, 'ativo' => $ativo, 'modo' => $modo_controle_licenca, 'pacote' => $nome_pacote_db]);
                    
                    if ($stmt->rowCount() > 0) {
                        $id_novo_produto = $pdo->lastInsertId();
                        registrar_log_admin(
                            $pdo, "Criação de Produto", "Produto", $id_novo_produto,
                            ['nome' => $nome, 'versao' => $versao, 'descricao' => $descricao, 'ativo' => $ativo, 'pacote' => $nome_pacote_db]
                        );
                        $mensagem_feedback = 'Produto adicionado com sucesso!' . ($nome_pacote_db ? ' Pacote salvo: ' . htmlspecialchars($nome_pacote_db) : '');
                        $tipo_feedback = 'success';
                    } else {
                        $mensagem_feedback = 'Erro ao adicionar produto ao banco de dados.';
                        $tipo_feedback = 'error';
                        if ($upload_com_sucesso && $nome_pacote_db && file_exists(PACOTES_UPLOAD_DIR . $nome_pacote_db)) {
                            unlink(PACOTES_UPLOAD_DIR . $nome_pacote_db); // Remove arquivo órfão
                        }
                    }
                } catch (PDOException $e) {
                    $mensagem_feedback = 'Erro no banco de dados ao adicionar produto: ' . $e->getMessage();
                    $tipo_feedback = 'error';
                    if ($upload_com_sucesso && $nome_pacote_db && file_exists(PACOTES_UPLOAD_DIR . $nome_pacote_db)) {
                        unlink(PACOTES_UPLOAD_DIR . $nome_pacote_db); // Remove arquivo órfão
                    }
                }
            }

        } elseif ($_POST['acao'] === 'editar' && $id_produto) {
            $nome_pacote_para_db = null;
            $arquivo_fisico_alterado = false;
            $novo_arquivo_salvo_com_sucesso = false;
            $caminho_novo_arquivo_temporario = null;

            try {
                $stmt_pacote_atual = $pdo->prepare("SELECT pacote_instalacao FROM produtos WHERE id = :id");
                $stmt_pacote_atual->execute(['id' => $id_produto]);
                $pacote_existente_db = $stmt_pacote_atual->fetchColumn();
                $nome_pacote_para_db = $pacote_existente_db; // Valor inicial

                // 1. Lidar com a remoção do pacote existente (checkbox)
                if ($remover_pacote_atual && !empty($pacote_existente_db)) {
                    if (file_exists(PACOTES_UPLOAD_DIR . $pacote_existente_db)) {
                        if (unlink(PACOTES_UPLOAD_DIR . $pacote_existente_db)) {
                            $nome_pacote_para_db = null;
                            $arquivo_fisico_alterado = true;
                        } else {
                            $mensagem_feedback .= 'Aviso: Falha ao remover o arquivo do pacote antigo do servidor. ';
                            // Não alterar $nome_pacote_para_db se a remoção falhar, para manter consistência.
                        }
                    } else {
                        // Arquivo estava no DB mas não no disco, então efetivamente "removido" do disco.
                        $nome_pacote_para_db = null;
                        $arquivo_fisico_alterado = true; // Considera alteração se estava no DB
                    }
                }

                // 2. Lidar com o upload de um novo pacote
                if (isset($_FILES['pacote_instalacao_upload']) && $_FILES['pacote_instalacao_upload']['error'] == UPLOAD_ERR_OK) {
                    $file_info = $_FILES['pacote_instalacao_upload'];
                    $file_extension = strtolower(pathinfo($file_info['name'], PATHINFO_EXTENSION));
                    $validacao_novo_arquivo_ok = true;

                    if ($file_info['size'] > MAX_FILE_SIZE) {
                        $mensagem_feedback .= 'Erro no upload: Novo arquivo excede o tamanho máximo. ';
                        $tipo_feedback = 'error';
                        $validacao_novo_arquivo_ok = false;
                    } elseif (!in_array($file_info['type'], ALLOWED_MIME_TYPES) && !in_array($file_extension, ALLOWED_EXTENSIONS)) {
                        $mensagem_feedback .= 'Erro no upload: Tipo de arquivo do novo pacote não permitido. ';
                        $tipo_feedback = 'error';
                        $validacao_novo_arquivo_ok = false;
                    }

                    if ($validacao_novo_arquivo_ok) {
                        if (!is_dir(PACOTES_UPLOAD_DIR)) {
                            if (!mkdir(PACOTES_UPLOAD_DIR, 0775, true)) {
                                $mensagem_feedback .= 'Erro crítico: Não foi possível criar o diretório de uploads. ';
                                $tipo_feedback = 'error';
                                $validacao_novo_arquivo_ok = false;
                            }
                        }
                        if ($validacao_novo_arquivo_ok && is_writable(PACOTES_UPLOAD_DIR)) {
                            // Se um novo arquivo está sendo enviado, remover o antigo (se existir e não foi já removido pela checkbox)
                            if (!empty($pacote_existente_db) && $nome_pacote_para_db === $pacote_existente_db && file_exists(PACOTES_UPLOAD_DIR . $pacote_existente_db)) {
                                if (unlink(PACOTES_UPLOAD_DIR . $pacote_existente_db)) {
                                    $arquivo_fisico_alterado = true; // Marcar que o arquivo antigo foi removido
                                } else {
                                    $mensagem_feedback .= 'Aviso: Falha ao remover o arquivo do pacote antigo ao tentar substituí-lo. ';
                                }
                            }
                            
                            $nome_arquivo_original = basename($file_info['name']);
                            $nome_arquivo_seguro = preg_replace("/[^a-zA-Z0-9-_\.]/", "_", str_replace(" ", "_", $nome_arquivo_original));
                            $caminho_novo_arquivo_temporario = time() . '_' . $nome_arquivo_seguro;
                            $caminho_destino = PACOTES_UPLOAD_DIR . $caminho_novo_arquivo_temporario;

                            if (move_uploaded_file($file_info['tmp_name'], $caminho_destino)) {
                                $nome_pacote_para_db = $caminho_novo_arquivo_temporario;
                                $novo_arquivo_salvo_com_sucesso = true;
                                $arquivo_fisico_alterado = true;
                            } else {
                                $mensagem_feedback .= 'Erro ao mover o novo arquivo do pacote. ';
                                $tipo_feedback = 'error';
                                $caminho_novo_arquivo_temporario = null; // Resetar se falhar
                            }
                        } elseif ($validacao_novo_arquivo_ok) {
                            $mensagem_feedback .= 'Erro crítico: O diretório de uploads não tem permissão de escrita. ';
                            $tipo_feedback = 'error';
                        }
                    }
                } elseif (isset($_FILES['pacote_instalacao_upload']) && $_FILES['pacote_instalacao_upload']['error'] != UPLOAD_ERR_NO_FILE) {
                    $mensagem_feedback .= 'Erro no upload do novo arquivo: Código ' . $_FILES['pacote_instalacao_upload']['error'] . '. ';
                    $tipo_feedback = 'error';
                }
                
                // 3. Atualizar o banco de dados se não houver erros críticos de upload
                if ($tipo_feedback !== 'error') {
                    $sql = "UPDATE produtos SET nome = :nome, versao = :versao, descricao = :descricao, ativo = :ativo, modo_controle_licenca = :modo, pacote_instalacao = :pacote, data_atualizacao = CURRENT_TIMESTAMP WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['nome' => $nome, 'versao' => $versao, 'descricao' => $descricao, 'ativo' => $ativo, 'modo' => $modo_controle_licenca, 'pacote' => $nome_pacote_para_db, 'id' => $id_produto]);

                    // Módulos do produto são gerenciados pelo modal "Gerenciar módulos do produto", não pelo formulário principal

                    if ($stmt->rowCount() > 0 || $arquivo_fisico_alterado) {
                        registrar_log_admin(
                            $pdo, "Edição de Produto", "Produto", $id_produto,
                            ['dados_novos' => ['nome' => $nome, 'versao' => $versao, 'descricao' => $descricao, 'ativo' => $ativo, 'pacote' => $nome_pacote_para_db]]
                        );
                        $mensagem_feedback = 'Produto atualizado com sucesso!' . ($nome_pacote_para_db && $arquivo_fisico_alterado ? ' Novo pacote: ' . htmlspecialchars($nome_pacote_para_db) : ($arquivo_fisico_alterado && $nome_pacote_para_db === null ? ' Pacote removido.' : ''));
                        $tipo_feedback = 'success';
                    } else {
                        $mensagem_feedback = 'Nenhuma alteração detectada no produto.';
                        $tipo_feedback = 'info';
                    }
                } else {
                    // Se houve um erro de upload, mas um novo arquivo foi movido (improvável com a lógica acima, mas por segurança)
                    if ($novo_arquivo_salvo_com_sucesso && $caminho_novo_arquivo_temporario && file_exists(PACOTES_UPLOAD_DIR . $caminho_novo_arquivo_temporario)) {
                        unlink(PACOTES_UPLOAD_DIR . $caminho_novo_arquivo_temporario);
                    }
                }

            } catch (PDOException $e) {
                $mensagem_feedback .= 'Erro no banco de dados ao atualizar produto: ' . $e->getMessage();
                $tipo_feedback = 'error';
                // Se um novo arquivo foi salvo com sucesso mas o DB falhou, remover o novo arquivo
                if ($novo_arquivo_salvo_com_sucesso && $caminho_novo_arquivo_temporario && file_exists(PACOTES_UPLOAD_DIR . $caminho_novo_arquivo_temporario)) {
                    unlink(PACOTES_UPLOAD_DIR . $caminho_novo_arquivo_temporario);
                }
            }
        }
    }
}

// Salvar apenas os módulos do produto (via modal "Gerenciar módulos do produto")
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'salvar_modulos_produto') {
    $id_produto_modulos = isset($_POST['id_produto']) ? (int) $_POST['id_produto'] : 0;
    $modulos_produto_post = isset($_POST['modulos_produto']) && is_array($_POST['modulos_produto']) ? array_map('intval', $_POST['modulos_produto']) : [];
    if ($id_produto_modulos <= 0) {
        $mensagem_feedback = 'Produto inválido para atualizar módulos.';
        $tipo_feedback = 'error';
    } else {
        try {
            $pdo->prepare("DELETE FROM produto_modulos WHERE produto_id = ?")->execute([$id_produto_modulos]);
            $ins = $pdo->prepare("INSERT INTO produto_modulos (produto_id, modulo_id) VALUES (?, ?)");
            foreach ($modulos_produto_post as $mid) {
                if ($mid > 0) $ins->execute([$id_produto_modulos, $mid]);
            }
            $mensagem_feedback = 'Módulos do produto atualizados com sucesso. Eles aparecerão nas telas de licença ao selecionar este produto.';
            $tipo_feedback = 'success';
            header('Location: produtos.php?acao=editar&id=' . $id_produto_modulos . '&msg=modulos&salvo_modulos=1');
            exit;
        } catch (PDOException $e) {
            $mensagem_feedback = 'Erro ao salvar módulos: ' . $e->getMessage();
            $tipo_feedback = 'error';
        }
    }
}

// Excluir Produto
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_produto_excluir = $_GET['id'];
    try {
        $stmt_dados_produto = $pdo->prepare("SELECT nome, versao, pacote_instalacao FROM produtos WHERE id = :id");
        $stmt_dados_produto->execute(['id' => $id_produto_excluir]);
        $dados_produto_excluido = $stmt_dados_produto->fetch(PDO::FETCH_ASSOC);

        if ($dados_produto_excluido) {
            $stmt = $pdo->prepare("DELETE FROM produtos WHERE id = :id");
            $stmt->execute(['id' => $id_produto_excluir]);

            if ($stmt->rowCount() > 0) {
                if (!empty($dados_produto_excluido['pacote_instalacao']) && file_exists(PACOTES_UPLOAD_DIR . $dados_produto_excluido['pacote_instalacao'])) {
                    unlink(PACOTES_UPLOAD_DIR . $dados_produto_excluido['pacote_instalacao']);
                }
                registrar_log_admin(
                    $pdo, "Exclusão de Produto", "Produto", $id_produto_excluir,
                    ['nome_excluido' => $dados_produto_excluido['nome'] ?? 'N/A', 'versao_excluida' => $dados_produto_excluido['versao'] ?? 'N/A', 'pacote_removido' => $dados_produto_excluido['pacote_instalacao'] ?? 'Nenhum']
                );
                $mensagem_feedback = 'Produto excluído com sucesso!';
                $tipo_feedback = 'success';
            } else {
                $mensagem_feedback = 'Produto não encontrado para exclusão.';
                $tipo_feedback = 'warning';
            }
        } else {
            $mensagem_feedback = 'Produto não encontrado para exclusão.';
            $tipo_feedback = 'warning';
        }
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'FOREIGN KEY constraint fails') !== false) {
             $mensagem_feedback = 'Erro ao excluir produto: Este produto está vinculado a licenças e não pode ser excluído.';
        } else {
             $mensagem_feedback = 'Erro ao excluir produto: ' . $e->getMessage();
        }
        $tipo_feedback = 'error';
    }
}

// Módulos (para seção "Módulos deste produto" na edição)
$modulos_todos = [];
$modulos_produto_ids = [];
try {
    $r = $pdo->query("SELECT id, codigo, nome FROM modulos WHERE ativo = 1 ORDER BY nome");
    if ($r) $modulos_todos = $r->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { }

// Preparar para Edição (para abrir o modal preenchido)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'editar' && isset($_GET['id'])) {
    $id_produto_editar = $_GET['id'];
    if (!empty($_GET['salvo_modulos'])) {
        $mensagem_feedback = 'Módulos do produto atualizados com sucesso. Eles aparecerão nas telas de licença ao selecionar este produto.';
        $tipo_feedback = 'success';
    }
    $stmt = $pdo->prepare("SELECT id, nome, versao, descricao, ativo, modo_controle_licenca, pacote_instalacao FROM produtos WHERE id = :id");
    $stmt->execute(['id' => $id_produto_editar]);
    $produto_para_editar = $stmt->fetch();
    if ($produto_para_editar) {
        $edit_mode = true;
        try {
            $st = $pdo->prepare("SELECT modulo_id FROM produto_modulos WHERE produto_id = ?");
            $st->execute([$produto_para_editar['id']]);
            $modulos_produto_ids = $st->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) { }
    } else {
        $mensagem_feedback = 'Produto não encontrado para edição.';
        $tipo_feedback = 'error';
        $edit_mode = false;
    }
}

// Configurações de Paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_prod_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

$base_sql_produtos = "FROM produtos";
$where_clauses_produtos = [];
$params_filter_produtos = [];

if (!empty($filtro_nome_produto)) {
    $where_clauses_produtos[] = "nome LIKE :nome_produto";
    $params_filter_produtos[':nome_produto'] = "%" . $filtro_nome_produto . "%";
}
if ($filtro_status_produto !== '') { 
    $where_clauses_produtos[] = "ativo = :status_produto";
    $params_filter_produtos[':status_produto'] = $filtro_status_produto;
}

$sql_where_produtos = "";
if (!empty($where_clauses_produtos)) {
    $sql_where_produtos = " WHERE " . implode(" AND ", $where_clauses_produtos);
}

$total_registros_stmt = $pdo->prepare("SELECT COUNT(*) " . $base_sql_produtos . $sql_where_produtos);
$total_registros_stmt->execute($params_filter_produtos);
$total_registros = $total_registros_stmt->fetchColumn();
$total_paginas = ceil($total_registros / $limite_por_pagina);

$sql_produtos_list = "SELECT id, nome, versao, ativo, modo_controle_licenca, pacote_instalacao, DATE_FORMAT(data_cadastro, '%d/%m/%Y %H:%i') as data_cadastro_fmt 
                 " . $base_sql_produtos . $sql_where_produtos . "
                 ORDER BY nome ASC 
                 LIMIT :limit OFFSET :offset";
$stmt_produtos_list = $pdo->prepare($sql_produtos_list);
$stmt_produtos_list->bindValue(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_produtos_list->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($params_filter_produtos as $key => &$val) {
    $stmt_produtos_list->bindParam($key, $val);
}
unset($val);
$stmt_produtos_list->execute();
$produtos = $stmt_produtos_list->fetchAll();


$page_title = 'Gerenciamento de Produtos';
require_once __DIR__ . '/../includes/admin_header.php'; 
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Produtos -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php 
                    if ($tipo_feedback === 'success') echo 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700';
                    elseif ($tipo_feedback === 'info') echo 'bg-blue-500 bg-opacity-20 text-blue-300 border border-blue-700';
                    elseif ($tipo_feedback === 'warning') echo 'bg-yellow-500 bg-opacity-20 text-yellow-300 border border-yellow-700';
                    else echo 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'; 
                ?>" role="alert">
                    <?php echo htmlspecialchars($mensagem_feedback); ?>
                </div>
            <?php endif; ?>

            <!-- Product Management Section -->
            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white"><i class="fas fa-box-open mr-2 text-yellow-500"></i> Gerenciamento de Produtos</h2>
                    <button id="addProductButton" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                        <i class="fas fa-plus mr-2"></i> Novo Produto
                    </button>
                </div>

                <!-- Search and Filter -->
                <form action="produtos.php" method="POST" id="formFiltrosProdutos">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="aplicar_filtros">
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6 space-y-4 md:space-y-0">
                        <div class="relative w-full md:w-1/2">
                            <input type="text" name="filtro_nome_produto" placeholder="Buscar por nome do produto..." class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-gray-300" value="<?php echo htmlspecialchars($filtro_nome_produto); ?>">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-500"></i>
                        </div>
                        <div class="flex flex-wrap md:flex-nowrap space-x-0 md:space-x-4 space-y-4 md:space-y-0 w-full md:w-auto">
                            <select name="filtro_status_produto" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto">
                                <option value="" class="bg-gray-800">Todos os Status</option>
                                <option value="1" <?php echo ($filtro_status_produto === '1') ? 'selected' : ''; ?> class="bg-gray-800">Ativos</option>
                                <option value="0" <?php echo ($filtro_status_produto === '0') ? 'selected' : ''; ?> class="bg-gray-800">Inativos</option>
                            </select>
                        </div>
                    </div>
                </form>
                <div class="flex justify-end flex-wrap gap-2 mt-4" style="padding-bottom: 10px;">
                    <button class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition" type="submit" form="formFiltrosProdutos">
                        <i class="fas fa-filter mr-1"></i> Aplicar Filtros
                    </button>
                    <form method="post" action="produtos.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="limpar_filtros">
                        <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition">
                            Limpar
                        </button>
                    </form>
                </div>
            
                <!-- Tabela de Listagem de Produtos -->
                <div class="glass-light rounded-lg overflow-hidden mt-8">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Nome</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Versão</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Modo lic.</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase tracking-wider">Status</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Pacote</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Cadastrado em</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($produtos)): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td colspan="7" class="py-3 px-4 text-center text-gray-400">
                                            Nenhum produto encontrado com os filtros aplicados.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($produtos as $produto): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($produto['nome']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($produto['versao'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs font-mono"><?php echo htmlspecialchars($produto['modo_controle_licenca'] ?? 'station'); ?></td>
                                        <td class="py-3 px-4 text-xs text-center">
                                            <span class="px-2 py-1 rounded-full text-xs <?php echo $produto['ativo'] ? 'text-green-400 bg-green-500/10' : 'text-red-400 bg-red-500/10'; ?>">
                                                <?php echo $produto['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-xs">
                                            <?php if (!empty($produto['pacote_instalacao'])): ?>
                                                <i class="fas fa-check-circle text-green-400" title="<?php echo htmlspecialchars($produto['pacote_instalacao']); ?>"></i>
                                            <?php else: ?>
                                                <i class="fas fa-times-circle text-gray-500" title="Sem pacote"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-gray-400"><?php echo $produto['data_cadastro_fmt']; ?></td>
                                        <td class="py-3 px-4 text-xs">
                                            <a href="produtos.php?acao=editar&id=<?php echo $produto['id']; ?>" class="text-yellow-400 hover:text-yellow-300 mr-3" title="Editar"><i class="fas fa-edit"></i></a>
                                            <a href="produtos.php?acao=editar&id=<?php echo $produto['id']; ?>&abrir=modulos" class="text-blue-400 hover:text-blue-300 mr-3" title="Gerenciar módulos do produto"><i class="fas fa-puzzle-piece"></i></a>
                                            <a href="produtos.php?acao=excluir&id=<?php echo $produto['id']; ?>" class="text-red-400 hover:text-red-300" onclick="return confirm('Tem certeza que deseja excluir este produto? Esta ação não pode ser desfeita e pode afetar licenças existentes.');" title="Excluir"><i class="fas fa-trash"></i></a>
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
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_registros; ?> produtos)
                    </div>
                    <div class="flex items-center space-x-1 flex-wrap">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="produtos.php" class="inline">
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
                                <form method="post" action="produtos.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="produtos.php" class="inline">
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
            </div> <!-- Fim do glass principal da seção -->

            <!-- Modal para Adicionar/Editar Produto -->
            <div id="productModalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
            <div id="productModal" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
                <div class="bg-primary-light glass w-full max-w-lg rounded-lg shadow-xl max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center p-6 border-b border-gray-700">
                        <h3 id="productModalTitle" class="text-xl font-bold text-white"><?php echo $edit_mode ? 'Editar Produto' : 'Adicionar Novo Produto'; ?></h3>
                        <button id="closeProductModal" type="button" class="text-gray-400 hover:text-white text-2xl">&times;</button>
                    </div>
                    <form id="productForm" action="produtos.php" method="POST" class="p-6 overflow-y-auto modal-body-scrollable flex-grow" enctype="multipart/form-data">
                        <input type="hidden" name="acao" id="formAcaoProduct" value="<?php echo $edit_mode ? 'editar' : 'adicionar'; ?>">
                        <?php if ($edit_mode && $produto_para_editar): ?>
                            <input type="hidden" name="id_produto" id="formIdProduct" value="<?php echo htmlspecialchars($produto_para_editar['id']); ?>">
                        <?php else: ?>
                            <input type="hidden" name="id_produto" id="formIdProduct" value="">
                        <?php endif; ?>

                        <div class="mb-4">
                            <label class="block text-gray-400 mb-2" for="nome_modal">Nome do Produto <span class="text-accent-red">*</span></label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="nome_modal" name="nome" type="text" value="<?php echo htmlspecialchars($produto_para_editar['nome'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-4">
                            <label class="block text-gray-400 mb-2" for="versao_modal">Versão (Opcional)</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="versao_modal" name="versao" type="text" value="<?php echo htmlspecialchars($produto_para_editar['versao'] ?? ''); ?>">
                        </div>
                        <div class="mb-4">
                            <label class="block text-gray-400 mb-2" for="descricao_modal">Descrição (Opcional)</label>
                            <textarea class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="descricao_modal" name="descricao" rows="3"><?php echo htmlspecialchars($produto_para_editar['descricao'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="block text-gray-400 mb-2" for="modo_controle_licenca_modal">Modo de controlo (API / validação)</label>
                            <select class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="modo_controle_licenca_modal" name="modo_controle_licenca">
                                <?php
                                $modo_sel = $produto_para_editar['modo_controle_licenca'] ?? 'station';
                                foreach (['station' => 'Station (ativações / postos)', 'system' => 'System (datas + módulos)', 'volume' => 'Volume (quota por período)'] as $mk => $mlabel):
                                ?>
                                <option value="<?php echo htmlspecialchars($mk); ?>" <?php echo $modo_sel === $mk ? 'selected' : ''; ?>><?php echo htmlspecialchars($mlabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Modo volume: configure períodos em Detalhes da licença.</p>
                        </div>

                        <div class="mb-4">
                            <label class="block text-gray-400 mb-2" for="pacote_instalacao_upload_modal">Pacote de Instalação (ZIP, RAR, 7Z, EXE, MSI - Max 500MB)</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-yellow-500 file:text-black hover:file:bg-yellow-600" id="pacote_instalacao_upload_modal" name="pacote_instalacao_upload" type="file" accept=".zip,.rar,.7z,.exe,.msi">
                            <?php if ($edit_mode && !empty($produto_para_editar['pacote_instalacao'])): ?>
                                <p class="text-xs text-gray-400 mt-1">Pacote atual: <?php echo htmlspecialchars($produto_para_editar['pacote_instalacao']); ?>
                                    <label class="ml-2">
                                        <input type="checkbox" name="remover_pacote_atual" value="1" class="form-checkbox h-4 w-4 text-accent-red rounded focus:ring-accent-red focus:ring-opacity-50">
                                        <span class="text-xs text-gray-400">Remover</span>
                                    </label>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="mb-6">
                            <label class="flex items-center text-gray-300">
                                <input type="checkbox" id="ativo_modal" name="ativo" value="1" class="rounded text-accent-yellow focus:ring-accent-yellow focus:ring-opacity-50 h-5 w-5" <?php echo (isset($produto_para_editar['ativo']) && $produto_para_editar['ativo'] || !isset($produto_para_editar['ativo']) && !$edit_mode) ? 'checked' : ''; ?>>
                                <span class="ml-2">Produto Ativo (visível para novas licenças)</span>
                            </label>
                        </div>
                        <?php if ($edit_mode && !empty($produto_para_editar['id'])): ?>
                        <div class="mb-6 pt-4 border-t border-gray-700">
                            <label class="block text-gray-400 mb-2">Módulos do produto</label>
                            <p class="text-gray-500 text-sm mb-2">Os módulos associados a este produto aparecem nas telas de licença (Nova, Editar, Gerar em Lote) para o cliente escolher quantidades. Cadastre os módulos aqui.</p>
                            <p class="text-gray-400 text-sm mb-3"><span id="modulosProdutoCount"><?php echo count($modulos_produto_ids); ?></span> módulo(s) associado(s).</p>
                            <button type="button" id="btnAbrirModalModulosProduto" class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                                <i class="fas fa-puzzle-piece mr-2"></i> Gerenciar módulos do produto
                            </button>
                            <p class="text-gray-500 text-xs mt-2"><a href="modulos.php" class="text-yellow-500 hover:text-yellow-400">Cadastrar novos módulos no sistema</a></p>
                        </div>
                        <?php endif; ?>
                        <div class="mt-6 pt-6 border-t border-gray-700 flex items-center justify-end space-x-3">
                             <button type="button" id="cancelProductModal" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">
                                Cancelar
                            </button>
                            <button id="submitProductFormButton" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-plus'; ?> mr-2"></i>
                                <?php echo $edit_mode ? 'Atualizar Produto' : 'Adicionar Produto'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($edit_mode && !empty($produto_para_editar['id'])): ?>
            <!-- Modal: Gerenciar módulos do produto -->
            <div id="modalModulosProdutoOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40"></div>
            <div id="modalModulosProduto" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4">
                <div class="bg-primary-light glass w-full max-w-2xl rounded-lg shadow-xl max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center p-4 border-b border-gray-700">
                        <h3 class="text-xl font-bold text-white">Módulos do produto: <?php echo htmlspecialchars($produto_para_editar['nome'] . ($produto_para_editar['versao'] ? ' v' . $produto_para_editar['versao'] : '')); ?></h3>
                        <button type="button" id="closeModalModulosProduto" class="text-gray-400 hover:text-white text-2xl">&times;</button>
                    </div>
                    <form action="produtos.php" method="POST" class="p-6 overflow-y-auto flex-grow">
                        <input type="hidden" name="acao" value="salvar_modulos_produto">
                        <input type="hidden" name="id_produto" value="<?php echo (int)$produto_para_editar['id']; ?>">
                        <p class="text-gray-400 text-sm mb-4">Marque os módulos que fazem parte deste produto. Eles serão exibidos nas telas de licença para seleção e definição de quantidade.</p>
                        <?php if (!empty($modulos_todos)): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto border border-gray-600 rounded-lg p-3 bg-gray-800/50">
                            <?php foreach ($modulos_todos as $m): ?>
                            <label class="flex items-center text-gray-300 hover:bg-gray-700/50 rounded px-2 py-1 cursor-pointer">
                                <input type="checkbox" name="modulos_produto[]" value="<?php echo (int)$m['id']; ?>" class="form-checkbox h-4 w-4 text-accent-yellow rounded" <?php echo in_array($m['id'], $modulos_produto_ids) ? 'checked' : ''; ?>>
                                <span class="ml-2"><?php echo htmlspecialchars($m['nome']); ?></span>
                                <?php if (!empty($m['codigo'])): ?><span class="text-gray-500 text-xs ml-1">(<?php echo htmlspecialchars($m['codigo']); ?>)</span><?php endif; ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-gray-500 py-4">Nenhum módulo cadastrado no sistema. <a href="modulos.php" class="text-yellow-500 hover:text-yellow-400">Cadastrar módulos</a> primeiro.</p>
                        <?php endif; ?>
                        <div class="mt-6 pt-4 border-t border-gray-700 flex justify-end space-x-3">
                            <button type="button" id="cancelModalModulosProduto" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">Cancelar</button>
                            <button type="submit" class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:opacity-90 transition">
                                <i class="fas fa-save mr-2"></i> Salvar módulos
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var btnAbrir = document.getElementById('btnAbrirModalModulosProduto');
    var overlay = document.getElementById('modalModulosProdutoOverlay');
    var modal = document.getElementById('modalModulosProduto');
    var closeBtn = document.getElementById('closeModalModulosProduto');
    var cancelBtn = document.getElementById('cancelModalModulosProduto');

    function openModalModulosProduto() {
        if (overlay) { overlay.classList.remove('hidden'); overlay.style.display = 'block'; }
        if (modal) { modal.classList.remove('hidden'); modal.style.display = 'flex'; }
    }
    function closeModalModulosProduto() {
        if (modal) { modal.classList.add('hidden'); modal.style.display = ''; }
        if (overlay) { overlay.classList.add('hidden'); overlay.style.display = ''; }
    }

    if (btnAbrir) btnAbrir.addEventListener('click', openModalModulosProduto);
    if (closeBtn) closeBtn.addEventListener('click', closeModalModulosProduto);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModalModulosProduto);
    if (overlay) overlay.addEventListener('click', function(e) { if (e.target === overlay) closeModalModulosProduto(); });

    <?php if (isset($_GET['acao']) && $_GET['acao'] == 'editar' && isset($produto_para_editar) && $produto_para_editar): ?>
    if (typeof window.openProductModalInEditMode === 'function') window.openProductModalInEditMode();
    var urlParams = new URLSearchParams(window.location.search);
    if ((urlParams.get('msg') === 'modulos' || urlParams.get('abrir') === 'modulos') && modal) setTimeout(openModalModulosProduto, 500);
    <?php endif; ?>
});
</script>
