<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$mensagem = '';
$tipo_mensagem = '';

// Inserir lote no banco de dados
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $produto_id      = $_POST['produto_id'];
    $numero_lote     = $_POST['numero_lote'];
    $data_fabricacao = $_POST['data_fabricacao'];
    $data_validade   = $_POST['data_validade'];
    $quantidade      = $_POST['quantidade'];

    $sql = "INSERT INTO lotes (produto_id, numero_lote, data_fabricacao, data_validade, quantidade) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssi", $produto_id, $numero_lote, $data_fabricacao, $data_validade, $quantidade);
    
    if ($stmt->execute()) {
        $mensagem = "Lote registrado com sucesso!";
        $tipo_mensagem = "success";
    } else {
        $mensagem = "Erro ao registrar o lote.";
        $tipo_mensagem = "danger";
    }

    $stmt->close();
    // NÃO fecha $conn aqui, pois ainda será usado abaixo para carregar os produtos
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Adicionar Lote</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h1 class="mb-4">Adicionar Lote</h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?php echo $mensagem; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label for="produto_id" class="form-label">Produto</label>
                    <select name="produto_id" id="produto_id" class="form-select" required>
                        <option value="">Selecione um produto</option>
                        <?php
                        $sql_produtos = "SELECT id, nome FROM produtos";
                        $result_produtos = $conn->query($sql_produtos);
                        if ($result_produtos && $result_produtos->num_rows > 0) {
                            while ($produto = $result_produtos->fetch_assoc()) {
                                echo "<option value='{$produto['id']}'>{$produto['nome']}</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="numero_lote" class="form-label">Número do Lote</label>
                    <input type="text" name="numero_lote" id="numero_lote" class="form-control" required>
                </div>

                <div class="row">
                    <div class="mb-3 col-md-6">
                        <label for="data_fabricacao" class="form-label">Data de Fabricação</label>
                        <input type="date" name="data_fabricacao" id="data_fabricacao" class="form-control" required>
                    </div>
                    <div class="mb-3 col-md-6">
                        <label for="data_validade" class="form-label">Data de Validade</label>
                        <input type="date" name="data_validade" id="data_validade" class="form-control" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="quantidade" class="form-label">Quantidade</label>
                    <input type="number" name="quantidade" id="quantidade" class="form-control" min="1" required>
                </div>

                <button type="submit" class="btn btn-primary">Adicionar Lote</button>
                <a href="lotes_listar.php" class="btn btn-secondary">Voltar</a>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
