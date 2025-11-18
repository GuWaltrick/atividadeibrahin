<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Verifica o ID do produto passado na URL
$produto_id = isset($_GET['id']) ? (int) $_GET['id'] : null;

if (empty($produto_id)) {
    $_SESSION['mensagem_erro'] = "Produto não encontrado.";
    header("Location: ver_produtos.php");
    exit();
}

// Alternar status ativo/inativo
if (isset($_GET['toggle_ativo'])) {
    $sqlToggle = "UPDATE produtos SET ativo = IF(ativo = 1, 0, 1) WHERE id = ?";
    $stmtToggle = $conn->prepare($sqlToggle);
    $stmtToggle->bind_param("i", $produto_id);

    if ($stmtToggle->execute()) {
        $_SESSION['mensagem_sucesso'] = "Status do produto atualizado com sucesso.";
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar o status do produto.";
    }

    $stmtToggle->close();
    header("Location: detalhes_produto.php?id=" . $produto_id);
    exit();
}

// Consulta para obter os detalhes do produto
$sql_produto = "SELECT * FROM produtos WHERE id = ?";
$stmtProd = $conn->prepare($sql_produto);
$stmtProd->bind_param("i", $produto_id);
$stmtProd->execute();
$result_produto = $stmtProd->get_result();

if ($result_produto && $result_produto->num_rows > 0) {
    $produto = $result_produto->fetch_assoc();
    $status = $produto['ativo'] == 1 ? "Ativo" : "Inativo";
} else {
    $stmtProd->close();
    $_SESSION['mensagem_erro'] = "Produto não encontrado.";
    header("Location: ver_produtos.php");
    exit();
}
$stmtProd->close();

// Consulta das movimentações
$sql_movimentacoes = "
    SELECT tipo, quantidade, data_movimentacao 
    FROM movimentacoes 
    WHERE produto_id = ? 
    ORDER BY data_movimentacao DESC
";
$stmtMov = $conn->prepare($sql_movimentacoes);
$stmtMov->bind_param("i", $produto_id);
$stmtMov->execute();
$result_movimentacoes = $stmtMov->get_result();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Produto</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome (se quiser ícones) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- Seu CSS global -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <!-- Mensagens -->
    <?php if (!empty($_SESSION['mensagem_sucesso'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['mensagem_sucesso']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
        <?php unset($_SESSION['mensagem_sucesso']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['mensagem_erro'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['mensagem_erro']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
        <?php unset($_SESSION['mensagem_erro']); ?>
    <?php endif; ?>

    <h1 class="h3 mb-4">
        Detalhes do Produto: <?= htmlspecialchars($produto['nome']); ?>
    </h1>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card shadow-sm mb-3">
                <div class="card-header">
                    Informações do Produto
                </div>
                <div class="card-body">
                    <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($produto['descricao'])); ?></p>
                    <p><strong>Preço:</strong> R$ <?= number_format((float)$produto['preco'], 2, ',', '.'); ?></p>

                    <?php if (!empty($produto['lote'])): ?>
                        <p><strong>Lote:</strong> <?= htmlspecialchars($produto['lote']); ?></p>
                    <?php endif; ?>

                    <?php if (!empty($produto['data_validade'])): ?>
                        <p><strong>Data de Validade:</strong>
                            <?= date('d/m/Y', strtotime($produto['data_validade'])); ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($produto['fornecedor'])): ?>
                        <p><strong>Fornecedor:</strong> <?= htmlspecialchars($produto['fornecedor']); ?></p>
                    <?php endif; ?>

                    <p>
                        <strong>Status:</strong>
                        <span class="badge <?= $produto['ativo'] == 1 ? 'bg-success' : 'bg-secondary'; ?>">
                            <?= $status; ?>
                        </span>
                    </p>

                    <a href="detalhes_produto.php?id=<?= $produto_id; ?>&toggle_ativo=1"
                       class="btn <?= $produto['ativo'] == 1 ? 'btn-danger' : 'btn-success'; ?> mt-2">
                        <?= $produto['ativo'] == 1 ? 'Inativar Produto' : 'Ativar Produto'; ?>
                    </a>

                    <a href="ver_produtos.php" class="btn btn-outline-secondary mt-2 ms-2">
                        Voltar para Lista de Produtos
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header">
                    Movimentações de Estoque
                </div>
                <div class="card-body">
                    <?php if ($result_movimentacoes && $result_movimentacoes->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tipo</th>
                                        <th>Quantidade</th>
                                        <th>Data da Movimentação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php while ($mov = $result_movimentacoes->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($mov['tipo']); ?></td>
                                        <td><?= (int) $mov['quantidade']; ?></td>
                                        <td><?= date('d/m/Y H:i:s', strtotime($mov['data_movimentacao'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="mb-0">Nenhuma movimentação encontrada para este produto.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mt-4">
        <small class="text-muted">
            ADS - Faculdade Fasipe Cuiabá - &copy; 2024
        </small>
    </div>
</div>

<?php
$stmtMov->close();
$conn->close();
?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
