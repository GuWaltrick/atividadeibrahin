<?php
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
            <a class="nav-link <?= ($paginaAtual == 'gerenciar_usuarios.php') ? 'active' : '' ?>" href="gerenciar_usuarios.php">⚙️ Painel Administrativo</a>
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
