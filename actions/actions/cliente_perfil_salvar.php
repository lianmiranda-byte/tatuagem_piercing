<?php
require_once __DIR__ . '/../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['usuario_nivel'] ?? '') !== 'Cliente' || empty($_SESSION['id_cliente'])) {
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

$idCliente          = (int) $_SESSION['id_cliente'];
$idUsuario          = (int) ($_SESSION['usuario_id'] ?? 0);
$possuiAlergia      = ($_POST['possui_alergia'] ?? 'nao') === 'sim';
$alergiasTexto      = trim($_POST['alergias'] ?? '');
$obsMedicasTexto    = trim($_POST['observacoes_medicas'] ?? '');
$emailCliente       = trim($_POST['email_cliente'] ?? '');
$telefoneCliente    = trim($_POST['telefone_cliente'] ?? '');
$contatoEmergencia  = trim($_POST['contato_emergencia'] ?? '');
$instagramCliente   = trim($_POST['instagram_cliente'] ?? '');
$novaSenha          = $_POST['nova_senha'] ?? '';
$confirmarSenha     = $_POST['confirmar_senha'] ?? '';

if ($emailCliente === '' || !filter_var($emailCliente, FILTER_VALIDATE_EMAIL)) {
    setFlash('danger', 'Informe um endereço de e-mail válido.');
    header('Location: /studio_tatuagem/pages/cliente_perfil.php');
    exit;
}

if ($telefoneCliente === '') {
    setFlash('danger', 'O telefone/WhatsApp é obrigatório.');
    header('Location: /studio_tatuagem/pages/cliente_perfil.php');
    exit;
}

if ($possuiAlergia && $alergiasTexto === '') {
    setFlash('danger', 'Como você marcou que possui alergia, descreva qual(is) substância(s).');
    header('Location: /studio_tatuagem/pages/cliente_perfil.php');
    exit;
}

if ($novaSenha !== '') {
    if (strlen($novaSenha) < 6) {
        setFlash('danger', 'A nova senha deve ter no mínimo 6 caracteres.');
        header('Location: /studio_tatuagem/pages/cliente_perfil.php');
        exit;
    }
    if ($novaSenha !== $confirmarSenha) {
        setFlash('danger', 'A confirmação da nova senha não coincide.');
        header('Location: /studio_tatuagem/pages/cliente_perfil.php');
        exit;
    }
}

try {
    // Verifica se o e-mail já pertence a outra conta
    $stmtDupCli = $pdo->prepare("SELECT id_cliente FROM cliente WHERE email_cliente = :email AND id_cliente <> :id LIMIT 1");
    $stmtDupCli->execute([':email' => $emailCliente, ':id' => $idCliente]);
    if ($stmtDupCli->fetch()) {
        setFlash('danger', 'Este e-mail já está vinculado a outro cliente.');
        header('Location: /studio_tatuagem/pages/cliente_perfil.php');
        exit;
    }

    $stmtDupUsr = $pdo->prepare("SELECT id_usuario FROM usuario WHERE email = :email AND id_usuario <> :uid LIMIT 1");
    $stmtDupUsr->execute([':email' => $emailCliente, ':uid' => $idUsuario]);
    if ($stmtDupUsr->fetch()) {
        setFlash('danger', 'Este e-mail já está em uso por outro usuário.');
        header('Location: /studio_tatuagem/pages/cliente_perfil.php');
        exit;
    }

    // Busca data_nascimento para manter o aviso de menor de idade (RN02) caso aplicável
    $stmtAtual = $pdo->prepare("SELECT data_nascimento FROM cliente WHERE id_cliente = :id LIMIT 1");
    $stmtAtual->execute([':id' => $idCliente]);
    $dadosAtuais = $stmtAtual->fetch();

    $alergiasFinal   = $possuiAlergia ? $alergiasTexto : 'Nenhuma';
    $obsMedicasFinal = $obsMedicasTexto !== '' ? $obsMedicasTexto : 'Sem observações';
    $instaFinal      = $instagramCliente !== '' ? $instagramCliente : 'Não informado';
    $emergenciaFinal = $contatoEmergencia !== '' ? $contatoEmergencia : null;

    if (!empty($dadosAtuais['data_nascimento'])) {
        $idade = (new DateTime($dadosAtuais['data_nascimento']))->diff(new DateTime('today'))->y;
        if ($idade < 18) {
            $avisoIdade = "[MENOR DE IDADE - {$idade} anos: exigir presença dos pais e documento]";
            $obsMedicasFinal = ($obsMedicasFinal === 'Sem observações')
                ? $avisoIdade
                : $avisoIdade . ' ' . $obsMedicasFinal;
        }
    }

    $pdo->beginTransaction();

    $stmtUpdCli = $pdo->prepare("
        UPDATE cliente
        SET email_cliente = :email,
            telefone_cliente = :telefone,
            contato_emergencia = :emergencia,
            instagram_cliente = :insta,
            alergias = :alergias,
            observacoes_medicas = :obs
        WHERE id_cliente = :id
    ");
    $stmtUpdCli->execute([
        ':email'      => $emailCliente,
        ':telefone'   => $telefoneCliente,
        ':emergencia' => $emergenciaFinal,
        ':insta'      => $instaFinal,
        ':alergias'   => $alergiasFinal,
        ':obs'        => $obsMedicasFinal,
        ':id'         => $idCliente,
    ]);

    if ($idUsuario > 0) {
        if ($novaSenha !== '') {
            $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
            $stmtUpdUsr = $pdo->prepare("UPDATE usuario SET email = :email, senha = :senha WHERE id_usuario = :uid");
            $stmtUpdUsr->execute([':email' => $emailCliente, ':senha' => $senhaHash, ':uid' => $idUsuario]);
        } else {
            $stmtUpdUsr = $pdo->prepare("UPDATE usuario SET email = :email WHERE id_usuario = :uid");
            $stmtUpdUsr->execute([':email' => $emailCliente, ':uid' => $idUsuario]);
        }
    }

    $pdo->commit();

    setFlash('success', 'Suas informações e ficha de alergias foram atualizadas com sucesso!');
    header('Location: /studio_tatuagem/pages/cliente_perfil.php');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Não foi possível salvar as alterações. Tente novamente.');
    header('Location: /studio_tatuagem/pages/cliente_perfil.php');
    exit;
}