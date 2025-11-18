<?php
session_start();

// Se quiser, pode redirecionar usuário logado direto pro dashboard
// if (isset($_SESSION['usuario'])) {
//     header("Location: dashboard.php");
//     exit();
// }

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $mensagem = "Informe um e-mail válido.";
        $tipo_mensagem = "danger";
    } else {
        // Aqui você poderia implementar o envio real de e-mail
        // Por enquanto, apenas simula:
        $mensagem = "Um link de recuperação foi enviado para " . htmlspecialchars($email) . " (simulado).";
        $tipo_mensagem = "success";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - Web Estoque</title>

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- Seu CSS global (se estiver usando) -->
    <link rel="stylesheet" href="styles.css">

    <style>
        body {
            background-image: url('tela%20de%20login.jpg'); /* mesmo padrão da tela de login */
            background-size: cover;
            background-position: center;
            height: 100vh;
            margin: 0;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            font-family: Arial, sans-serif;
        }
        .password-reset-container {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 25px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 380px;
            margin-right: 50px;
        }
        .password-reset-container h1 {
            color: #28a745;
            font-size: 22px;
            text-align: center;
            margin-bottom: 20px;
        }
        .btn-green {
            background-color: #28a745;
            border-color: #28a745;
            color: #fff;
        }
        .btn-green:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
        .back-to-login a {
            color: #28a745;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .back-to-login a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="password-reset-container">
    <h1>Recuperar Senha</h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem; ?> py-2">
            <?= $mensagem; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <div class="mb-3">
            <label for="email" class="form-label">Digite seu e-mail:</label>
            <input
                type="email"
                name="email"
                id="email"
                class="form-control"
                required
                value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
            >
        </div>

        <button type="submit" class="btn btn-green w-100">
            Enviar link de recuperação
        </button>
    </form>

    <div class="back-to-login mt-3 text-center">
        <a href="login.php">← Voltar para Login</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
