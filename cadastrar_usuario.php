<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Conexão com o banco de dados
require_once 'conexao.php';

$mensagem = '';
$tipo_mensagem = '';

// Apenas Admin pode acessar
if ($_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Atualizar usuário existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
    $id      = (int) $_POST['id'];
    $nome    = trim($_POST['nome']);
    $email   = trim($_POST['email']);
    $tipo    = $_POST['tipo'] ?? 'usuario';
    $estoque = (int) $_POST['estoque'];

    // Permissões somente para usuários que não são Admin
    if ($tipo !== 'admin') {
        $permissoes_usuario = isset($_POST['permissoes']) ? json_encode($_POST['permissoes']) : json_encode([]);
    } else {
        $permissoes_usuario = null; // Admin não usa permissões customizadas
    }

    // Atualizar senha somente se for preenchida
    if (!empty($_POST['senha'] ?? '')) {
        $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        $sql = "UPDATE usuarios 
                SET nome = ?, email = ?, senha = ?, tipo = ?, estoque_id = ?, permissoes = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        // nome(s), email(s), senha(s), tipo(s), estoque_id(i), permissoes(s), id(i)
        $stmt->bind_param("ssssisi", $nome, $email, $senha, $tipo, $estoque, $permissoes_usuario, $id);
    } else {
        $sql = "UPDATE usuarios 
                SET nome = ?, email = ?, tipo = ?, estoque_id = ?, permissoes = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        // nome(s), email(s), tipo(s), estoque_id(i), permissoes(s), id(i)
        $stmt->bind_param("sssisi", $nome, $email, $tipo, $estoque, $permissoes_usuario, $id);
    }

    if ($stmt->execute()) {
        $mensagem = "Usuário atualizado com sucesso!";
        $tipo_mensagem = "success";
    } else {
        $mensagem = "Erro ao atualizar usuário.";
        $tipo_mensagem = "danger";
    }
    $stmt->close();
}

// Cadastrar novo usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
    $nome    = trim($_POST['nome']);
    $email   = trim($_POST['email']);
    $senha   = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $tipo    = $_POST['tipo'];
    $estoque = (int) $_POST['estoque'];
    $permissoes_usuario = isset($_POST['permissoes']) ? json_encode($_POST['permissoes']) : json_encode([]);

    $sql = "INSERT INTO usuarios (nome, email, senha, tipo, estoque_id, permissoes) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    // nome(s), email(s), senha(s), tipo(s), estoque_id(i), permissoes(s)
    $stmt->bind_param("ssssis", $nome, $email, $senha, $tipo, $estoque, $permissoes_usuario);

    if ($stmt->execute()) {
        $mensagem = "Usuário cadastrado com sucesso!";
        $tipo_mensagem = "success";
    } else {
        $mensagem = "Erro ao cadastrar usuário.";
        $tipo_mensagem = "danger";
    }
    $stmt->close();
}

// Excluir usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {
    $id = (int) $_POST['id'];

    $sql = "DELETE FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $mensagem = "Usuário excluído com sucesso!";
        $tipo_mensagem = "success";
    } else {
        $mensagem = "Erro ao excluir usuário.";
        $tipo_mensagem = "danger";
    }
    $stmt->close();
}

// Buscar usuários para exibição
$sql = "SELECT id, nome, email, tipo, estoque_id, permissoes FROM usuarios";
$result = $conn->query($sql);
$usuarios = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários</title>

    <!-- Bootstrap CSS (mesmo padrão das outras páginas) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
        }
        .container-page {
            margin-top: 50px;
            margin-bottom: 40px;
        }
        .table thead {
            background-color: #28a745;
            color: #fff;
        }
        .action-buttons button {
            margin-right: 5px;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container container-page">
    <h1 class="text-center mb-4">Gerenciar Usuários</h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($mensagem); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <!-- Formulário para cadastrar novo usuário -->
    <div class="card mb-5 shadow-sm">
        <div class="card-header bg-success text-white">
            <h3 class="mb-0">Cadastrar Novo Usuário</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome:</label>
                        <input type="text" name="nome" id="nome" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">E-mail:</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="senha" class="form-label">Senha:</label>
                        <input type="password" name="senha" id="senha" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="tipo" class="form-label">Tipo:</label>
                        <select name="tipo" id="tipo" class="form-select">
                            <option value="admin">Admin</option>
                            <option value="usuario" selected>Usuário</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="estoque" class="form-label">Estoque do Usuário:</label>
                    <select name="estoque" id="estoque" class="form-select" required>
                        <option value="1">Estoque Principal</option>
                        <option value="2">Almoxarifado 1</option>
                        <option value="3">Almoxarifado 2</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Permissões:</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissoes[cadastrar_usuario]" value="1" id="perm_cad_user">
                        <label class="form-check-label" for="perm_cad_user">Cadastrar Usuário</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissoes[cadastrar_produto]" value="1" id="perm_cad_prod">
                        <label class="form-check-label" for="perm_cad_prod">Cadastrar Produto</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissoes[cadastrar_fornecedor]" value="1" id="perm_cad_forn">
                        <label class="form-check-label" for="perm_cad_forn">Cadastrar Fornecedor</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissoes[entrada_produtos_externos]" value="1" id="perm_entrada_ext">
                        <label class="form-check-label" for="perm_entrada_ext">Entrada de Produtos Externos</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissoes[relatorios]" value="1" id="perm_rel">
                        <label class="form-check-label" for="perm_rel">Relatórios</label>
                    </div>
                </div>
                <button type="submit" name="cadastrar" class="btn btn-success w-100">Cadastrar</button>
            </form>
        </div>
    </div>

    <!-- Tabela de usuários cadastrados -->
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <h3 class="mb-0">Usuários Cadastrados</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>Tipo</th>
                            <th>Estoque</th>
                            <th>Permissões</th>
                            <th style="width: 160px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <form method="POST" action="">
                                    <td><?= $usuario['id'] ?></td>
                                    <td>
                                        <input 
                                            type="text" 
                                            name="nome" 
                                            value="<?= htmlspecialchars($usuario['nome']) ?>" 
                                            class="form-control"
                                        >
                                    </td>
                                    <td>
                                        <input 
                                            type="email" 
                                            name="email" 
                                            value="<?= htmlspecialchars($usuario['email']) ?>" 
                                            class="form-control"
                                        >
                                    </td>
                                    <td>
                                        <select name="tipo" class="form-select" <?= $usuario['tipo'] === 'admin' ? 'disabled' : '' ?>>
                                            <option value="admin" <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            <option value="usuario" <?= $usuario['tipo'] === 'usuario' ? 'selected' : '' ?>>Usuário</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="estoque" class="form-select">
                                            <option value="1" <?= $usuario['estoque_id'] == 1 ? 'selected' : '' ?>>Estoque Principal</option>
                                            <option value="2" <?= $usuario['estoque_id'] == 2 ? 'selected' : '' ?>>Almoxarifado 1</option>
                                            <option value="3" <?= $usuario['estoque_id'] == 3 ? 'selected' : '' ?>>Almoxarifado 2</option>
                                        </select>
                                    </td>
                                    <td>
                                        <?php if ($usuario['tipo'] !== 'admin'): ?>
                                            <?php
                                            $userPermissoes = json_decode($usuario['permissoes'], true) ?: [];
                                            ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissoes[cadastrar_usuario]" value="1" 
                                                    <?= !empty($userPermissoes['cadastrar_usuario']) ? 'checked' : '' ?> 
                                                    id="u<?= $usuario['id'] ?>_cad_user">
                                                <label class="form-check-label" for="u<?= $usuario['id'] ?>_cad_user">Cadastrar Usuário</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissoes[cadastrar_produto]" value="1" 
                                                    <?= !empty($userPermissoes['cadastrar_produto']) ? 'checked' : '' ?> 
                                                    id="u<?= $usuario['id'] ?>_cad_prod">
                                                <label class="form-check-label" for="u<?= $usuario['id'] ?>_cad_prod">Cadastrar Produto</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissoes[cadastrar_fornecedor]" value="1" 
                                                    <?= !empty($userPermissoes['cadastrar_fornecedor']) ? 'checked' : '' ?> 
                                                    id="u<?= $usuario['id'] ?>_cad_forn">
                                                <label class="form-check-label" for="u<?= $usuario['id'] ?>_cad_forn">Cadastrar Fornecedor</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissoes[entrada_produtos_externos]" value="1" 
                                                    <?= !empty($userPermissoes['entrada_produtos_externos']) ? 'checked' : '' ?> 
                                                    id="u<?= $usuario['id'] ?>_ent_ext">
                                                <label class="form-check-label" for="u<?= $usuario['id'] ?>_ent_ext">Entrada de Produtos Externos</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permissoes[relatorios]" value="1" 
                                                    <?= !empty($userPermissoes['relatorios']) ? 'checked' : '' ?> 
                                                    id="u<?= $usuario['id'] ?>_rel">
                                                <label class="form-check-label" for="u<?= $usuario['id'] ?>_rel">Relatórios</label>
                                            </div>
                                        <?php else: ?>
                                            <span>-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <input type="hidden" name="id" value="<?= $usuario['id'] ?>">

                                        <div class="d-flex flex-column gap-2">
                                            <button type="submit" name="editar" class="btn btn-warning btn-sm">
                                                Salvar
                                            </button>
                                            <button type="submit" name="excluir" class="btn btn-danger btn-sm"
                                                onclick="return confirm('Tem certeza que deseja excluir este usuário?')">
                                                Excluir
                                            </button>
                                        </div>
                                    </td>
                                </form>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="text-center mt-3">
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">⬅ Voltar ao Dashboard</a>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
