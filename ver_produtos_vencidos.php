<?php
include 'conexao.php';
session_start();

// Verifica login
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$usuario     = $_SESSION['usuario'];
$is_admin    = ($usuario['tipo'] ?? '') === 'admin';
$permissoes  = is_array($usuario['permissoes'] ?? null)
    ? $usuario['permissoes']
    : (is_string($usuario['permissoes'] ?? null) ? json_decode($usuario['permissoes'], true) : []);

// Só admin ou quem tem permissão de relatórios pode ver
if (!$is_admin && empty($permissoes['relatorios'])) {
    echo "<script>alert('Acesso negado! Você não tem permissão para visualizar relatórios.');window.location.href='dashboard.php';</script>";
    exit();
}

// Consulta produtos vencidos
$sql    = "SELECT * FROM produtos_vencidos ORDER BY data_vencimento ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos Vencidos</title>

    <!-- Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .container-main {
            margin-top: 30px;
        }
        .table thead {
            background-color: #dc3545;
            color: #fff;
        }
    </style>
</head>
<body>

<!-- Navbar simples -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Sistema de Estoque</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPrincipal" aria-controls="navbarPrincipal" aria-expanded="false" aria-label="Alternar navegação">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarPrincipal">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="relatorios.php">Relatórios</a></li>
            </ul>
            <span class="navbar-text me-3">
                <?= htmlspecialchars($usuario['nome'] ?? '') ?>
            </span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Sair</a>
        </div>
    </div>
</nav>

<div class="container container-main">
    <div class="card shadow-sm">
        <div class="card-header bg-danger text-white">
            <h4 class="mb-0">Produtos Vencidos</h4>
        </div>
        <div class="card-body">

            <?php if ($result && $result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome do Produto</th>
                            <th>Lote</th>
                            <th>Quantidade</th>
                            <th>Data de Vencimento</th>
                            <th>Data de Registro</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td><?= htmlspecialchars($row['nome_produto']) ?></td>
                                <td><?= htmlspecialchars($row['lote']) ?></td>
                                <td><?= (int)$row['quantidade'] ?></td>
                                <td>
                                    <?php
                                    if (!empty($row['data_vencimento'])) {
                                        echo date('d/m/Y', strtotime($row['data_vencimento']));
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if (!empty($row['data_registro'])) {
                                        echo date('d/m/Y H:i', strtotime($row['data_registro']));
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center mb-0">Nenhum produto vencido encontrado.</p>
            <?php endif; ?>

        </div>
    </div>

    <div class="text-center mt-3">
        <a href="relatorios.php" class="btn btn-outline-secondary btn-sm">← Voltar aos Relatórios</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
$conn->close();
?>
