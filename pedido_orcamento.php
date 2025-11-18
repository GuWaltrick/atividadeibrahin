<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$mensagem = '';
$tipo_mensagem = '';

// Função IA: simula valores
function simularRespostaFornecedor() {
    // valor unitário entre 8,00 e 12,00
    $unitario   = rand(800, 1200) / 100;
    // lote: unitário * (85% a 95%) * 10
    $preco_lote = $unitario * (rand(85, 95) / 100) * 10;
    $prazo      = rand(3, 15);
    return [round($unitario, 2), round($preco_lote, 2), $prazo];
}

// Enviar pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produto_id'], $_POST['fornecedores'])) {
    $produto_id       = (int) $_POST['produto_id'];
    $fornecedores_ids = $_POST['fornecedores'];

    if ($produto_id <= 0) {
        $mensagem = "Produto inválido. Selecione um produto da lista.";
        $tipo_mensagem = "danger";
    } elseif (empty($fornecedores_ids) || !is_array($fornecedores_ids)) {
        $mensagem = "Selecione ao menos um fornecedor.";
        $tipo_mensagem = "danger";
    } else {
        foreach ($fornecedores_ids as $fornecedor_id) {
            $fornecedor_id = (int) $fornecedor_id;
            if ($fornecedor_id <= 0) {
                continue;
            }

            list($unitario, $lote, $prazo) = simularRespostaFornecedor();
            $obs = ""; // Observações preenchidas depois

            $stmt = $conn->prepare("
                INSERT INTO orcamentos 
                    (produto_id, fornecedor_id, preco_unitario, preco_lote, prazo_dias, observacoes) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            if ($stmt) {
                // i (produto_id), i (fornecedor_id), d (unitario), d (lote), i (prazo), s (obs)
                $stmt->bind_param("iiddis", $produto_id, $fornecedor_id, $unitario, $lote, $prazo, $obs);
                $stmt->execute();
                $stmt->close();
            }
        }

        $mensagem = "📩 Cotação registrada. Aguardando retorno dos fornecedores.";
        $tipo_mensagem = "success";
    }
}

// Produtos e Fornecedores
$produtos     = $conn->query("SELECT id, nome FROM produtos WHERE ativo = 1 ORDER BY nome");
$fornecedores = $conn->query("SELECT id, nome FROM fornecedores ORDER BY nome");
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Pedido de Orçamento</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- Seu CSS global -->
    <link rel="stylesheet" href="styles.css">

    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f4f6f9;
        }
        .container-box {
            max-width: 800px;
            margin: 40px auto;
        }
        .fornecedor-chip {
            background: #d4edda;
            color: #155724;
            padding: 6px 10px;
            margin: 4px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            font-size: 0.9rem;
        }
        .fornecedor-chip button {
            background: transparent;
            border: none;
            color: #dc3545;
            font-weight: bold;
            margin-left: 8px;
            cursor: pointer;
            line-height: 1;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container container-box">
    <div class="card shadow-sm">
        <div class="card-body">
            <h1 class="h4 text-center text-success mb-4">📨 Pedido de Orçamento</h1>

            <?php if (!empty($mensagem)): ?>
                <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show" role="alert" id="mensagem">
                    <?= htmlspecialchars($mensagem); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
                <script>
                    setTimeout(() => {
                        const msg = document.getElementById("mensagem");
                        if (msg) msg.style.display = "none";
                    }, 5000);
                </script>
            <?php endif; ?>

            <form method="POST" onsubmit="return validarFormulario();">
                <div class="mb-3">
                    <label for="produto" class="form-label">Produto (nome ou ID):</label>
                    <input
                        type="text"
                        list="lista_produtos"
                        id="produto"
                        name="produto_texto"
                        class="form-control"
                        required
                        placeholder="Ex: 5 - Dipirona"
                    >
                    <datalist id="lista_produtos">
                        <?php if ($produtos && $produtos->num_rows > 0): ?>
                            <?php while ($p = $produtos->fetch_assoc()): ?>
                                <option value="<?= $p['id'] . ' - ' . htmlspecialchars($p['nome']); ?>">
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </datalist>
                </div>

                <div class="mb-3">
                    <label for="fornecedores_input" class="form-label">Fornecedores (nome ou ID):</label>
                    <input
                        type="text"
                        list="lista_fornecedores"
                        id="fornecedores_input"
                        class="form-control"
                        placeholder="Digite e pressione Enter"
                    >
                    <datalist id="lista_fornecedores">
                        <?php if ($fornecedores && $fornecedores->num_rows > 0): ?>
                            <?php while ($f = $fornecedores->fetch_assoc()): ?>
                                <option value="<?= $f['id'] . ' - ' . htmlspecialchars($f['nome']); ?>">
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </datalist>
                </div>

                <div class="mb-3">
                    <div id="fornecedores_selecionados"></div>
                </div>

                <input type="hidden" name="produto_id" id="produto_id">
                <div id="fornecedores_hidden_inputs"></div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="compras.php" class="btn btn-outline-secondary">
                        ← Voltar para Área de Compras
                    </a>
                    <button type="submit" class="btn btn-success">
                        Enviar Pedido aos Fornecedores
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function validarFormulario() {
    const produtoTexto = document.getElementById('produto').value.trim();
    if (!produtoTexto) {
        alert("Selecione um produto.");
        return false;
    }

    const partes = produtoTexto.split(" - ");
    const produtoId = partes[0];

    if (!produtoId || isNaN(produtoId)) {
        alert("Selecione um produto válido da lista.");
        return false;
    }

    document.getElementById('produto_id').value = produtoId;

    const fornecedores = document.querySelectorAll('#fornecedores_hidden_inputs input');
    if (fornecedores.length === 0) {
        alert("Selecione ao menos um fornecedor.");
        return false;
    }

    return true;
}

document.getElementById('fornecedores_input').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const valor = e.target.value.trim();
        if (!valor) return;

        const partes = valor.split(" - ");
        const id = partes[0];
        const nome = partes[1] || valor;

        if (!id || isNaN(id)) {
            alert("Selecione um fornecedor válido da lista.");
            return;
        }

        // Evita duplicado
        if (document.getElementById('forn_' + id)) return;

        const chip = document.createElement('div');
        chip.className = 'fornecedor-chip';
        chip.id = 'forn_' + id;
        chip.innerHTML = `
            ${nome}
            <button type="button" onclick="removerFornecedor('${id}')">x</button>
        `;
        document.getElementById('fornecedores_selecionados').appendChild(chip);

        const inputHidden = document.createElement('input');
        inputHidden.type = 'hidden';
        inputHidden.name = 'fornecedores[]';
        inputHidden.value = id;
        inputHidden.id = 'input_forn_' + id;
        document.getElementById('fornecedores_hidden_inputs').appendChild(inputHidden);

        e.target.value = '';
    }
});

function removerFornecedor(id) {
    const chip = document.getElementById('forn_' + id);
    const hidden = document.getElementById('input_forn_' + id);
    if (chip) chip.remove();
    if (hidden) hidden.remove();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
