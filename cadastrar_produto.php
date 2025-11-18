<?php
include 'conexao.php';
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['produtos'])) {
    $stmt = $conn->prepare("
        INSERT INTO produtos 
        (nome, descricao, preco, fornecedor_id, estoque_minimo, estoque_maximo, ponto_de_pedido)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    if ($stmt) {
        $sucesso_total = true;

        foreach ($_POST['produtos'] as $produto) {
            $nome           = trim($produto['nome']);
            $descricao      = trim($produto['descricao']);
            $preco          = (float) $produto['preco'];
            $fornecedor_id  = (int) $produto['fornecedor_id'];
            $estoque_minimo = (int) $produto['estoque_minimo'];
            $estoque_maximo = (int) $produto['estoque_maximo'];
            $ponto_pedido   = (int) $produto['ponto_pedido'];

            $stmt->bind_param(
                "ssdiiii",
                $nome,
                $descricao,
                $preco,
                $fornecedor_id,
                $estoque_minimo,
                $estoque_maximo,
                $ponto_pedido
            );

            if (!$stmt->execute()) {
                $sucesso_total = false;
            }
        }

        if ($sucesso_total) {
            $mensagem = "✅ Produto(s) cadastrado(s) com sucesso!";
            $tipo_mensagem = "success";
        } else {
            $mensagem = "Algum produto não pôde ser cadastrado. Verifique os dados.";
            $tipo_mensagem = "danger";
        }

        $stmt->close();
    } else {
        $mensagem = "Erro ao preparar o cadastro de produtos.";
        $tipo_mensagem = "danger";
    }
}

// Carrega fornecedores
$sql_fornecedores = "SELECT id, nome FROM fornecedores ORDER BY nome";
$result_fornecedores = $conn->query($sql_fornecedores);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Produtos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Seu CSS global, se estiver usando -->
    <link rel="stylesheet" href="styles.css">

    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f5f6f8;
        }
        .produto-group {
            border: 1px solid #ddd;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            background-color: #fafafa;
            position: relative;
        }
        .remove-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            margin-top: 10px;
            cursor: pointer;
        }
        .remove-btn:hover {
            background-color: #c82333;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h1 class="mb-4 text-center text-success">📦 Cadastro de Produtos</h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($mensagem); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" id="form-produtos">
                <div id="produtos-container">
                    <div class="produto-group">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Nome do Produto</label>
                                <input type="text" class="form-control" name="produtos[0][nome]" placeholder="Ex: Paracetamol 500mg" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Descrição</label>
                                <textarea class="form-control" name="produtos[0][descricao]" placeholder="Detalhes do produto..." required></textarea>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Preço (R$)</label>
                                <input type="number" step="0.01" class="form-control" name="produtos[0][preco]" required>
                            </div>

                            <div class="col-md-8">
                                <label class="form-label">Fornecedor</label>
                                <select class="form-select" name="produtos[0][fornecedor_id]" required>
                                    <option value="">Selecione um fornecedor</option>
                                    <?php if ($result_fornecedores && $result_fornecedores->num_rows > 0): ?>
                                        <?php while ($row = $result_fornecedores->fetch_assoc()): ?>
                                            <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nome']) ?></option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Estoque Mínimo</label>
                                <input type="number" class="form-control" name="produtos[0][estoque_minimo]" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Estoque Máximo</label>
                                <input type="number" class="form-control" name="produtos[0][estoque_maximo]" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Ponto de Pedido</label>
                                <input type="number" class="form-control" name="produtos[0][ponto_pedido]" required>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" class="btn btn-success mb-3" onclick="adicionarProduto()">➕ Outro Produto</button>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        📥 Cadastrar Produto(s)
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="text-center mb-4">
        <a href="listar_produtos.php" class="btn btn-outline-secondary btn-sm">🔍 Ver e Editar Produtos Cadastrados</a>
        <a href="compras.php" class="btn btn-outline-secondary btn-sm ms-2">← Voltar para Área de Compras</a>
    </div>
</div>

<script>
let produtoIndex = 1;
function adicionarProduto() {
    const container = document.getElementById('produtos-container');
    const primeiro = container.firstElementChild;
    const novoProduto = primeiro.cloneNode(true);

    novoProduto.querySelectorAll('input, textarea, select').forEach(input => {
        const name = input.getAttribute('name');
        const newName = name.replace(/\[\d+\]/, '[' + produtoIndex + ']');
        input.setAttribute('name', newName);
        input.value = '';
    });

    // Remove botão de remover antigo (se existir) para evitar acumular
    const btnsAntigos = novoProduto.querySelectorAll('.remove-btn');
    btnsAntigos.forEach(b => b.remove());

    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'remove-btn';
    removeBtn.textContent = '🗑️ Remover Produto';
    removeBtn.onclick = () => container.removeChild(novoProduto);

    novoProduto.appendChild(removeBtn);
    container.appendChild(novoProduto);

    produtoIndex++;
}
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
