<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$usuario     = $_SESSION['usuario'];

// Garante que a navbar tenha os dados que ela espera
$_SESSION['usuario_nome']  = $usuario['nome'] ?? '';
$_SESSION['usuario_nivel'] = $usuario['tipo'] ?? '';

$permissoes  = is_array($usuario['permissoes'] ?? null)
    ? $usuario['permissoes']
    : (is_string($usuario['permissoes'] ?? null) ? json_decode($usuario['permissoes'], true) : []);

$is_admin    = ($usuario['tipo'] ?? '') === 'admin';

// Determinar o estoque de origem com base no tipo de usuário
if ($is_admin) {
    $estoque_origem_id = null; // Admin pode escolher o estoque
} else {
    $estoque_origem_id = (int)$usuario['estoque_id']; // Estoque fixado para usuários comuns
}

// Consultar produtos e estoques
$sql_produtos = "
    SELECT 
        p.id, 
        p.nome, 
        COALESCE(SUM(CASE WHEN e.localizacao_id = 1 THEN e.quantidade ELSE 0 END), 0) AS estoque_principal,
        COALESCE(SUM(CASE WHEN e.localizacao_id = 2 THEN e.quantidade ELSE 0 END), 0) AS almoxarifado_1,
        COALESCE(SUM(CASE WHEN e.localizacao_id = 3 THEN e.quantidade ELSE 0 END), 0) AS almoxarifado_2
    FROM produtos p
    LEFT JOIN estoque e ON p.id = e.produto_id
    GROUP BY p.id, p.nome
";
$result_produtos = $conn->query($sql_produtos);

// Consultar almoxarifados relevantes (1, 2 e 3)
$sql_almoxarifados = "SELECT id, descricao FROM localizacao WHERE id IN (1, 2, 3)";
$result_almoxarifados = $conn->query($sql_almoxarifados);

// Descrição do estoque de origem (para usuário não-admin)
$estoque_origem_descricao = '';
if ($estoque_origem_id) {
    $sql_estoque_origem = "SELECT descricao FROM localizacao WHERE id = ?";
    $stmt_origem = $conn->prepare($sql_estoque_origem);
    $stmt_origem->bind_param("i", $estoque_origem_id);
    $stmt_origem->execute();
    $result_origem = $stmt_origem->get_result();
    if ($row = $result_origem->fetch_assoc()) {
        $estoque_origem_descricao = $row['descricao'];
    }
    $stmt_origem->close();
}

$mensagens_sucesso = [];
$mensagens_erro    = [];

// Processar a solicitação de transferência
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $almoxarifado_origem  = $is_admin ? (int)($_POST['almoxarifado_origem'] ?? 0) : $estoque_origem_id;
    $almoxarifado_destino = (int)($_POST['almoxarifado_destino'] ?? 0);
    $produtos_selecionados = $_POST['produtos_selecionados'] ?? [];

    if (!$almoxarifado_origem || !$almoxarifado_destino) {
        $mensagens_erro[] = "Selecione almoxarifado de origem e destino.";
    } elseif ($almoxarifado_origem === $almoxarifado_destino) {
        $mensagens_erro[] = "Origem e destino não podem ser o mesmo almoxarifado.";
    } elseif (empty($produtos_selecionados)) {
        $mensagens_erro[] = "Nenhum produto foi selecionado para transferência.";
    } else {
        $sql_insert = "INSERT INTO solicitacoes 
                       (produto_id, quantidade, almoxarifado_origem, almoxarifado_destino, usuario_id) 
                       VALUES (?, ?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);

        if (!$stmt_insert) {
            $mensagens_erro[] = "Erro ao preparar inserção: " . $conn->error;
        } else {
            foreach ($produtos_selecionados as $produto_id) {
                $produto_id = (int)$produto_id;
                $campo_qtd = "quantidade_" . $produto_id;
                $quantidade = isset($_POST[$campo_qtd]) ? (int)$_POST[$campo_qtd] : 0;

                if ($quantidade <= 0) {
                    $mensagens_erro[] = "Quantidade inválida para o produto ID {$produto_id}.";
                    continue;
                }

                $stmt_insert->bind_param(
                    "iiiii",
                    $produto_id,
                    $quantidade,
                    $almoxarifado_origem,
                    $almoxarifado_destino,
                    $usuario['id']
                );

                if ($stmt_insert->execute()) {
                    $mensagens_sucesso[] = "Solicitação criada para o produto ID {$produto_id} (Qtd: {$quantidade}).";
                } else {
                    $mensagens_erro[] = "Erro ao criar solicitação para produto ID {$produto_id}: " . $stmt_insert->error;
                }
            }
            $stmt_insert->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Transferência de Produtos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php
// === NAVBAR PADRÃO (a que você mandou) ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Descobre a página atual para marcar o menu "ativo"
$paginaAtual = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="dashboard.php">📦 Sistema de Estoque</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarConteudo" aria-controls="navbarConteudo" aria-expanded="false" aria-label="Alternar navegação">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarConteudo">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= ($paginaAtual == 'dashboard.php') ? 'active' : '' ?>" href="dashboard.php">🏠 Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($paginaAtual == 'cadastrar_produto.php') ? 'active' : '' ?>" href="cadastrar_produto.php">🛒 Produtos</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($paginaAtual == 'lista_fornecedores.php') ? 'active' : '' ?>" href="lista_fornecedores.php">🏭 Fornecedores</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($paginaAtual == 'ver_produtos.php') ? 'active' : '' ?>" href="ver_produtos.php">📊 Estoque</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($paginaAtual == 'relatorios.php') ? 'active' : '' ?>" href="relatorios.php">📑 Relatórios</a>
        </li>

        <?php if (isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] === 'admin'): ?>
          <li class="nav-item">
            <a class="nav-link <?= ($paginaAtual == 'painel_admin.php') ? 'active' : '' ?>" href="painel_admin.php">⚙️ Painel Administrativo</a>
          </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (isset($_SESSION['usuario_nome']) && $_SESSION['usuario_nome']): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="perfilDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              👤 <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="perfilDropdown">
              <li><a class="dropdown-item" href="perfil.php">Meu Perfil</a></li>
              <?php if (isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] === 'admin'): ?>
                <li><a class="dropdown-item" href="painel_admin.php">Painel Administrativo</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="logout.php">Sair</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link <?= ($paginaAtual == 'login.php') ? 'active' : '' ?>" href="login.php">Entrar</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<!-- === FIM NAVBAR === -->

    <div class="container my-4">
        <h1 class="text-center mb-4">Solicitar Transferência de Produtos</h1>

        <!-- Mensagens -->
        <?php if (!empty($mensagens_sucesso)): ?>
            <div class="alert alert-success">
                <ul class="mb-0">
                    <?php foreach ($mensagens_sucesso as $msg): ?>
                        <li><?= htmlspecialchars($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensagens_erro)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($mensagens_erro as $msg): ?>
                        <li><?= htmlspecialchars($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="">
                    <!-- Almoxarifado de Origem -->
                    <div class="mb-3">
                        <label for="almoxarifado_origem" class="form-label">Almoxarifado de Origem:</label>
                        <?php if ($is_admin): ?>
                            <select name="almoxarifado_origem" id="almoxarifado_origem" class="form-select" required>
                                <option value="" disabled selected>Selecione o almoxarifado de origem</option>
                                <?php
                                if ($result_almoxarifados) {
                                    $result_almoxarifados->data_seek(0);
                                    while ($almoxarifado = $result_almoxarifados->fetch_assoc()): ?>
                                        <option value="<?= (int)$almoxarifado['id'] ?>">
                                            <?= htmlspecialchars($almoxarifado['descricao']) ?>
                                        </option>
                                    <?php endwhile;
                                }
                                ?>
                            </select>
                        <?php else: ?>
                            <p class="mb-1">
                                <strong><?= htmlspecialchars($estoque_origem_descricao) ?></strong>
                            </p>
                            <input type="hidden" name="almoxarifado_origem" value="<?= (int)$estoque_origem_id ?>">
                        <?php endif; ?>
                    </div>

                    <!-- Almoxarifado de Destino -->
                    <div class="mb-4">
                        <label for="almoxarifado_destino" class="form-label">Almoxarifado de Destino:</label>
                        <select name="almoxarifado_destino" id="almoxarifado_destino" class="form-select" required>
                            <option value="" disabled selected>Selecione o almoxarifado de destino</option>
                            <?php
                            if ($result_almoxarifados) {
                                $result_almoxarifados->data_seek(0);
                                while ($almoxarifado = $result_almoxarifados->fetch_assoc()): ?>
                                    <option value="<?= (int)$almoxarifado['id'] ?>">
                                        <?= htmlspecialchars($almoxarifado['descricao']) ?>
                                    </option>
                                <?php endwhile;
                            }
                            ?>
                        </select>
                    </div>

                    <!-- Tabela de produtos -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-success">
                                <tr>
                                    <th>Selecionar</th>
                                    <th>ID</th>
                                    <th>Produto</th>
                                    <th>Estoque Principal</th>
                                    <th>Almoxarifado 1</th>
                                    <th>Almoxarifado 2</th>
                                    <th>Quantidade a Transferir</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($result_produtos && $result_produtos->num_rows > 0): ?>
                                <?php while ($produto = $result_produtos->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <input 
                                                type="checkbox" 
                                                name="produtos_selecionados[]" 
                                                value="<?= (int)$produto['id'] ?>">
                                        </td>
                                        <td><?= (int)$produto['id'] ?></td>
                                        <td><?= htmlspecialchars($produto['nome']) ?></td>
                                        <td><?= (int)$produto['estoque_principal'] ?></td>
                                        <td><?= (int)$produto['almoxarifado_1'] ?></td>
                                        <td><?= (int)$produto['almoxarifado_2'] ?></td>
                                        <td style="max-width: 120px;">
                                            <input 
                                                type="number" 
                                                name="quantidade_<?= (int)$produto['id'] ?>" 
                                                class="form-control form-control-sm" 
                                                min="1">
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">Nenhum produto disponível encontrado.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-success px-4">
                            Solicitar Transferência
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="mt-3 text-center">
            <a href="dashboard.php" class="btn btn-link">← Voltar ao Dashboard</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
