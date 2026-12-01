<?php
require_once __DIR__ . '/../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

$isCliente      = (($_SESSION['usuario_nivel'] ?? '') === 'Cliente');
$id_cliente     = $isCliente ? (int) ($_SESSION['id_cliente'] ?? 0) : (int) ($_POST['id_cliente'] ?? 0);
$id_prof        = (int) ($_POST['id_profissional'] ?? 0);
$data_hora_raw  = trim($_POST['data_hora'] ?? '');
$procedimento   = trim($_POST['procedimento'] ?? '');
$valor_sessao   = (float) ($_POST['valor_sessao'] ?? 0);
$id_pagamento   = !empty($_POST['id_pagamento']) ? (int) $_POST['id_pagamento'] : null;

if ($id_cliente <= 0 || $id_prof <= 0 || $data_hora_raw === '' || $procedimento === '' || $valor_sessao <= 0) {
    setFlash('danger', 'Preencha todos os campos obrigatórios corretamente.');
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

$data_hora = date('Y-m-d H:i:s', strtotime($data_hora_raw));

// 1. Busca o profissional e sua sala fixa no banco de dados
$stmtProf = $pdo->prepare("SELECT nome_profissional, especialidade, sala_padrao, ativo FROM profissional WHERE id_profissional = :id LIMIT 1");
$stmtProf->execute([':id' => $id_prof]);
$profissional = $stmtProf->fetch();

if (!$profissional || (int) $profissional['ativo'] !== 1) {
    setFlash('danger', 'Profissional inválido ou inativo.');
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

$sala_atendimento = $profissional['sala_padrao'];

// 2. Validação RN01: Sábado e Domingo exigem reserva antecipada
$dtAgendamento = new DateTime($data_hora);
$hoje          = new DateTime('today');
$diaSemana     = (int) $dtAgendamento->format('w'); // 0 = Domingo, 6 = Sábado

if (($diaSemana === 0 || $diaSemana === 6) && $dtAgendamento->format('Y-m-d') === $hoje->format('Y-m-d')) {
    setFlash('danger', 'Regra do Estúdio (RN01): Atendimentos aos sábados e domingos exigem reserva antecipada.');
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

// 3. Validação RN02: Idade mínima por tipo de procedimento
$stmtCli = $pdo->prepare("SELECT data_nascimento FROM cliente WHERE id_cliente = :id LIMIT 1");
$stmtCli->execute([':id' => $id_cliente]);
$cliente = $stmtCli->fetch();

if ($cliente && !empty($cliente['data_nascimento'])) {
    $idade = (new DateTime($cliente['data_nascimento']))->diff($hoje)->y;
    $ehPiercing = stripos($profissional['especialidade'], 'Piercing') !== false;

    if ($idade < 13) {
        setFlash('danger', 'Regra do Estúdio (RN02): Idade mínima de 13 anos para atendimento.');
        header('Location: /studio_tatuagem/pages/agendamentos.php');
        exit;
    }

    if ($idade < 16 && !$ehPiercing) {
        setFlash('danger', 'Regra do Estúdio (RN02): Clientes entre 13 e 15 anos só podem agendar procedimentos de Body Piercing.');
        header('Location: /studio_tatuagem/pages/agendamentos.php');
        exit;
    }
}

// 4. Validação RF01: Impede conflito de horário (intervalo mínimo de 60 min para o mesmo profissional ou mesma sala)
$stmtConflito = $pdo->prepare("
    SELECT id_agendamento
    FROM agendamento
    WHERE status_agendamento = 'Agendado'
      AND (id_profissional = :prof OR sala_atendimento = :sala)
      AND ABS(TIMESTAMPDIFF(MINUTE, data_hora, :data_hora)) < 60
    LIMIT 1
");
$stmtConflito->execute([
    ':prof'      => $id_prof,
    ':sala'      => $sala_atendimento,
    ':data_hora' => $data_hora,
]);

if ($stmtConflito->fetch()) {
    setFlash('danger', "Horário indisponível: {$profissional['nome_profissional']} ou a {$sala_atendimento} já possui atendimento marcado próximo a esse horário.");
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

// 5. Regra RN04: 10% de desconto automático no Body Piercing se pago à vista (PIX, Dinheiro ou Cartão de Débito)
if (stripos($profissional['especialidade'], 'Piercing') !== false && $id_pagamento !== null) {
    $stmtPag = $pdo->prepare("SELECT forma_pagamento FROM pagamento WHERE id_pagamento = :id LIMIT 1");
    $stmtPag->execute([':id' => $id_pagamento]);
    $pag = $stmtPag->fetch();

    if ($pag && in_array($pag['forma_pagamento'], ['PIX', 'Dinheiro', 'Cartão de Débito'], true)) {
        $valor_sessao = round($valor_sessao * 0.90, 2);
    }
}

// 6. Grava o agendamento com a sala automática do profissional
$stmtInsert = $pdo->prepare("
    INSERT INTO agendamento (id_cliente, id_profissional, id_pagamento, data_hora, sala_atendimento, procedimento, valor_sessao, status_agendamento)
    VALUES (:id_cliente, :id_profissional, :id_pagamento, :data_hora, :sala_atendimento, :procedimento, :valor_sessao, 'Agendado')
");

$stmtInsert->execute([
    ':id_cliente'       => $id_cliente,
    ':id_profissional'  => $id_prof,
    ':id_pagamento'     => $id_pagamento,
    ':data_hora'        => $data_hora,
    ':sala_atendimento' => $sala_atendimento,
    ':procedimento'     => $procedimento,
    ':valor_sessao'     => $valor_sessao,
]);

setFlash('success', "Agendamento confirmado com {$profissional['nome_profissional']} na {$sala_atendimento}!");
header('Location: /studio_tatuagem/pages/agendamentos.php');
exit;