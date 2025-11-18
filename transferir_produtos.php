<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

// Exibir erros para depuração (pode desativar em produção)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$usuario    = $_SESSION['usuario'];
$usuarioNome = $usuario['nome'] ?? 'Sistema';
$is_admin   = ($usuario['tipo'] ?? '') === 'admin';
$permissoes = is_array($usuario['permissoes'] ?? null)
    ? $usuario['permissoes']
    : (is_string($usuario['permissoes'] ?? null) ? json_decode($usuario['permissoes'], true) : []);

// Função para gerar número de NF
function gerarNumeroNF($conn) {
    $nf_sql    = "SELECT MAX(numero_nf) AS max_nf FROM notas_fiscais";
    $nf_result = $conn->query($nf_sql);

    if ($nf_result && $nf_result->num_rows > 0) {
        $nf_row  = $nf_result->fetch_assoc();
        $max_nf  = (int)($nf_row['max_nf'] ?? 0);
        $novo_nf = $max_nf + 1;
    } else {
        $novo_nf = 1;
    }

    $insere_nf_sql = "INSERT INTO notas_fiscais (numero_nf) VALUES (?)";
    $stmt          = $conn->prepare($insere_nf_sql);
    $stmt->bind_param("i", $novo_nf);
    if (!$stmt->execute()) {
        throw new Exception("Erro ao inserir número de NF: " . $stmt->error);
    }

    return $novo_nf;
}

$mensagens_sucesso = [];
$mensagens_erro    = [];

// Processamento da transferência de produtos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['transferir'], $_POST['produtos'])) {

    $produtos          = $_POST['produtos'];
    $estoque_origem_id = (int)($_POST['estoque_origem_id'] ?? 0);
    $estoque_destino_id= (int)($_POST['estoque_destino_id'] ?? 0);
    $observacao        = trim($_POST['observacao'] ?? '');

    if (!$estoque_origem_id || !$estoque_destino_id) {
        $mensagens_erro[] = "Selecione o estoque de origem e o de destino.";
    } elseif ($estoque_origem_id === $estoque_destino_id) {
        $mensagens_erro[] = "O estoque de origem e destino não podem ser iguais.";
    } else {
        try {
            $numero_nf = gerarNumeroNF($conn);
            $transferencia_realizada = false;

            foreach ($produtos as $produto) {
                $produto_id = (int)($produto['id'] ?? 0);
                $quantidade = (int)($produto['quantidade'] ?? 0);

                if ($produto_id <= 0 || $quantidade <= 0) {
                    $mensagens_erro[] = "Produto ou quantidade inválidos em uma das linhas.";
                    continue;
                }

                // Verificar quantidade no estoque de origem
                $verifica_sql = "SELECT quantidade 
                                 FROM estoque 
                                 WHERE produto_id = ? AND localizacao_id = ?";
                $stmt_ver = $conn->prepare($verifica_sql);
                $stmt_ver->bind_param("ii", $produto_id, $estoque_origem_id);
                $stmt_ver->execute();
                $res_ver = $stmt_ver->get_result();

                if (!$res_ver || $res_ver->num_rows === 0) {
                    $mensagens_erro[] = "Produto ID $produto_id não encontrado no estoque de origem.";
                    continue;
                }

                $row_origem = $res_ver->fetch_assoc();
                if ((int)$row_origem['quantidade'] < $quantidade) {
                    $mensagens_erro[] = "Quantidade insuficiente para o produto ID $produto_id no estoque de origem.";
                    continue;
                }

                // Transação para esse produto
                $conn->begin_transaction();
                try {
                    // Atualizar origem
                    $upd_origem_sql = "UPDATE estoque 
                                       SET quantidade = quantidade - ? 
                                       WHERE produto_id = ? AND localizacao_id = ?";
                    $stmt_upd_origem = $conn->prepare($upd_origem_sql);
                    $stmt_upd_origem->bind_param("iii", $quantidade, $produto_id, $estoque_origem_id);
                    $stmt_upd_origem->execute();

                    // Verificar destino
                    $ver_dest_sql = "SELECT quantidade FROM estoque 
                                     WHERE produto_id = ? AND localizacao_id = ?";
                    $stmt_ver_dest = $conn->prepare($ver_dest_sql);
                    $stmt_ver_dest->bind_param("ii", $produto_id, $estoque_destino_id);
                    $stmt_ver_dest->execute();
                    $res_dest = $stmt_ver_dest->get_result();

                    if ($res_dest && $res_dest->num_rows > 0) {
                        $upd_dest_sql = "UPDATE estoque 
                                         SET quantidade = quantidade + ? 
                                         WHERE produto_id = ? AND localizacao_id = ?";
                        $stmt_upd_dest = $conn->prepare($upd_dest_sql);
                        $stmt_upd_dest->bind_param("iii", $quantidade, $produto_id, $estoque_destino_id);
                        $stmt_upd_dest->execute();
                    } else {
                        $ins_dest_sql = "INSERT INTO estoque (produto_id, localizacao_id, quantidade) 
                                         VALUES (?, ?, ?)";
                        $stmt_ins_dest = $conn->prepare($ins_dest_sql);
                        $stmt_ins_dest->bind_param("iii", $produto_id, $estoque_destino_id, $quantidade);
                        $stmt_ins_dest->execute();
                    }

                    // Registra movimentação de saída
                    $mov_saida_sql = "INSERT INTO movimentacoes 
                        (produto_id, quantidade, tipo, observacao, usuario, data_movimentacao, numero_nf, estoque_origem_id, estoque_destino_id)
                        VALUES (?, ?, 'NF Saída', ?, ?, NOW(), ?, ?, NULL)";
                    $stmt_mov_saida = $conn->prepare($mov_saida_sql);
                    $stmt_mov_saida->bind_param(
                        "iissii",
                        $produto_id,
                        $quantidade,
                        $observacao,
                        $usuarioNome,
                        $numero_nf,
                        $estoque_origem_id
                    );
                    $stmt_mov_saida->execute();

                    // Registra movimentação de entrada
                    $mov_entrada_sql = "INSERT INTO movimentacoes 
                        (produto_id, quantidade, tipo, observacao, usuario, data_movimentacao, numero_nf, estoque_origem_id, estoque_destino_id)
                        VALUES (?, ?, 'NF Entrada', ?, ?, NOW(), ?, NULL, ?)";
                    $stmt_mov_entrada = $conn->prepare($mov_entrada_sql);
                    $stmt_mov_entrada->bind_param(
                        "iissii",
                        $produto_id,
                        $quantidade,
                        $observacao,
                        $usuarioNome,
                        $numero_nf,
                        $estoque_destino_id
                    );
                    $stmt_mov_entrada->execute();

                    $conn->commit();
                    $transferencia_realizada = true;
                    $mensagens_sucesso[] = "Transferência do produto ID $produto_id realizada (Qtd: $quantidade).";

                } catch (Exception $e) {
                    $conn->rollback();
                    $mensagens_erro[] = "Erro ao transferir produto ID $produto_id: " . $e->getMessage();
                }
            }

            if ($transferencia_realizada) {
                $mensagens_sucesso[] = "Transferência concluída! Nota Fiscal: <strong>NF " . str_pad($numero_nf, 5, '0', STR_PAD_LEFT) . "</strong>.";
            }
        } catch (Exception $e) {
            $mensagens_erro[] = "Erro geral na transferência: " . $e->getMessage();
        }
    }
}

// Buscar estoques (carrega tudo em array para poder usar mais de uma vez)
$estoques_sql    = "SELECT id, descricao FROM localizacao ORDER BY descricao";
$estoques_result = $conn->query($estoques_sql);
$estoques        = $estoques_result ? $estoques_result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transferência de Produtos</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .product-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
        }
        .suggestions {
            background: #fff;
            border: 1px solid #ccc;
            max-height: 150px;
            overflow-y: auto;
            position: absolute;
            z-index: 1000;
            width: 100%;
        }
        .suggestion-item {
            padding: 8px;
            cursor: pointer;
        }
        .suggestion-item:hover {
            background: #f1f1f1;
        }
    </style>
    <script>
        async function searchProduct(input, index) {
            const query = input.value.trim();
            const sugDiv = document.getElementById(`suggestions-${index}`);

            if (query.length < 1) {
                sugDiv.innerHTML = '';
                return;
            }

            try {
                const response = await fetch(`search_product.php?query=${encodeURIComponent(query)}`);
                const suggestions = await response.json();

                let html = '';
                suggestions.forEach(suggestion => {
                    html += `<div class="suggestion-item"
                                onclick="selectProduct('${suggestion.id}', '${suggestion.nome.replace(/'/g, "\\'")}', ${index})">
                                ${suggestion.id} - ${suggestion.nome}
                             </div>`;
                });
                sugDiv.innerHTML = html;
            } catch (e) {
                console.error(e);
            }
        }

        function selectProduct(id, nome, index) {
            document.getElementById(`product-id-${index}`).value   = id;
            document.getElementById(`product-name-${index}`).value = `${id} - ${nome}`;
            document.getElementById(`suggestions-${index}`).innerHTML = '';
        }

        function addProduct() {
            const productSection = document.getElementById('product-section');
            const index          = document.querySelectorAll('.product-row').length;

            const row = document.createElement('div');
            row.classList.add('product-row', 'position-relative');

            row.innerHTML = `
                <input type="hidden" name="produtos[${index}][id]" id="product-id-${index}" required>
                
                <div class="flex-grow-1 position-relative">
                    <input type="text" 
                           class="form-control"
                           name="produtos[${index}][busca]" 
                           id="product-name-${index}" 
                           oninput="searchProduct(this, ${index})" 
                           placeholder="Digite o nome ou ID do produto" 
                           required>
                    <div id="suggestions-${index}" class="suggestions"></div>
                </div>

                <div style="width: 120px;">
                    <input type="number" 
                           class="form-control"
                           name="produtos[${index}][quantidade]" 
                           placeholder="Qtd." 
                           required min="1">
                </div>

                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeProduct(this)">X</button>
            `;

            productSection.appendChild(row);
        }

        function removeProduct(button) {
            button.parentElement.remove();
        }
    </script>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Sistema de Estoque</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPrincipal" aria-controls="navbarPrincipal" aria-expanded="false" aria-label="Alternar navegação">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarPrincipal">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <!-- Dashboard -->
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                </li>

                <!-- Compras -->
                <li class="nav-item">
                    <a class="nav-link" href="compras.php">Compras</a>
                </li>

                <!-- Estoque -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Estoque
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="movimentacoes.php">Movimentações</a></li>
                        <li><a class="dropdown-item" href="transferencia_produtos.php">Transferência direta</a></li>
                        <li><a class="dropdown-item" href="solicitar_transferencia.php">Solicitar Transferência</a></li>
                        <li><a class="dropdown-item" href="ver_solicitacoes.php">Solicitações Pendentes</a></li>
                        <li><a class="dropdown-item" href="consulta_estoque.php">Consulta de Estoque</a></li>
                    </ul>
                </li>

                <!-- Relatórios -->
                <?php if (!empty($permissoes['relatorios'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="relatorios.php">Relatórios</a>
                    </li>
                <?php endif; ?>

                <!-- Usuários -->
                <?php if ($is_admin || !empty($permissoes['cadastrar_usuario'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="cadastrar_usuario.php">Usuários</a>
                    </li>
                <?php endif; ?>
            </ul>

            <span class="navbar-text me-3">
                <?= htmlspecialchars($usuarioNome) ?>
            </span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Sair</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <h1 class="text-center mb-4">Transferência de Produtos</h1>

    <!-- Mensagens -->
    <?php if (!empty($mensagens_sucesso)): ?>
        <div class="alert alert-success">
            <ul class="mb-0">
                <?php foreach ($mensagens_sucesso as $msg): ?>
                    <li><?= $msg ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($mensagens_erro)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($mensagens_erro as $msg): ?>
                    <li><?= htmlspecialchars($msg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="estoque_origem_id" class="form-label">Estoque de Origem:</label>
                        <select id="estoque_origem_id" name="estoque_origem_id" class="form-select" required>
                            <option value="">Selecione o estoque de origem</option>
                            <?php foreach ($estoques as $estoque): ?>
                                <option value="<?= (int)$estoque['id'] ?>">
                                    <?= htmlspecialchars($estoque['descricao']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="estoque_destino_id" class="form-label">Estoque de Destino:</label>
                        <select id="estoque_destino_id" name="estoque_destino_id" class="form-select" required>
                            <option value="">Selecione o estoque de destino</option>
                            <?php foreach ($estoques as $estoque): ?>
                                <option value="<?= (int)$estoque['id'] ?>">
                                    <?= htmlspecialchars($estoque['descricao']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="observacao" class="form-label">Observação (opcional):</label>
                    <input type="text" id="observacao" name="observacao" class="form-control" placeholder="Digite alguma observação">
                </div>

                <h5 class="mt-4 mb-2">Produtos para Transferência</h5>
                <p class="text-muted">Digite o nome ou ID, escolha na lista e informe a quantidade.</p>

                <div id="product-section">
                    <!-- Primeira linha -->
                    <div class="product-row position-relative">
                        <input type="hidden" name="produtos[0][id]" id="product-id-0" required>

                        <div class="flex-grow-1 position-relative">
                            <input type="text"
                                   class="form-control"
                                   name="produtos[0][busca]"
                                   id="product-name-0"
                                   oninput="searchProduct(this, 0)"
                                   placeholder="Digite o nome ou ID do produto"
                                   required>
                            <div id="suggestions-0" class="suggestions"></div>
                        </div>

                        <div style="width: 120px;">
                            <input type="number"
                                   class="form-control"
                                   name="produtos[0][quantidade]"
                                   placeholder="Qtd."
                                   required min="1">
                        </div>

                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addProduct()">+</button>
                    </div>
                </div>

                <div class="mt-4 text-center">
                    <button type="submit" name="transferir" class="btn btn-success px-4">
                        Confirmar Transferência
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="mt-3 text-center">
        <a href="dashboard.php" class="btn btn-link">← Voltar ao Dashboard</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
