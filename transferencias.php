<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

$usuario    = $_SESSION['usuario'];
$permissoes = is_array($usuario['permissoes'] ?? null)
    ? $usuario['permissoes']
    : (is_string($usuario['permissoes'] ?? null) ? json_decode($usuario['permissoes'], true) : []);
$is_admin   = ($usuario['tipo'] ?? '') === 'admin';

// Geração da Nota Fiscal (NF)
function gerarNumeroNF($conn) {
    $nf_sql = "SELECT MAX(numero_nf) AS max_nf FROM notas_fiscais";
    $nf_result = $conn->query($nf_sql);

    if ($nf_result && $nf_result->num_rows > 0) {
        $nf_row  = $nf_result->fetch_assoc();
        $novo_nf = (int)$nf_row['max_nf'] + 1;
    } else {
        $novo_nf = 1; // Caso não exista nenhum registro, começa do 1
    }

    $insere_nf_sql = "INSERT INTO notas_fiscais (numero_nf) VALUES ($novo_nf)";
    $conn->query($insere_nf_sql);

    return str_pad($novo_nf, 5, '0', STR_PAD_LEFT);
}

$mensagens_sucesso = [];
$mensagens_erro    = [];

// Processamento da transferência de múltiplos produtos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['produtos'])) {
    $estoque_origem_id  = (int)($_POST['estoque_origem_id'] ?? 0);
    $estoque_destino_id = (int)($_POST['estoque_destino_id'] ?? 0);
    $observacao         = trim($_POST['observacao'] ?? '');
    $usuario_nome       = $usuario['nome'] ?? 'Sistema';

    if (!$estoque_origem_id || !$estoque_destino_id) {
        $mensagens_erro[] = "Selecione o estoque de origem e o de destino.";
    } elseif ($estoque_origem_id == $estoque_destino_id) {
        $mensagens_erro[] = "O estoque de origem e destino não podem ser iguais.";
    } else {
        $numero_nf = gerarNumeroNF($conn);
        $transferencia_realizada = false;

        foreach ($_POST['produtos'] as $produto) {
            $produto_id = (int)$produto['id'];
            $quantidade = (int)$produto['quantidade'];

            if ($quantidade <= 0) {
                $mensagens_erro[] = "Quantidade inválida para o produto ID {$produto_id}.";
                continue;
            }

            // Verificação de quantidade no estoque de origem
            $verifica_sql = "SELECT quantidade FROM estoque WHERE produto_id = ? AND localizacao_id = ?";
            $stmt_verifica = $conn->prepare($verifica_sql);
            $stmt_verifica->bind_param("ii", $produto_id, $estoque_origem_id);
            $stmt_verifica->execute();
            $verifica_result = $stmt_verifica->get_result();

            if ($verifica_result && $verifica_result->num_rows > 0) {
                $row_origem = $verifica_result->fetch_assoc();

                if ((int)$row_origem['quantidade'] >= $quantidade) {
                    // Inicia transação para este produto
                    $conn->begin_transaction();
                    try {
                        // Atualizar origem
                        $sql_upd_origem = "UPDATE estoque 
                                           SET quantidade = quantidade - ? 
                                           WHERE produto_id = ? AND localizacao_id = ?";
                        $stmt_upd_origem = $conn->prepare($sql_upd_origem);
                        $stmt_upd_origem->bind_param("iii", $quantidade, $produto_id, $estoque_origem_id);
                        $stmt_upd_origem->execute();

                        // Verificar se destino já possui o produto
                        $sql_ver_dest = "SELECT quantidade FROM estoque WHERE produto_id = ? AND localizacao_id = ?";
                        $stmt_ver_dest = $conn->prepare($sql_ver_dest);
                        $stmt_ver_dest->bind_param("ii", $produto_id, $estoque_destino_id);
                        $stmt_ver_dest->execute();
                        $res_dest = $stmt_ver_dest->get_result();

                        if ($res_dest && $res_dest->num_rows > 0) {
                            $sql_upd_dest = "UPDATE estoque 
                                             SET quantidade = quantidade + ? 
                                             WHERE produto_id = ? AND localizacao_id = ?";
                            $stmt_upd_dest = $conn->prepare($sql_upd_dest);
                            $stmt_upd_dest->bind_param("iii", $quantidade, $produto_id, $estoque_destino_id);
                            $stmt_upd_dest->execute();
                        } else {
                            $sql_ins_dest = "INSERT INTO estoque (produto_id, localizacao_id, quantidade) 
                                             VALUES (?, ?, ?)";
                            $stmt_ins_dest = $conn->prepare($sql_ins_dest);
                            $stmt_ins_dest->bind_param("iii", $produto_id, $estoque_destino_id, $quantidade);
                            $stmt_ins_dest->execute();
                        }

                        // Registra movimentação de saída (NF Saída)
                        $sql_mov_saida = "INSERT INTO movimentacoes 
                            (produto_id, quantidade, tipo, observacao, usuario, data_movimentacao, numero_nf, estoque_origem_id, estoque_destino_id)
                            VALUES (?, ?, 'NF Saída', ?, ?, NOW(), ?, ?, NULL)";
                        $stmt_mov_saida = $conn->prepare($sql_mov_saida);
                        $stmt_mov_saida->bind_param(
                            "iisssi",
                            $produto_id,
                            $quantidade,
                            $observacao,
                            $usuario_nome,
                            $numero_nf,
                            $estoque_origem_id
                        );
                        $stmt_mov_saida->execute();

                        // Registra movimentação de entrada (NF Entrada)
                        $sql_mov_entrada = "INSERT INTO movimentacoes 
                            (produto_id, quantidade, tipo, observacao, usuario, data_movimentacao, numero_nf, estoque_origem_id, estoque_destino_id)
                            VALUES (?, ?, 'NF Entrada', ?, ?, NOW(), ?, NULL, ?)";
                        $stmt_mov_entrada = $conn->prepare($sql_mov_entrada);
                        $stmt_mov_entrada->bind_param(
                            "iisssi",
                            $produto_id,
                            $quantidade,
                            $observacao,
                            $usuario_nome,
                            $numero_nf,
                            $estoque_destino_id
                        );
                        $stmt_mov_entrada->execute();

                        $conn->commit();
                        $transferencia_realizada = true;
                        $mensagens_sucesso[] = "Transferência do produto ID {$produto_id} realizada (Qtd: {$quantidade}).";

                    } catch (Exception $e) {
                        $conn->rollback();
                        $mensagens_erro[] = "Erro ao transferir produto ID {$produto_id}: " . $e->getMessage();
                    }
                } else {
                    $mensagens_erro[] = "Quantidade insuficiente para o produto ID {$produto_id} no estoque de origem.";
                }
            } else {
                $mensagens_erro[] = "Produto ID {$produto_id} não encontrado no estoque de origem.";
            }
        }

        if ($transferencia_realizada) {
            $mensagens_sucesso[] = "Transferência finalizada com sucesso! Nota Fiscal: <strong>NF-{$numero_nf}</strong>.";
        }
    }
}

// Carregamento de produtos e estoques
$produto_sql    = "SELECT id, nome FROM produtos WHERE ativo = 1 ORDER BY nome";
$produtos_result = $conn->query($produto_sql);

$estoques_sql   = "SELECT id, descricao FROM localizacao ORDER BY descricao";
$estoques_result = $conn->query($estoques_sql);
$estoques       = $estoques_result ? $estoques_result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Transferência de Produtos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<!-- Navbar padrão -->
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

                <!-- Estoque / Movimentações -->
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

                <!-- Usuários (admin/permissão) -->
                <?php if ($is_admin || !empty($permissoes['cadastrar_usuario'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="cadastrar_usuario.php">Usuários</a>
                    </li>
                <?php endif; ?>
            </ul>

            <span class="navbar-text me-3">
                <?= htmlspecialchars($usuario['nome'] ?? '') ?>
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
                            <?php foreach ($estoques as $row): ?>
                                <option value="<?= (int)$row['id'] ?>">
                                    <?= htmlspecialchars($row['descricao']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="estoque_destino_id" class="form-label">Estoque de Destino:</label>
                        <select id="estoque_destino_id" name="estoque_destino_id" class="form-select" required>
                            <option value="">Selecione o estoque de destino</option>
                            <?php foreach ($estoques as $row): ?>
                                <option value="<?= (int)$row['id'] ?>">
                                    <?= htmlspecialchars($row['descricao']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="observacao" class="form-label">Observação (opcional):</label>
                    <input type="text" id="observacao" name="observacao" class="form-control">
                </div>

                <h5 class="mt-4 mb-3">Produtos para Transferência</h5>

                <div id="produtos-selecionados" class="mb-3"></div>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="adicionarProduto()">
                    + Adicionar Produto
                </button>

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

<script>
    const produtosDisponiveis = <?php
        // gera array de produtos para o JS
        $lista_produtos = $produtos_result ? $produtos_result->fetch_all(MYSQLI_ASSOC) : [];
        echo json_encode($lista_produtos);
    ?>;

    let produtoIndex = 0;

    function adicionarProduto() {
        const container = document.getElementById("produtos-selecionados");

        const row = document.createElement("div");
        row.classList.add("row", "g-2", "align-items-end", "mb-2");

        // Select de produto
        const colProduto = document.createElement("div");
        colProduto.classList.add("col-md-8");
        const labelProduto = document.createElement("label");
        labelProduto.classList.add("form-label");
        labelProduto.textContent = "Produto:";
        const selectProduto = document.createElement("select");
        selectProduto.classList.add("form-select");
        selectProduto.name = `produtos[${produtoIndex}][id]`;
        selectProduto.required = true;
        selectProduto.innerHTML = '<option value="">Selecione um produto</option>';
        produtosDisponiveis.forEach(p => {
            selectProduto.innerHTML += `<option value="${p.id}">${p.nome}</option>`;
        });
        colProduto.appendChild(labelProduto);
        colProduto.appendChild(selectProduto);

        // Quantidade
        const colQtd = document.createElement("div");
        colQtd.classList.add("col-md-3");
        const labelQtd = document.createElement("label");
        labelQtd.classList.add("form-label");
        labelQtd.textContent = "Quantidade:";
        const inputQtd = document.createElement("input");
        inputQtd.type = "number";
        inputQtd.classList.add("form-control");
        inputQtd.name = `produtos[${produtoIndex}][quantidade]`;
        inputQtd.min = 1;
        inputQtd.required = true;
        colQtd.appendChild(labelQtd);
        colQtd.appendChild(inputQtd);

        // Botão remover
        const colRemove = document.createElement("div");
        colRemove.classList.add("col-md-1", "text-center");
        const btnRemove = document.createElement("button");
        btnRemove.type = "button";
        btnRemove.classList.add("btn", "btn-sm", "btn-outline-danger");
        btnRemove.textContent = "X";
        btnRemove.onclick = () => container.removeChild(row);
        colRemove.appendChild(btnRemove);

        row.appendChild(colProduto);
        row.appendChild(colQtd);
        row.appendChild(colRemove);

        container.appendChild(row);
        produtoIndex++;
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
