<?php
session_start();

// Conexão com o banco de dados
require_once 'conexao.php';

// Inicializa a mensagem de erro
$mensagem = "";

// Se já estiver logado, pode mandar direto pro dashboard se quiser
if (isset($_SESSION['usuario'])) {
    header("Location: dashboard.php");
    exit();
}

// Processa o formulário de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $mensagem = "Preencha e-mail e senha.";
    } else {
        // Consulta para verificar o e-mail no banco de dados
        $sql  = "SELECT id, nome, senha, tipo, estoque_id, permissoes FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $usuario = $result->fetch_assoc();

                // Verifica a senha
                if (password_verify($senha, $usuario['senha'])) {

                    // Segurança extra: regenerar ID de sessão
                    session_regenerate_id(true);

                    $_SESSION['usuario'] = [
                        'id'         => $usuario['id'],
                        'nome'       => $usuario['nome'],
                        'tipo'       => $usuario['tipo'],
                        'estoque_id' => $usuario['estoque_id'],
                        'permissoes' => $usuario['permissoes']
                            ? (json_decode($usuario['permissoes'], true) ?: [])
                            : [],
                    ];

                    header("Location: dashboard.php");
                    exit();
                } else {
                    $mensagem = "Senha incorreta.";
                }
            } else {
                $mensagem = "Usuário não encontrado.";
            }

            $stmt->close();
        } else {
            $mensagem = "Erro ao preparar a consulta de login.";
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Estoque</title>

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">

    <style>
        body {
            background-image: url('tela%20de%20login.jpg'); /* ajuste o nome do arquivo se precisar */
            background-size: cover;
            background-position: center;
            height: 100vh;
            margin: 0;
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }
        .login-container {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            margin-right: 50px;
        }
        .login-container h1 {
            font-size: 24px;
            margin-bottom: 20px;
            color: #28a745;
            text-align: center;
        }
        .btn-primary {
            background-color: #28a745;
            border-color: #28a745;
        }
        .btn-primary:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>Sistema de Estoque</h1>
        <form method="POST" action="">
            <div class="mb-3">
                <label for="email" class="form-label">E-mail:</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    class="form-control"
                    required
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
            <button type="submit" class="btn btn-primary w-100">Entrar</button>
        </form>

        <?php if (!empty($mensagem)): ?>
            <div class="alert alert-danger mt-3">
                <?= htmlspecialchars($mensagem); ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
