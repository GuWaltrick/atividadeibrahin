<?php
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Conexão com o banco de dados
require_once 'conexao.php';

$mensagem = '';
$tipo_mensagem = '';

// Processa o formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome    = trim($_POST['nome'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $senha   = trim($_POST['senha'] ?? '');
    $tipo    = $_POST['tipo'] ?? 'usuario';
    $estoque = isset($_POST['estoque']) ? (int) $_POST['estoque'] : 1;

    if ($nome === '' || $email === '' || $senha === '') {
        $mensagem = "Preencha todos os campos obrigatórios.";
        $tipo_mensagem = "danger";
    } else {
        // Verifica se o e-mail já está registrado
        $verifica = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        if ($verifica) {
            $verifica->bind_param("s", $email);
            $verifica->execute();
            $result = $verifica->get_result();

            if ($result->num_rows > 0) {
                $mensagem = "E-mail já registrado. Tente outro.";
                $tipo_mensagem = "warning";
            } else {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

                // Insere o usuário no banco de dados
                $stmt = $conn->prepare("
                    INSERT INTO usuarios (nome, email, senha, tipo, estoque_id) 
                    VALUES (?, ?, ?, ?, ?)
                ");

                if ($stmt) {
                    $stmt->bind_param("ssssi", $nome, $email, $senha_hash, $tipo, $estoque);

                    if ($stmt->execute()) {
                        $mensagem = "Usuário cadastrado com sucesso!";
                        $tipo_mensagem = "success";
                    } else {
                        $mensagem = "Erro ao cadastrar usuário.";
                        $tipo_mensagem = "danger";
                    }

                    $stmt->close();
                } else {
                    $mensagem = "Erro ao preparar a consulta de cadastro.";
                    $tipo_mensagem = "danger";
                }
            }

            $verifica->close();
        } else {
            $mensagem = "Erro ao preparar a verificação de e-mail.";
            $tipo_mensagem = "danger";
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastrar Usuário</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- Seu CSS global -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="h4 text-center text-success mb-3">
                        Cadastrar Usuário
                    </h1>

                    <?php if (!empty($mensagem)): ?>
                        <div class="alert alert-<?= $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($mensagem); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="nome" class="form-label">Nome:</label>
                            <input
                                type="text"
                                name="nome"
                                id="nome"
                                class="form-control"
                                required
                                value="<?= isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">E-mail:</label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="form-control"
                                required
                                value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label for="senha" class="form-label">Senha:</label>
                            <input
                                type="password"
                                name="senha"
                                id="senha"
                                class="form-control"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="tipo" class="form-label">Tipo de Usuário:</label>
                            <select name="tipo" id="tipo" class="form-select">
                                <option value="usuario" <?= (($_POST['tipo'] ?? '') === 'usuario') ? 'selected' : ''; ?>>
                                    Usuário
                                </option>
                                <option value="admin" <?= (($_POST['tipo'] ?? '') === 'admin') ? 'selected' : ''; ?>>
                                    Admin
                                </option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="estoque" class="form-label">Estoque do Usuário:</label>
                            <select name="estoque" id="estoque" class="form-select">
                                <option value="1" <?= (($_POST['estoque'] ?? '') == 1) ? 'selected' : ''; ?>>
                                    Estoque Principal
                                </option>
                                <option value="2" <?= (($_POST['estoque'] ?? '') == 2) ? 'selected' : ''; ?>>
                                    Almoxarifado 1
                                </option>
                                <option value="3" <?= (($_POST['estoque'] ?? '') == 3) ? 'selected' : ''; ?>>
                                    Almoxarifado 2
                                </option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                ← Voltar ao Dashboard
                            </a>
                            <button type="submit" class="btn btn-success">
                                Cadastrar Usuário
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
