<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Consulta fornecedores com contagem de produtos vinculados
$sql = "
    SELECT f.*,
           (SELECT COUNT(*) FROM produtos p WHERE p.fornecedor_id = f.id) AS total_produtos
    FROM fornecedores f
    ORDER BY f.nome
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Lista de Fornecedores</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome (opcional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- Seu CSS global -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4 text-center text-success">
        <i class="fas fa-truck"></i> Lista de Fornecedores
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
                                <th>CNPJ</th>
                                <th>Telefone</th>
                                <th>Responsável</th>
                                <th>Produtos Vinculados</th>
                                <th style="width: 180px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nome']); ?></td>
                                <td><?= htmlspecialchars($row['cnpj']); ?></td>
                                <td><?= htmlspecialchars($row['telefone']); ?></td>
                                <td><?= htmlspecialchars($row['responsavel']); ?></td>
                                <td><?= (int) $row['total_produtos']; ?></td>
                                <td>
                                    <div class="d-flex gap-2 justify-content-center">
                                        <a class="btn btn-warning btn-sm"
                                           href="editar_fornecedor.php?id=<?= (int) $row['id']; ?>">
                                            ✏️ Editar
                                        </a>

                                        <?php if ((int)$row['total_produtos'] === 0): ?>
                                            <a class="btn btn-danger btn-sm"
                                               href="remover_fornecedor.php?id=<?= (int) $row['id']; ?>"
                                               onclick="return confirm('Tem certeza que deseja excluir este fornecedor?');">
                                                🗑️ Excluir
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm" disabled
                                                    title="Fornecedor vinculado a produtos, não pode ser excluído.">
                                                🗑️ Excluir
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="mb-0 text-center">Nenhum fornecedor cadastrado.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="cadastrar_fornecedor.php" class="btn btn-outline-success">
            ← Voltar para Cadastro de Fornecedor
        </a>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
