<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host     = '127.0.0.1';
$dbname   = 'studio_tatuagem_db';$username = 'root';
$password = '';$charset  = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=$charset",
        $username,$password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Erro crítico de conexão: " . $e->getMessage());
}

function setFlash($tipo, $mensagem) {$_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' =>$mensagem];
}

// Rotas públicas que não exigem login
$paginaAtual     = basename($_SERVER['PHP_SELF']);$paginasPublicas = ['login.php', 'cliente_registrar.php'];

if (!in_array($paginaAtual, $paginasPublicas, true) && !isset($_SESSION['usuario_id'])) {
    header('Location: /studio_tatuagem/login.php');
    exit;
}

// Controle de acesso por perfil (RF06 / RNF05): Cliente só acessa sua própria agenda
$nivelUsuario = $_SESSION['usuario_nivel'] ?? '';$paginasRestritasStaff = [
    'index.php',
    'clientes.php',
    'cliente_editar.php',
    'profissionais.php',
    'estoque.php',
    'relatorios.php',
    'sessao_detalhes.php',
];

if (isset($_SESSION['usuario_id']) &&$nivelUsuario === 'Cliente' && in_array($paginaAtual,$paginasRestritasStaff, true)) {
    setFlash('warning', 'Acesso restrito: você foi redirecionado para a sua área de agendamentos.');
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}