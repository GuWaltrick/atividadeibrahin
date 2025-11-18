<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$mensagem = '';
$tipo_mensagem = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $mensagem = "ID do produto não fornecido.";
    $tipo_mensagem = "danger";
    $produto = null;
} else {
    $produto_id = (int) $_GET['id'];

    // Atualização do produto
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $nome          = trim($_POST['nome']);
        $descricao     = trim($_POST['descricao']);
        $preco         = (float) $_POST['preco'];
        $lote          = trim($_POST['lote']);
        $data_validade = $_POST['data_validade'] ?: null;
        $fornecedor_id = (int) $_POST['fornecedor_id'];

        $sql_update = "UPDATE produtos 
                       SET nome = ?, descricao = ?, preco = ?, lote = ?, data_validade = ?, fornecedor_id = ? 
                       WHERE id = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param("ssdssii", $nome, $descricao, $preco, $lote, $data_validade, $fornecedor_id, $produto_id);

        if ($stmt->execute()) {
            header("Location: ver_produtos.php?mensagem=" . urlencode("Produto atualizado com sucesso"));
            exit();
        } else {
            $mensagem = "Erro ao atualizar o produto: " . $conn->error;
            $tipo_mensagem = "danger";
        }
        $stmt->close();
    }

    // Dados do produto
    $sql_produto = "SELECT * FROM produtos WHERE id = ?";
    $stmt = $conn->prepare($sql_produto);
    $stmt->bind_param("i", $produto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $produto = $result->fetch_assoc();
    $stmt->close();

    if (!$produto && !$mensagem) {
        $mensagem = "Produto não encontrado.";
        $tipo_mensagem = "danger";
    }
}

// Lista de fornecedores (só consulta se conexão OK)
$fornecedores = $conn->query("SELECT id, nome FROM fornecedores ORDER BY nome");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Produto</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Seu CSS global, se tiver -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="text-center mb-4 text-primary">Editar Produto</h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($mensagem); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <?php if ($produto): ?>
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome:</label>
                                <input
                                    type="text"
                                    name="nome"
                                    id="nome"
                                    class="form-control"
                                    value="<?= htmlspecialchars($produto['nome']) ?>"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="descricao" class="form-label">Descrição:</label>
                                <input
                                    type="text"
                                    name="descricao"
                                    id="descricao"
                                    class="form-control"
                                    value="<?= htmlspecialchars($produto['descricao']) ?>"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="preco" class="form-label">Preço:</label>
                                <input
                                    type="number"
                                    name="preco"
                                    id="preco"
                                    step="0.01"
                                    class="form-control"
                                    value="<?= htmlspecialchars($produto['preco']) ?>"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="lote" class="form-label">Lote:</label>
                                <input
                                    type="text"
                                    name="lote"
                                    id="lote"
                                    class="form-control"
                                    value="<?= htmlspecialchars($produto['lote'] ?? '') ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="data_validade" class="form-label">Data de Validade:</label>
                                <input
                                    type="date"
                                    name="data_validade"
                                    id="data_validade"
                                    class="form-control"
                                    value="<?= htmlspecialchars($produto['data_validade'] ?? '') ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="fornecedor_id" class="form-label">Fornecedor:</label>
                                <select name="fornecedor_id" id="fornecedor_id" class="form-select" required>
                                    <option value="">Selecione o fornecedor</option>
                                    <?php if ($fornecedores && $fornecedores->num_rows > 0): ?>
                                        <?php while ($row = $fornecedores->fetch_assoc()): ?>
                                            <option value="<?= $row['id'] ?>"
                                                <?= (isset($produto['fornecedor_id']) && $row['id'] == $produto['fornecedor_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($row['nome']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="ver_produtos.php" class="btn btn-outline-secondary">
                                    Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    Salvar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center mt-4">
            <a href="ver_produtos.php" class="btn btn-outline-secondary">
                ← Voltar para Lista de Produtos
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
