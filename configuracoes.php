<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Conexão com o banco de dados (usa o padrão do sistema)
require_once 'conexao.php';

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['alterar_senha'])) {
    $senha_atual = trim($_POST['senha_atual']);
    $nova_senha  = trim($_POST['nova_senha']);

    // Obter ID do usuário logado
    $usuario_id = $_SESSION['usuario']['id'];

    // Verifique se a senha atual está correta
    $query = "SELECT senha FROM usuarios WHERE id = ?";
    $stmt  = $conn->prepare($query);
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if (password_verify($senha_atual, $row['senha'])) {
            // Atualiza a nova senha (mantendo hash por segurança)
            $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $update_query = "UPDATE usuarios SET senha = ? WHERE id = ?";
            $update_stmt  = $conn->prepare($update_query);
            $update_stmt->bind_param("si", $nova_senha_hash, $usuario_id);

            if ($update_stmt->execute()) {
                $mensagem = "Senha alterada com sucesso.";
                $tipo_mensagem = "success";
            } else {
                $mensagem = "Erro ao alterar a senha.";
                $tipo_mensagem = "danger";
            }

            $update_stmt->close();
        } else {
            $mensagem = "Senha atual incorreta.";
            $tipo_mensagem = "danger";
        }
    } else {
        $mensagem = "Usuário não encontrado.";
        $tipo_mensagem = "danger";
    }

    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h1 class="text-center mb-4">
        <i class="fas fa-cog"></i> Configurações
    </h1>

    <?php if (!empty($mensagem)): ?>
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($mensagem); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header">
                    Alterar Senha
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="senha_atual" class="form-label">Senha Atual</label>
                            <input type="password" name="senha_atual" id="senha_atual" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="nova_senha" class="form-label">Nova Senha</label>
                            <input type="password" name="nova_senha" id="nova_senha" class="form-control" required>
                        </div>
                        <button type="submit" name="alterar_senha" class="btn btn-success w-100">
                            Alterar Senha
                        </button>
                    </form>
                </div>
            </div>

            <div class="text-center mt-3">
                <a href="logout.php" class="text-decoration-none">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
