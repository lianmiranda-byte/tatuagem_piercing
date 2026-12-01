<?php
$nivelAtual = $_SESSION['usuario_nivel'] ?? 'Cliente';
$paginaMenu = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verso Sobre Pele — Sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/studio_tatuagem/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">

<nav class="navbar navbar-expand-lg navbar-dark bg-black border-bottom border-secondary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-uppercase" href="<?= $nivelAtual === 'Cliente' ? '/studio_tatuagem/pages/agendamentos.php' : '/studio_tatuagem/index.php' ?>">
            <i class="bi bi-droplet-half text-danger"></i> Verso Sobre Pele
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuNav">
            <ul class="navbar-nav me-auto gap-1">
                <?php if ($nivelAtual === 'Cliente'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $paginaMenu === 'agendamentos.php' ? 'active' : '' ?>" href="/studio_tatuagem/pages/agendamentos.php">
                            <i class="bi bi-calendar-check me-1"></i> Meus Agendamentos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $paginaMenu === 'cliente_perfil.php' ? 'active' : '' ?>" href="/studio_tatuagem/pages/cliente_perfil.php">
                            <i class="bi bi-person-gear me-1"></i> Atualizar Informações
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $paginaMenu === 'index.php' ? 'active' : '' ?>" href="/studio_tatuagem/index.php">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $paginaMenu === 'agendamentos.php' ? 'active' : '' ?>" href="/studio_tatuagem/pages/agendamentos.php">
                            <i class="bi bi-calendar3 me-1"></i> Agenda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($paginaMenu, ['clientes.php', 'cliente_editar.php']) ? 'active' : '' ?>" href="/studio_tatuagem/pages/clientes.php">
                            <i class="bi bi-people me-1"></i> Clientes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $paginaMenu === 'profissionais.php' ? 'active' : '' ?>" href="/studio_tatuagem/pages/profissionais.php">
                            <i class="bi bi-brush me-1"></i> Profissionais
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $paginaMenu === 'estoque.php' ? 'active' : '' ?>" href="/studio_tatuagem/pages/estoque.php">
                            <i class="bi bi-box-seam me-1"></i> Estoque
                        </a>
                    </li>
                    <?php if ($nivelAtual === 'Admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $paginaMenu === 'relatorios.php' ? 'active' : '' ?>" href="/studio_tatuagem/pages/relatorios.php">
                                <i class="bi bi-graph-up-arrow me-1"></i> Relatórios
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <small class="text-secondary">
                    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['usuario_nome'] ?? '') ?>
                    <span class="badge bg-secondary ms-1"><?= htmlspecialchars($nivelAtual) ?></span>
                </small>
                <a href="/studio_tatuagem/actions/logout.php" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-box-arrow-right"></i> Sair
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert alert-<?= $_SESSION['flash']['tipo'] ?> alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['flash']['mensagem']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>