<?php
session_start();
include 'conexao.php'; // conexão deve definir $conn (mysqli)

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Valores dos filtros
$categoria  = '';
$fornecedor = '';
$status     = '';

// Se veio POST, pega os filtros
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria  = trim($_POST['categoria'] ?? '');
    $fornecedor = trim($_POST['fornecedor'] ?? '');
    $status     = trim($_POST['status'] ?? '');
}

// Monta consulta com filtros usando prepared statement
$query      = "SELECT id, nome, descricao, preco, quantidade, categoria, fornecedor, status FROM produtos WHERE 1=1";
$conditions = [];
$params     = [];
$types      = '';

if ($categoria !== '') {
    $conditions[] = "categoria = ?";
    $params[]     = $categoria;
    $types       .= 's';
}

if ($fornecedor !== '') {
    $conditions[] = "fornecedor = ?";
    $params[]     = $fornecedor;
    $types       .= 's';
}

if ($status !== '') {
    $conditions[] = "status = ?";
    $params[]     = $status;
    $types       .= 's';
}

if (!empty($conditions)) {
    $query .= ' AND ' . implode(' AND ', $conditions);
}

$stmt = $conn->prepare($query);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Estoque</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Seu CSS global, se tiver -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4 text-center text-success">Consulta de Estoque</h1>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" action="" class="row g-3">
                <div class="col-md-4">
                    <label for="categoria" class="form-label">Categoria:</label>
                    <input 
                        type="text" 
                        name="categoria" 
                        id="categoria" 
                        class="form-control"
                        value="<?= htmlspecialchars($categoria) ?>"
                    >
                </div>

                <div class="col-md-4">
                    <label for="fornecedor" class="form-label">Fornecedor:</label>
                    <input 
                        type="text" 
                        name="fornecedor" 
                        id="fornecedor" 
                        class="form-control"
                        value="<?= htmlspecialchars($fornecedor) ?>"
                    >
                </div>

                <div class="col-md-4">
                    <label for="status" class="form-label">Status:</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Selecione</option>
                        <option value="Baixa" <?= $status === 'Baixa' ? 'selected' : '' ?>>Baixa</option>
                        <option value="Alta"  <?= $status === 'Alta'  ? 'selected' : '' ?>>Alta</option>
                    </select>
                </div>

                <div class="col-12 d-flex justify-content-end mt-2">
                    <button type="submit" class="btn btn-primary">
                        Consultar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-success">
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Descrição</th>
                                <th>Preço (R$)</th>
                                <th>Quantidade</th>
                                <th>Categoria</th>
                                <th>Fornecedor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($produto = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($produto['id']) ?></td>
                                    <td><?= htmlspecialchars($produto['nome']) ?></td>
                                    <td><?= htmlspecialchars($produto['descricao']) ?></td>
                                    <td><?= number_format((float)$produto['preco'], 2, ',', '.') ?></td>
                                    <td><?= htmlspecialchars($produto['quantidade']) ?></td>
                                    <td><?= htmlspecialchars($produto['categoria']) ?></td>
                                    <td><?= htmlspecialchars($produto['fornecedor']) ?></td>
                                    <td><?= htmlspecialchars($produto['status']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center mb-0">Nenhum produto encontrado com os filtros informados.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
