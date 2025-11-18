<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Mapeia o formato antigo para o usado na navbar
if (isset($_SESSION['usuario'])) {
    $_SESSION['usuario_nome']  = $_SESSION['usuario']['nome'] ?? '';
    $_SESSION['usuario_nivel'] = $_SESSION['usuario']['tipo'] ?? '';
}

$usuario         = $_SESSION['usuario'];
$usuario_tipo    = $usuario['tipo'] ?? 'user';
$usuario_estoque = $usuario['estoque_id'] ?? null;

// Filtros recebidos
$status = $_POST['status'] ?? '';
$busca  = trim($_POST['busca'] ?? '');

// Montagem dinâmica do filtro
$conditions = ["p.ativo = 1"];
$params     = [];
$types      = "";

// Filtro por status
if (!empty($status)) {
    switch ($status) {
        case 'alta':
            $conditions[] = "ep.quantidade > 100";
            break;
        case 'baixa':
            $conditions[] = "ep.quantidade < 20";
            break;
        case 'reabastecer':
            $conditions[] = "ep.quantidade BETWEEN 20 AND 50";
            break;
        case 'vencidos':
            $conditions[] = "p.data_validade < NOW()";
            break;
    }
}

// Filtro por busca (nome ou ID)
if ($busca !== '') {
    $conditions[] = "(p.nome LIKE ? OR p.id = ?)";
    $params[] = "%" . $busca . "%";
    $types   .= "si";
    $params[] = (int)$busca; // ID como inteiro
}

// Monta cláusula WHERE
$where = "WHERE " . implode(" AND ", $conditions);

// SQL principal
$sql = "SELECT 
            p.id, 
            p.nome, 
            p.descricao, 
            p.preco,
            COALESCE(ep.quantidade, 0)  AS estoque1,
            COALESCE(ea1.quantidade, 0) AS estoque2,
            COALESCE(ea2.quantidade, 0) AS estoque3
        FROM produtos p
        LEFT JOIN estoque ep  ON p.id = ep.produto_id  AND ep.localizacao_id  = 1
        LEFT JOIN estoque ea1 ON p.id = ea1.produto_id AND ea1.localizacao_id = 2
        LEFT JOIN estoque ea2 ON p.id = ea2.produto_id AND ea2.localizacao_id = 3
        $where
        ORDER BY p.nome";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Erro ao preparar consulta: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Lista de Produtos</title>

    <!-- Bootstrap CSS para navbar responsiva -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }
        .container-custom {
            max-width: 1100px;
            margin: 30px auto 20px auto;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        h1 {
            text-align: center;
            color: #28a745;
            margin-bottom: 20px;
        }
        .search-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-bottom: 20px;
        }
        .search-bar select,
        .search-bar input[type="text"] {
            padding: 8px 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            min-width: 200px;
        }
        .search-bar button {
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            background-color: #28a745;
            color: #fff;
            cursor: pointer;
        }
        .search-bar button:hover {
            background-color: #218838;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        th, td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }
        th {
            background-color: #28a745;
            color: #fff;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .action-button {
            padding: 6px 12px;
            background-color: #28a745;
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }
        .action-button:hover {
            background-color: #218838;
        }
        .disabled-button {
            padding: 6px 12px;
            background-color: #ccc;
            color: #666;
            border-radius: 6px;
            font-size: 14px;
            cursor: not-allowed;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            text-decoration: none;
            font-weight: bold;
            color: #28a745;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<?php
// === NAVBAR PADRÃO QUE VOCÊ ENVIOU ===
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
        <?php if (isset($_SESSION['usuario_nome'])): ?>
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

<div class="container-custom">
    <h1>Lista de Produtos</h1>

    <form method="post" class="search-bar">
        <select name="status">
            <option value="">Filtro por Status</option>
            <option value="alta"        <?= $status === 'alta'        ? 'selected' : '' ?>>Alta de Estoque</option>
            <option value="baixa"       <?= $status === 'baixa'       ? 'selected' : '' ?>>Baixa de Estoque</option>
            <option value="reabastecer" <?= $status === 'reabastecer' ? 'selected' : '' ?>>Ponto de Pedido</option>
            <option value="vencidos"    <?= $status === 'vencidos'    ? 'selected' : '' ?>>Produtos Vencidos</option>
        </select>
        <input type="text" name="busca" placeholder="Buscar por Nome ou ID"
               value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Filtrar</button>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Descrição</th>
            <th>Valor (R$)</th>
            <th>Estoque Principal</th>
            <th>Almox. 1</th>
            <th>Almox. 2</th>
            <th>Ações</th>
        </tr>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <?php
                $id        = (int)$row['id'];
                $nome      = htmlspecialchars($row['nome'], ENT_QUOTES, 'UTF-8');
                $descricao = htmlspecialchars($row['descricao'], ENT_QUOTES, 'UTF-8');
                $preco     = number_format($row['preco'], 2, ',', '.');
                $estoque1  = (int)$row['estoque1'];
                $estoque2  = (int)$row['estoque2'];
                $estoque3  = (int)$row['estoque3'];

                // Regra de permissão para uso interno
                $podeUsar = false;
                if ($usuario_tipo === 'admin') {
                    $podeUsar = ($estoque1 > 0 || $estoque2 > 0 || $estoque3 > 0);
                } else {
                    if ($usuario_estoque == 1 && $estoque1 > 0) $podeUsar = true;
                    if ($usuario_estoque == 2 && $estoque2 > 0) $podeUsar = true;
                    if ($usuario_estoque == 3 && $estoque3 > 0) $podeUsar = true;
                }
                ?>
                <tr>
                    <td><?= $id ?></td>
                    <td><?= $nome ?></td>
                    <td><?= $descricao ?></td>
                    <td>R$ <?= $preco ?></td>
                    <td><?= $estoque1 ?></td>
                    <td><?= $estoque2 ?></td>
                    <td><?= $estoque3 ?></td>
                    <td>
                        <?php if ($podeUsar): ?>
                            <a class="action-button" href="registrar_uso_interno.php?produto_id=<?= $id ?>">Uso Interno</a>
                        <?php else: ?>
                            <span class="disabled-button">Sem Estoque</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8">Nenhum produto encontrado com os filtros selecionados.</td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="back-link">
        <a href="dashboard.php">← Voltar para o Início</a>
    </div>
</div>

<!-- JS do Bootstrap para o menu responsivo funcionar -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
