<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

$mensagem = '';
$tipo_mensagem = '';

// Atualizar permissões
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario_id'])) {
    $usuarioId  = (int) $_POST['usuario_id'];
    $permissoes = isset($_POST['permissoes']) ? $_POST['permissoes'] : [];

    // Garante que sempre seja array
    if (!is_array($permissoes)) {
        $permissoes = [];
    }

    $jsonPermissoes = json_encode($permissoes);

    $stmt = $conn->prepare("UPDATE usuarios SET permissoes = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("si", $jsonPermissoes, $usuarioId);
        if ($stmt->execute()) {
            $mensagem = "Permissões atualizadas com sucesso para o usuário #{$usuarioId}.";
            $tipo_mensagem = "success";
        } else {
            $mensagem = "Erro ao salvar permissões: " . $conn->error;
            $tipo_mensagem = "danger";
        }
        $stmt->close();
    } else {
        $mensagem = "Erro ao preparar atualização de permissões.";
        $tipo_mensagem = "danger";
    }
}

// Obter todos os usuários
$result = $conn->query("SELECT id, nome, email, tipo, permissoes FROM usuarios ORDER BY nome");
$usuarios = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Permissões de Usuários</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome (opcional) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- CSS global, se tiver -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="h3 mb-4 text-center text-success">
        Gerenciar Permissões de Usuários
    </h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($mensagem); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (!empty($usuarios)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-success">
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>Tipo</th>
                                <th>Permissões</th>
                                <th style="width: 140px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario): ?>
                                <?php
                                    $permissoes = [];
                                    if (!empty($usuario['permissoes'])) {
                                        $permissoes = json_decode($usuario['permissoes'], true) ?: [];
                                    }
                                ?>
                                <tr>
                                    <td><?php echo (int) $usuario['id']; ?></td>
                                    <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $usuario['tipo'] === 'admin' ? 'bg-danger' : 'bg-secondary'; ?>">
                                            <?php echo htmlspecialchars($usuario['tipo']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($usuario['tipo'] === 'admin'): ?>
                                            <span class="text-muted">Admin possui acesso total.</span>
                                        <?php else: ?>
                                            <form method="POST" class="d-flex flex-wrap gap-2 align-items-center">
                                                <input type="hidden" name="usuario_id" value="<?php echo (int) $usuario['id']; ?>">

                                                <div class="form-check">
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        id="u<?= $usuario['id']; ?>_cad_user"
                                                        name="permissoes[cadastrar_usuario]"
                                                        value="1"
                                                        <?php echo !empty($permissoes['cadastrar_usuario']) ? 'checked' : ''; ?>
                                                    >
                                                    <label class="form-check-label" for="u<?= $usuario['id']; ?>_cad_user">
                                                        Cad. Usuário
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        id="u<?= $usuario['id']; ?>_cad_prod"
                                                        name="permissoes[cadastrar_produto]"
                                                        value="1"
                                                        <?php echo !empty($permissoes['cadastrar_produto']) ? 'checked' : ''; ?>
                                                    >
                                                    <label class="form-check-label" for="u<?= $usuario['id']; ?>_cad_prod">
                                                        Cad. Produto
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        id="u<?= $usuario['id']; ?>_cad_forn"
                                                        name="permissoes[cadastrar_fornecedor]"
                                                        value="1"
                                                        <?php echo !empty($permissoes['cadastrar_fornecedor']) ? 'checked' : ''; ?>
                                                    >
                                                    <label class="form-check-label" for="u<?= $usuario['id']; ?>_cad_forn">
                                                        Cad. Fornecedor
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        id="u<?= $usuario['id']; ?>_ent_ext"
                                                        name="permissoes[entrada_produtos_externos]"
                                                        value="1"
                                                        <?php echo !empty($permissoes['entrada_produtos_externos']) ? 'checked' : ''; ?>
                                                    >
                                                    <label class="form-check-label" for="u<?= $usuario['id']; ?>_ent_ext">
                                                        Entrada Externa
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        id="u<?= $usuario['id']; ?>_rel"
                                                        name="permissoes[relatorios]"
                                                        value="1"
                                                        <?php echo !empty($permissoes['relatorios']) ? 'checked' : ''; ?>
                                                    >
                                                    <label class="form-check-label" for="u<?= $usuario['id']; ?>_rel">
                                                        Relatórios
                                                    </label>
                                                </div>

                                                <button type="submit" class="btn btn-primary btn-sm ms-2">
                                                    Salvar
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a
                                            href="remover_usuario.php?id=<?php echo (int) $usuario['id']; ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Tem certeza que deseja remover este usuário?');"
                                        >
                                            Remover
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="mb-0 text-center">Nenhum usuário encontrado.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
            ← Voltar ao Dashboard
        </a>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
