<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$mensagem = '';
$tipo_mensagem = '';

if (!isset($_GET['id'])) {
    $mensagem = 'ID inválido.';
    $tipo_mensagem = 'danger';
    $fornecedor = null;
} else {
    $id = (int) $_GET['id'];

    // Se enviou o formulário, atualiza o fornecedor
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nome        = trim($_POST['nome']);
        $cnpj        = trim($_POST['cnpj']);
        $telefone    = trim($_POST['telefone']);
        $responsavel = trim($_POST['responsavel']);
        $descricao   = trim($_POST['descricao']);

        $sql = "UPDATE fornecedores SET 
                    nome = ?, 
                    cnpj = ?, 
                    telefone = ?, 
                    responsavel = ?, 
                    descricao = ?
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $nome, $cnpj, $telefone, $responsavel, $descricao, $id);

        if ($stmt->execute()) {
            $mensagem = "Fornecedor atualizado com sucesso!";
            $tipo_mensagem = "success";
        } else {
            $mensagem = "Erro ao atualizar fornecedor: " . $conn->error;
            $tipo_mensagem = "danger";
        }

        $stmt->close();
    }

    // Buscar dados atualizados do fornecedor
    $sql_sel = "SELECT * FROM fornecedores WHERE id = ?";
    $stmt_sel = $conn->prepare($sql_sel);
    $stmt_sel->bind_param("i", $id);
    $stmt_sel->execute();
    $result = $stmt_sel->get_result();

    if ($result->num_rows === 0) {
        $mensagem = "Fornecedor não encontrado.";
        $tipo_mensagem = 'danger';
        $fornecedor = null;
    } else {
        $fornecedor = $result->fetch_assoc();
    }

    $stmt_sel->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Fornecedor</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Seu CSS global, se tiver -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4 text-center text-success">Editar Fornecedor</h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($mensagem); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <?php if ($fornecedor): ?>
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label" for="nome">Nome:</label>
                                <input 
                                    type="text" 
                                    name="nome" 
                                    id="nome" 
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($fornecedor['nome']); ?>" 
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="cnpj">CNPJ:</label>
                                <input 
                                    type="text" 
                                    name="cnpj" 
                                    id="cnpj" 
                                    maxlength="18" 
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($fornecedor['cnpj']); ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="telefone">Telefone:</label>
                                <input 
                                    type="text" 
                                    name="telefone" 
                                    id="telefone" 
                                    maxlength="15" 
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($fornecedor['telefone']); ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="responsavel">Responsável:</label>
                                <input 
                                    type="text" 
                                    name="responsavel" 
                                    id="responsavel" 
                                    class="form-control"
                                    value="<?php echo htmlspecialchars($fornecedor['responsavel']); ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="descricao">Descrição:</label>
                                <textarea 
                                    name="descricao" 
                                    id="descricao" 
                                    class="form-control"
                                    rows="3"
                                ><?php echo htmlspecialchars($fornecedor['descricao']); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                Salvar Alterações
                            </button>
                        </form>

                        <div class="text-center mt-3">
                            <a href="lista_fornecedores.php" class="btn btn-outline-secondary btn-sm">
                                ← Voltar para Lista
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center mt-4">
            <a href="lista_fornecedores.php" class="btn btn-outline-secondary">
                ← Voltar para Lista de Fornecedores
            </a>
        </div>
    <?php endif; ?>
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
