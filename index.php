<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Permissões podem vir como JSON ou array
$permissoes = $_SESSION['usuario']['permissoes'] ?? [];
if (is_string($permissoes)) {
    $permissoes = json_decode($permissoes, true) ?: [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Sistema de Estoque</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- Seu CSS global, se tiver -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <div class="text-center mb-4">
        <h1 class="h3">
            Bem-vindo ao Estoque <i class="fas fa-warehouse text-success"></i>
        </h1>
        <p class="text-muted mb-0">
            Selecione uma área para começar.
        </p>
    </div>

    <!-- Gerenciamento de Cadastros -->
    <section class="mb-4">
        <h2 class="h5 text-center mb-3">Gerenciamento de Cadastros</h2>
        <div class="row g-3 justify-content-center">
            <div class="col-md-4 col-sm-6">
                <a href="compras.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="fas fa-shopping-cart fa-lg mb-2"></i>
                    Compras
                </a>
            </div>

            <div class="col-md-4 col-sm-6">
                <?php if (!empty($permissoes['cadastrar_usuario'])): ?>
                    <a href="cadastrar_usuario.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                        <i class="fas fa-user-plus fa-lg mb-2"></i>
                        Cadastrar Usuário
                    </a>
                <?php else: ?>
                    <button type="button"
                            class="btn btn-outline-secondary w-100 d-flex flex-column align-items-center justify-content-center py-3"
                            onclick="acessoBloqueado()">
                        <i class="fas fa-user-plus fa-lg mb-2"></i>
                        Cadastrar Usuário
                    </button>
                <?php endif; ?>
            </div>

            <div class="col-md-4 col-sm-6">
                <a href="ver_produtos.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="fas fa-list fa-lg mb-2"></i>
                    Ver Produtos
                </a>
            </div>
        </div>
    </section>

    <!-- Operações Logísticas -->
    <section class="mb-4">
        <h2 class="h5 text-center mb-3">Operações Logísticas</h2>
        <div class="row g-3 justify-content-center">
            <div class="col-md-3 col-sm-6">
                <?php if (!empty($permissoes['entrada_produtos_externos'])): ?>
                    <a href="entrada_produto.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                        <i class="fas fa-arrow-down fa-lg mb-2"></i>
                        Entrada de Produtos
                    </a>
                <?php else: ?>
                    <button type="button"
                            class="btn btn-outline-secondary w-100 d-flex flex-column align-items-center justify-content-center py-3"
                            onclick="acessoBloqueado()">
                        <i class="fas fa-arrow-down fa-lg mb-2"></i>
                        Entrada de Produtos
                    </button>
                <?php endif; ?>
            </div>

            <div class="col-md-3 col-sm-6">
                <a href="movimentacoes.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="fas fa-exchange-alt fa-lg mb-2"></i>
                    Movimentações
                </a>
            </div>

            <div class="col-md-3 col-sm-6">
                <a href="solicitar_transferencia.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="fas fa-arrow-right fa-lg mb-2"></i>
                    Solicitar Transferência
                </a>
            </div>

            <div class="col-md-3 col-sm-6">
                <a href="ver_solicitacoes.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="fas fa-tasks fa-lg mb-2"></i>
                    Solicitações Pendentes
                </a>
            </div>
        </div>
    </section>

    <!-- Gestão de Cotações -->
    <section class="mb-4">
        <h2 class="h5 text-center mb-3">Gestão de Cotações</h2>
        <div class="row g-3 justify-content-center">
            <div class="col-md-4 col-sm-6">
                <a href="pedido_orcamento.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="fas fa-envelope-open-text fa-lg mb-2"></i>
                    Pedido de Orçamento
                </a>
            </div>
            <div class="col-md-4 col-sm-6">
                <a href="cadastrar_orcamento.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="fas fa-clipboard-check fa-lg mb-2"></i>
                    Cadastro de Orçamento
                </a>
            </div>
        </div>
    </section>

    <!-- Relatórios -->
    <section class="mb-4">
        <h2 class="h5 text-center mb-3">Relatórios</h2>
        <div class="row g-3 justify-content-center">
            <div class="col-md-4 col-sm-6">
                <?php if (!empty($permissoes['relatorios'])): ?>
                    <a href="relatorios.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center justify-content-center py-3">
                        <i class="fas fa-file-alt fa-lg mb-2"></i>
                        Relatórios
                    </a>
                <?php else: ?>
                    <button type="button"
                            class="btn btn-outline-secondary w-100 d-flex flex-column align-items-center justify-content-center py-3"
                            onclick="acessoBloqueado()">
                        <i class="fas fa-file-alt fa-lg mb-2"></i>
                        Relatórios
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="text-center mt-4">
        <small class="text-muted">
            ADS - Faculdade Fasipe Cuiabá - &copy; 2024
        </small>
    </div>
</div>

<script>
    function acessoBloqueado() {
        alert('Acesso negado! Você não tem permissão para acessar esta funcionalidade.');
    }
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
