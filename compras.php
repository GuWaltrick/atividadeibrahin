<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Permissões do usuário (podem vir como JSON ou array)
$permissoes = $_SESSION['usuario']['permissoes'] ?? [];

if (is_string($permissoes)) {
    $permissoes = json_decode($permissoes, true) ?: [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Área de Compras</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <h1 class="mb-4">
                        <i class="fas fa-shopping-cart text-success"></i> Área de Compras
                    </h1>

                    <div class="d-flex flex-wrap justify-content-center gap-3 mb-4">
                        <?php if (!empty($permissoes['cadastrar_produto'])): ?>
                            <a href="cadastrar_produto.php" class="btn btn-success">
                                <i class="fas fa-plus"></i> Cadastrar Produto
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($permissoes['cadastrar_fornecedor'])): ?>
                            <a href="cadastrar_fornecedor.php" class="btn btn-success">
                                <i class="fas fa-truck"></i> Cadastrar Fornecedor
                            </a>
                        <?php endif; ?>
                    </div>

                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar ao Dashboard
                    </a>
                </div>
            </div>

            <div class="text-center mt-4 mb-3">
                <small class="text-muted">
                    ADS - Faculdade Fasipe Cuiabá - &copy; 2024
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
