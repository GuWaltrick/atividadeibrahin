<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome        = trim($_POST['nome']);
    $cnpj        = trim($_POST['cnpj']);
    $telefone    = trim($_POST['telefone']);
    $responsavel = trim($_POST['responsavel']);
    $descricao   = trim($_POST['descricao']);

    if (!empty($nome)) {
        // Verifica se já existe fornecedor com o mesmo nome
        $check = $conn->prepare("SELECT id FROM fornecedores WHERE nome = ?");
        $check->bind_param("s", $nome);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $mensagem = "Fornecedor já cadastrado!";
            $tipo_mensagem = "warning";
        } else {
            $stmt = $conn->prepare("INSERT INTO fornecedores (nome, cnpj, telefone, responsavel, descricao) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nome, $cnpj, $telefone, $responsavel, $descricao);

            if ($stmt->execute()) {
                $mensagem = "Fornecedor cadastrado com sucesso!";
                $tipo_mensagem = "success";
            } else {
                $mensagem = "Erro ao cadastrar fornecedor: " . htmlspecialchars($conn->error);
                $tipo_mensagem = "danger";
            }

            $stmt->close();
        }

        $check->close();
    } else {
        $mensagem = "O nome do fornecedor é obrigatório.";
        $tipo_mensagem = "danger";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastrar Fornecedor</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome (ícones) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- Seu CSS global (se estiver usando) -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h1 class="mb-4 text-center">
        <i class="fas fa-truck"></i> Cadastrar Fornecedor
    </h1>

    <?php if (!empty($mensagem)): ?>
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensagem; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label for="nome" class="form-label">Nome do Fornecedor:</label>
                            <input type="text" name="nome" id="nome" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="cnpj" class="form-label">CNPJ:</label>
                            <input type="text" name="cnpj" id="cnpj" maxlength="18" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label for="telefone" class="form-label">Telefone:</label>
                            <input type="text" name="telefone" id="telefone" maxlength="15" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label for="responsavel" class="form-label">Nome/Contato:</label>
                            <input type="text" name="responsavel" id="responsavel" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label for="descricao" class="form-label">Descrição:</label>
                            <textarea name="descricao" id="descricao" rows="4" class="form-control"></textarea>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            Cadastrar Fornecedor
                        </button>
                    </form>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-3 flex-wrap gap-2">
                <a href="lista_fornecedores.php" class="btn btn-outline-secondary btn-sm">
                    🔧 Gerenciar Fornecedores
                </a>
                <a href="compras.php" class="btn btn-outline-secondary btn-sm">
                    ← Voltar para Área de Compras
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Máscaras para CNPJ e Telefone -->
<script>
    const cnpjInput = document.getElementById('cnpj');
    if (cnpjInput) {
        cnpjInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 14) value = value.slice(0, 14);
            value = value.replace(/^(\d{2})(\d)/, '$1.$2');
            value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
            value = value.replace(/\.(\d{3})(\d)/, '.$1/$2');
            value = value.replace(/(\d{4})(\d)/, '$1-$2');
            e.target.value = value;
        });
    }

    const telInput = document.getElementById('telefone');
    if (telInput) {
        telInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.slice(0, 11);
            if (value.length <= 10) {
                value = value.replace(/^(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
            } else {
                value = value.replace(/^(\d{2})(\d{1})(\d{4})(\d{0,4})/, '($1) $2 $3-$4');
            }
            e.target.value = value.trim().replace(/[-\s]*$/, '');
        });
    }
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
