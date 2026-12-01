<?php
require_once __DIR__ . '/../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php?aba=cadastro');
    exit;
}

function voltarComErro(string $mensagem, array $dadosForm): void {
    $_SESSION['erro_cadastro'] = $mensagem;
    unset($dadosForm['senha'], $dadosForm['confirmar_senha']);
    $_SESSION['form_cadastro'] = $dadosForm;
    header('Location: ../login.php?aba=cadastro');
    exit;
}

// 1. Coleta e sanitização básica (RF02)
$nome_cliente        = trim($_POST['nome_cliente'] ?? '');
$cpf_raw             = $_POST['cpf_cliente'] ?? '';
$cpf_cliente         = preg_replace('/\D/', '', $cpf_raw); // Mantém apenas os 11 números (CHAR(11))
$data_nascimento     = trim($_POST['data_nascimento'] ?? '');
$telefone_cliente    = trim($_POST['telefone_cliente'] ?? '');
$contato_emergencia  = trim($_POST['contato_emergencia'] ?? '');
$instagram_cliente   = trim($_POST['instagram_cliente'] ?? '');
$alergias            = trim($_POST['alergias'] ?? '');
$observacoes_medicas = trim($_POST['observacoes_medicas'] ?? '');
$email_cliente       = trim($_POST['email_cliente'] ?? '');
$senha               = $_POST['senha'] ?? '';
$confirmar_senha     = $_POST['confirmar_senha'] ?? '';
$ciente_menor        = isset($_POST['ciente_menor']);
$aceite_lgpd         = isset($_POST['aceite_lgpd']);

// 2. Validações de obrigatoriedade e formato
if ($nome_cliente === '' || $cpf_cliente === '' || $data_nascimento === '' || $telefone_cliente === '' || $email_cliente === '' || $senha === '') {
    voltarComErro('Preencha todos os campos obrigatórios marcados com *.', $_POST);
}

if (strlen($cpf_cliente) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf_cliente)) {
    voltarComErro('Informe um CPF válido com 11 dígitos.', $_POST);
}

if (!filter_var($email_cliente, FILTER_VALIDATE_EMAIL)) {
    voltarComErro('Informe um endereço de e-mail válido.', $_POST);
}

if (strlen($senha) < 6) {
    voltarComErro('A senha deve ter no mínimo 6 caracteres.', $_POST);
}

if ($senha !== $confirmar_senha) {
    voltarComErro('As senhas digitadas não coincidem.', $_POST);
}

if (!$aceite_lgpd) {
    voltarComErro('É necessário aceitar o termo de privacidade e sigilo de dados (LGPD).', $_POST);
}

// 3. Validação de Idade e Autorização de Menores (RF09 / RN02)
$dtNasc = DateTime::createFromFormat('Y-m-d', $data_nascimento);
$hoje   = new DateTime('today');

if (!$dtNasc || $dtNasc > $hoje) {
    voltarComErro('Data de nascimento inválida.', $_POST);
}

$idade = $dtNasc->diff($hoje)->y;

if ($idade < 13) {
    voltarComErro('Conforme a norma do estúdio (RN02), a idade mínima para cadastro e atendimento é de 13 anos.', $_POST);
}

if ($idade < 18 && !$ciente_menor) {
    voltarComErro('Para menores de 18 anos, é obrigatório confirmar ciência da exigência de acompanhamento presencial dos pais/responsável (RN02).', $_POST);
}

// Valores padrão conforme definição da Etapa 5
$alergiasFinal      = $alergias !== '' ? $alergias : 'Nenhuma';
$obsMedicasFinal    = $observacoes_medicas !== '' ? $observacoes_medicas : 'Sem observações';
$instagramFinal     = $instagram_cliente !== '' ? $instagram_cliente : 'Não informado';
$emergenciaFinal    = $contato_emergencia !== '' ? $contato_emergencia : null;

// Se for menor de idade, registra automaticamente nas observações médicas para alerta da equipe
if ($idade < 18) {
    $avisoIdade = "[MENOR DE IDADE - {$idade} anos: exigir presença dos pais e documento]";
    $obsMedicasFinal = ($obsMedicasFinal === 'Sem observações')
        ? $avisoIdade
        : $avisoIdade . ' ' . $obsMedicasFinal;
}

// 4. Criptografia da senha (RNF01)
$senhaHash = password_hash($senha, PASSWORD_DEFAULT);

try {
    // Suporte compatível tanto para PDO quanto para MySQLi (dependendo do seu config/conexao.php)
    if (isset($pdo) && $pdo instanceof PDO) {
        // Verifica duplicidade de CPF ou E-mail (UNIQUE)
        $stmtCheck = $pdo->prepare("SELECT id_cliente FROM cliente WHERE cpf_cliente = :cpf OR email_cliente = :email LIMIT 1");
        $stmtCheck->execute([':cpf' => $cpf_cliente, ':email' => $email_cliente]);
        if ($stmtCheck->fetch()) {
            voltarComErro('Já existe um cliente cadastrado com este CPF ou e-mail.', $_POST);
        }

        $stmtUser = $pdo->prepare("SELECT id_usuario FROM usuario WHERE email = :email LIMIT 1");
        $stmtUser->execute([':email' => $email_cliente]);
        if ($stmtUser->fetch()) {
            voltarComErro('Este e-mail já está em uso no sistema.', $_POST);
        }

        $pdo->beginTransaction();

        $sqlCliente = "INSERT INTO cliente 
            (nome_cliente, cpf_cliente, email_cliente, telefone_cliente, data_nascimento, alergias, observacoes_medicas, instagram_cliente, contato_emergencia)
            VALUES (:nome, :cpf, :email, :telefone, :nasc, :alergias, :obs, :insta, :emergencia)";
        $stmtCli = $pdo->prepare($sqlCliente);
        $stmtCli->execute([
            ':nome'       => $nome_cliente,
            ':cpf'        => $cpf_cliente,
            ':email'      => $email_cliente,
            ':telefone'   => $telefone_cliente,
            ':nasc'       => $data_nascimento,
            ':alergias'   => $alergiasFinal,
            ':obs'        => $obsMedicasFinal,
            ':insta'      => $instagramFinal,
            ':emergencia' => $emergenciaFinal,
        ]);

        $idCliente = $pdo->lastInsertId();

        $sqlUsuario = "INSERT INTO usuario (nome, email, senha, nivel, id_cliente) VALUES (:nome, :email, :senha, 'Cliente', :id_cliente)";
        $stmtUsr = $pdo->prepare($sqlUsuario);
        $stmtUsr->execute([
            ':nome'       => $nome_cliente,
            ':email'      => $email_cliente,
            ':senha'      => $senhaHash,
            ':id_cliente' => $idCliente,
        ]);

        $pdo->commit();

    } elseif (isset($conn) && $conn instanceof mysqli) {
        $stmtCheck = $conn->prepare("SELECT id_cliente FROM cliente WHERE cpf_cliente = ? OR email_cliente = ? LIMIT 1");
        $stmtCheck->bind_param("ss", $cpf_cliente, $email_cliente);
        $stmtCheck->execute();
        $stmtCheck->store_result();
        if ($stmtCheck->num_rows > 0) {
            voltarComErro('Já existe um cliente cadastrado com este CPF ou e-mail.', $_POST);
        }

        $stmtUser = $conn->prepare("SELECT id_usuario FROM usuario WHERE email = ? LIMIT 1");
        $stmtUser->bind_param("s", $email_cliente);
        $stmtUser->execute();
        $stmtUser->store_result();
        if ($stmtUser->num_rows > 0) {
            voltarComErro('Este e-mail já está em uso no sistema.', $_POST);
        }

        $conn->begin_transaction();

        $sqlCliente = "INSERT INTO cliente 
            (nome_cliente, cpf_cliente, email_cliente, telefone_cliente, data_nascimento, alergias, observacoes_medicas, instagram_cliente, contato_emergencia)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtCli = $conn->prepare($sqlCliente);
        $stmtCli->bind_param(
            "sssssssss",
            $nome_cliente,
            $cpf_cliente,
            $email_cliente,
            $telefone_cliente,
            $data_nascimento,
            $alergiasFinal,
            $obsMedicasFinal,
            $instagramFinal,
            $emergenciaFinal
        );
        $stmtCli->execute();
        $idCliente = $conn->insert_id;

        $sqlUsuario = "INSERT INTO usuario (nome, email, senha, nivel, id_cliente) VALUES (?, ?, ?, 'Cliente', ?)";
        $stmtUsr = $conn->prepare($sqlUsuario);
        $stmtUsr->bind_param("sssi", $nome_cliente, $email_cliente, $senhaHash, $idCliente);
        $stmtUsr->execute();

        $conn->commit();
    } else {
        voltarComErro('Erro interno: conexão com o banco de dados não encontrada.', $_POST);
    }

    $_SESSION['sucesso_cadastro'] = 'Conta criada com sucesso! Faça login abaixo para acessar o sistema.';
    header('Location: ../login.php?aba=login');
    exit;

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    } elseif (isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }
    voltarComErro('Não foi possível concluir o cadastro. Verifique os dados e tente novamente.', $_POST);
}