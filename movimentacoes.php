<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Conexão com o banco de dados
require_once 'conexao.php';

// Filtros de movimentações
$filtro        = $_GET['filtro']  ?? 'todas';
$busca_produto = trim($_GET['produto'] ?? '');
$busca_lote    = trim($_GET['lote'] ?? '');

// Base SQL (já com join em lotes para exibir/filtrar lote)
$sql_base = "
    SELECT 
        m.data_movimentacao,
        m.produto_id,
        p.nome AS produto_nome,
        m.quantidade,
        m.tipo,
        m.estoque_origem_id,
        m.estoque_destino_id,
        m.usuario,
        l.numero_lote
    FROM movimentacoes m
    LEFT JOIN produtos p ON m.produto_id = p.id
    LEFT JOIN lotes l ON m.lote_id = l.id
";

// Aplica filtros
$where_conditions = [];
$params = [];
$bind_types = '';

// Filtro por tipo
if ($filtro === 'entrada') {
    $where_conditions[] = "m.tipo = 'entrada'";
} elseif ($filtro === 'saida') {
    $where_conditions[] = "m.tipo = 'saida'";
} elseif ($filtro === 'uso_interno') {
    // Aqui assumo que você tem uma coluna 'motivo' em movimentacoes
    $where_conditions[] = "m.tipo = 'saida' AND m.motivo = 'Uso Interno'";
}

// Filtro por produto (nome ou ID)
if (!empty($busca_produto)) {
    $where_conditions[] = "(p.nome LIKE ? OR m.produto_id = ?)";
    $params[] = '%' . $busca_produto . '%'; // LIKE
    $params[] = (int) $busca_produto;       // ID numérico
    $bind_types .= 'si';
}

// Filtro por lote (numero_lote na tabela lotes)
if (!empty($busca_lote)) {
    $where_conditions[] = "l.numero_lote LIKE ?";
    $params[] = '%' . $busca_lote . '%';
    $bind_types .= 's';
}

// Montar a cláusula WHERE
$where_clause = !empty($where_conditions)
    ? 'WHERE ' . implode(' AND ', $where_conditions)
    : '';

$sql = "$sql_base $where_clause ORDER BY m.data_movimentacao DESC";

// Prepara a consulta
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Erro ao preparar a consulta: " . $conn->error);
}

// Vincula parâmetros, se necessário
if (!empty($params)) {
    $stmt->bind_param($bind_types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$movimentacoes = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movimentações</title>

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">

    <!-- Seu CSS global -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="h3 text-center mb-4">Movimentações de Estoque</h1>

    <!-- Barra de busca -->
    <form method="GET" action="" class="row g-2 mb-4">
        <div class="col-md-5">
            <input
                type="text"
                name="produto"
                value="<?= htmlspecialchars($busca_produto); ?>"
                class="form-control"
                placeholder="Buscar por nome ou ID do produto"
            >
        </div>
        <div class="col-md-4">
            <input
                type="text"
                name="lote"
                value="<?= htmlspecialchars($busca_lote); ?>"
                class="form-control"
                placeholder="Buscar por número do lote"
            >
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-primary">
                Buscar
            </button>
        </div>
    </form>

    <!-- Filtros -->
    <div class="mb-4 text-center">
        <a href="movimentacoes.php?filtro=todas"
           class="btn btn-outline-primary btn-sm <?= $filtro === 'todas' ? 'active' : '' ?>">
            Todas
        </a>
        <a href="movimentacoes.php?filtro=entrada"
           class="btn btn-outline-success btn-sm <?= $filtro === 'entrada' ? 'active' : '' ?>">
            Entradas
        </a>
        <a href="movimentacoes.php?filtro=saida"
           class="btn btn-outline-warning btn-sm <?= $filtro === 'saida' ? 'active' : '' ?>">
            Saídas
        </a>
        <a href="movimentacoes.php?filtro=uso_interno"
           class="btn btn-outline-info btn-sm <?= $filtro === 'uso_interno' ? 'active' : '' ?>">
            Uso Interno
        </a>
    </div>

    <!-- Tabela de Movimentações -->
    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (!empty($movimentacoes)): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                        <tr>
                            <th>Data</th>
                            <th>ID Produto</th>
                            <th>Nome do Produto</th>
                            <th>Lote</th>
                            <th>Quantidade</th>
                            <th>Tipo</th>
                            <th>Origem</th>
                            <th>Destino</th>
                            <th>Usuário</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($movimentacoes as $mov): ?>
                            <tr>
                                <td>
                                    <?= date('d/m/Y H:i', strtotime($mov['data_movimentacao'])); ?>
                                </td>
                                <td><?= htmlspecialchars($mov['produto_id']); ?></td>
                                <td><?= htmlspecialchars($mov['produto_nome'] ?? '—'); ?></td>
                                <td><?= htmlspecialchars($mov['numero_lote'] ?? '—'); ?></td>
                                <td><?= htmlspecialchars($mov['quantidade']); ?></td>
                                <td>
                                    <?php
                                    $tipo = strtolower($mov['tipo']);
                                    $badgeClass = 'bg-secondary';
                                    if ($tipo === 'entrada') {
                                        $badgeClass = 'bg-success';
                                    } elseif ($tipo === 'saida') {
                                        $badgeClass = 'bg-warning text-dark';
                                    } elseif ($tipo === 'inativacao') {
                                        $badgeClass = 'bg-danger';
                                    }
                                    ?>
                                    <span class="badge <?= $badgeClass; ?>">
                                        <?= htmlspecialchars(ucfirst($tipo)); ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($mov['estoque_origem_id'] ?? 'N/A'); ?></td>
                                <td><?= htmlspecialchars($mov['estoque_destino_id'] ?? 'N/A'); ?></td>
                                <td><?= htmlspecialchars($mov['usuario']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="mb-0 text-center">Nenhuma movimentação encontrada.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
            ← Voltar ao Dashboard
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
