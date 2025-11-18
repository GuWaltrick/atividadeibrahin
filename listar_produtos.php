<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Processa ativação e inativação via GET
if (isset($_GET['acao'], $_GET['id'])) {
    $id   = (int) $_GET['id'];
    $acao = $_GET['acao'] === 'inativar' ? 0 : 1;

    if ($id > 0) {
        $sqlUpdate = "UPDATE produtos SET ativo = ? WHERE id = ?";
        $stmtUp    = $conn->prepare($sqlUpdate);

        if ($stmtUp) {
            $stmtUp->bind_param("ii", $acao, $id);
            if ($stmtUp->execute()) {
                $_SESSION['mensagem_sucesso'] = $acao
                    ? "Produto #{$id} ativado com sucesso."
                    : "Produto #{$id} inativado com sucesso.";
            } else {
                $_SESSION['mensagem_erro'] = "Erro ao atualizar status do produto.";
            }
            $stmtUp->close();
        } else {
            $_SESSION['mensagem_erro'] = "Erro ao preparar atualização de status.";
        }
    } else {
        $_SESSION['mensagem_erro'] = "ID de produto inválido.";
    }

    header("Location: listar_produtos.php");
    exit();
}

// Busca produtos
$sql = "SELECT p.id, p.nome, p.preco, p.estoque_minimo, p.estoque_maximo, p.ativo,
               f.nome AS fornecedor
        FROM produtos p
        LEFT JOIN fornecedores f ON p.fornecedor_id = f.id
        ORDER BY p.nome";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Lista de Produtos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome (opcional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Seu CSS global -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="h3 text-center text-success mb-4">
        📦 Produtos Cadastrados
    </h1>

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

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-success">
                            <tr>
                                <th>Nome</th>
                                <th>Preço (R$)</th>
                                <th>Fornecedor</th>
                                <th>Estoque Mínimo</th>
                                <th>Estoque Máximo</th>
                                <th>Status</th>
                                <th style="width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nome']); ?></td>
                                <td><?= number_format((float)$row['preco'], 2, ',', '.'); ?></td>
                                <td><?= htmlspecialchars($row['fornecedor'] ?? 'Não definido'); ?></td>
                                <td><?= (int) $row['estoque_minimo']; ?></td>
                                <td><?= (int) $row['estoque_maximo']; ?></td>
                                <td>
                                    <?php if ($row['ativo']): ?>
                                        <span class="badge bg-success">Ativo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inativo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                                        <a class="btn btn-warning btn-sm"
                                           href="editar_produto.php?id=<?= (int)$row['id']; ?>">
                                            ✏️ Editar
                                        </a>

                                        <?php if ($row['ativo']): ?>
                                            <a class="btn btn-outline-danger btn-sm"
                                               href="listar_produtos.php?acao=inativar&id=<?= (int)$row['id']; ?>"
                                               onclick="return confirm('Deseja realmente inativar este produto?');">
                                                🚫 Inativar
                                            </a>
                                        <?php else: ?>
                                            <a class="btn btn-outline-success btn-sm"
                                               href="listar_produtos.php?acao=ativar&id=<?= (int)$row['id']; ?>">
                                                ✅ Ativar
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="mb-0 text-center">Nenhum produto cadastrado.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="cadastrar_produto.php" class="btn btn-outline-success">
            ← Voltar para Cadastro de Produto
        </a>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
