<?php
include 'conexao.php'; // Incluindo o arquivo de conexão
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$usuario            = $_SESSION['usuario'];
$estoque_id_usuario = $usuario['estoque_id'] ?? null; // Estoque ao qual o usuário tem acesso
$usuario_tipo       = $usuario['tipo'] ?? 'usuario';

// Mapeia para as chaves usadas pela navbar
$_SESSION['usuario_nome']  = $usuario['nome'] ?? '';
$_SESSION['usuario_nivel'] = $usuario['tipo'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Solicitações - Ver Solicitações</title>

    <!-- Bootstrap CSS para navbar responsiva -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Roboto', Arial, sans-serif;
            background-color: #eaf0f6;
            color: #333;
            margin: 0;
        }
        .container-custom {
            max-width: 95%;
            margin: 80px auto 30px auto; /* margem superior para não ficar colado na navbar */
            padding: 20px;
            background: #fff;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.08);
            border-radius: 8px;
        }
        h1 {
            text-align: center;
            color: #007bff;
            font-size: 1.6em;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 0.95em;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: center;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        button {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 1em;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 5px;
        }
        button:hover {
            background-color: #218838;
        }
        .no-permission {
            color: #999;
            font-size: 0.9em;
        }
        .back-link {
            text-align: center;
            margin-top: 10px;
        }
        .back-link a {
            text-decoration: none;
            color: #007bff;
            font-weight: bold;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
        .section-divider {
            margin: 25px auto;
            max-width: 95%;
            border: 0;
            border-top: 1px dashed #ccc;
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

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm fixed-top">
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

    <div class="container-custom">
        <h1>Solicitações Pendentes (Saída)</h1>
        <form method="POST" action="confirma_saida.php">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produto</th>
                        <th>Quantidade</th>
                        <th>Origem</th>
                        <th>Destino</th>
                        <th>Status</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Quem confirma a SAÍDA é o almoxarifado de ORIGEM (ou admin)
                    $sql_pendentes = "
                        SELECT 
                            s.id,
                            p.nome AS produto,
                            s.quantidade,
                            lo.descricao AS origem,
                            ld.descricao AS destino,
                            s.status,
                            s.almoxarifado_origem,
                            s.almoxarifado_destino
                        FROM solicitacoes s
                        JOIN produtos p     ON s.produto_id = p.id
                        JOIN localizacao lo ON s.almoxarifado_origem  = lo.id
                        JOIN localizacao ld ON s.almoxarifado_destino = ld.id
                        WHERE s.status = 'aguardando_envio'
                    ";

                    $result_pendentes = $conn->query($sql_pendentes);

                    if ($result_pendentes && $result_pendentes->num_rows > 0):
                        while ($row = $result_pendentes->fetch_assoc()):
                            $id                 = (int)$row['id'];
                            $produto            = htmlspecialchars($row['produto'], ENT_QUOTES, 'UTF-8');
                            $quantidade         = (int)$row['quantidade'];
                            $origem             = htmlspecialchars($row['origem'], ENT_QUOTES, 'UTF-8');
                            $destino            = htmlspecialchars($row['destino'], ENT_QUOTES, 'UTF-8');
                            $status_solicitacao = htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8');
                            $almox_origem       = (int)$row['almoxarifado_origem'];
                            ?>
                            <tr>
                                <td><?= $id ?></td>
                                <td><?= $produto ?></td>
                                <td><?= $quantidade ?></td>
                                <td><?= $origem ?></td>
                                <td><?= $destino ?></td>
                                <td><?= $status_solicitacao ?></td>
                                <td>
                                    <?php if ($usuario_tipo === 'admin' || $almox_origem === (int)$estoque_id_usuario): ?>
                                        <input type="checkbox" name="solicitacoes_saida[]" value="<?= $id ?>">
                                    <?php else: ?>
                                        <span class="no-permission">Sem permissão</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile;
                    else: ?>
                        <tr><td colspan="7">Nenhuma solicitação pendente encontrada.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <button type="submit" name="confirmar_saida">Confirmar Saída</button>
        </form>
    </div>

    <hr class="section-divider">

    <div class="container-custom">
        <h1>Produtos Prontos para Entrada (Entrada)</h1>
        <form method="POST" action="confirma_entrada.php">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produto</th>
                        <th>Quantidade</th>
                        <th>Origem</th>
                        <th>Destino</th>
                        <th>Status</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Quem confirma a ENTRADA é o almoxarifado de DESTINO (ou admin)
                    $sql_transito = "
                        SELECT 
                            s.id,
                            p.nome AS produto,
                            s.quantidade,
                            lo.descricao AS origem,
                            ld.descricao AS destino,
                            s.status,
                            s.almoxarifado_destino
                        FROM solicitacoes s
                        JOIN produtos p     ON s.produto_id = p.id
                        JOIN localizacao lo ON s.almoxarifado_origem  = lo.id
                        JOIN localizacao ld ON s.almoxarifado_destino = ld.id
                        WHERE s.status = 'em_transito'
                    ";

                    $result_transito = $conn->query($sql_transito);

                    if ($result_transito && $result_transito->num_rows > 0):
                        while ($row = $result_transito->fetch_assoc()):
                            $id                 = (int)$row['id'];
                            $produto            = htmlspecialchars($row['produto'], ENT_QUOTES, 'UTF-8');
                            $quantidade         = (int)$row['quantidade'];
                            $origem             = htmlspecialchars($row['origem'], ENT_QUOTES, 'UTF-8');
                            $destino            = htmlspecialchars($row['destino'], ENT_QUOTES, 'UTF-8');
                            $status_solicitacao = htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8');
                            $almox_destino      = (int)$row['almoxarifado_destino'];
                            ?>
                            <tr>
                                <td><?= $id ?></td>
                                <td><?= $produto ?></td>
                                <td><?= $quantidade ?></td>
                                <td><?= $origem ?></td>
                                <td><?= $destino ?></td>
                                <td><?= $status_solicitacao ?></td>
                                <td>
                                    <?php if ($usuario_tipo === 'admin' || $almox_destino === (int)$estoque_id_usuario): ?>
                                        <input type="checkbox" name="solicitacoes_entrada[]" value="<?= $id ?>">
                                    <?php else: ?>
                                        <span class="no-permission">Sem permissão</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile;
                    else: ?>
                        <tr><td colspan="7">Nenhum produto encontrado para entrada.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <button type="submit" name="confirmar_entrada">Confirmar Entrada</button>
        </form>

        <div class="back-link">
            <a href="dashboard.php">← Voltar ao Dashboard</a>
        </div>
    </div>

<!-- JS do Bootstrap para o menu responsivo funcionar -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
