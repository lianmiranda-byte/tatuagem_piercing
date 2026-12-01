<?php
require_once '../config/conexao.php';

$isCliente = (($_SESSION['usuario_nivel'] ?? '') === 'Cliente');
$idCliente = (int) ($_SESSION['id_cliente'] ?? 0);

// Processa cancelamento pelo próprio cliente com justificativa (RF04 / RN05)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cancelar_cliente' && $isCliente) {
    $idAgendamento = (int) ($_POST['id_agendamento'] ?? 0);
    $motivo        = trim($_POST['motivo_cancelamento'] ?? '');

    if ($idAgendamento <= 0 || $motivo === '') {
        setFlash('danger', 'Informe o motivo do cancelamento (RF04).');
    } else {
        $stmtCheck = $pdo->prepare("SELECT id_agendamento, data_hora, status_agendamento FROM agendamento WHERE id_agendamento = :id AND id_cliente = :cli LIMIT 1");
        $stmtCheck->execute([':id' => $idAgendamento, ':cli' => $idCliente]);
        $agAtual = $stmtCheck->fetch();

        if ($agAtual && $agAtual['status_agendamento'] === 'Agendado') {
            $horasRestantes = (strtotime($agAtual['data_hora']) - time()) / 3600;
            $stmtUpd = $pdo->prepare("UPDATE agendamento SET status_agendamento = 'Cancelado' WHERE id_agendamento = :id AND id_cliente = :cli");
            $stmtUpd->execute([':id' => $idAgendamento, ':cli' => $idCliente]);

            if ($horasRestantes < 24) {
                setFlash('warning', 'Agendamento cancelado com menos de 24h de antecedência. Sujeito à taxa de 10% (RN05). Motivo: ' . $motivo);
            } else {
                setFlash('success', 'Agendamento cancelado com sucesso! Motivo registrado: ' . $motivo);
            }
        }
    }
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

require_once '../includes/header.php';

// Busca profissionais ativos já trazendo a sala_padrao de cada um
$profissionais = $pdo->query("
    SELECT id_profissional, nome_profissional, especialidade, sala_padrao
    FROM profissional
    WHERE ativo = 1
    ORDER BY nome_profissional
")->fetchAll();

$pagamentos = $pdo->query("SELECT * FROM pagamento ORDER BY forma_pagamento")->fetchAll();

if ($isCliente) {
    $stmtCli = $pdo->prepare("SELECT * FROM cliente WHERE id_cliente = :id LIMIT 1");
    $stmtCli->execute([':id' => $idCliente]);
    $dadosCliente = $stmtCli->fetch();

    $idadeCliente = 18;
    if (!empty($dadosCliente['data_nascimento'])) {
        $dtNasc = new DateTime($dadosCliente['data_nascimento']);
        $idadeCliente = $dtNasc->diff(new DateTime('today'))->y;
    }

    $stmtAg = $pdo->prepare("
        SELECT a.*, c.nome_cliente, c.alergias, p.nome_profissional, pg.forma_pagamento
        FROM agendamento a
        JOIN cliente c ON a.id_cliente = c.id_cliente
        JOIN profissional p ON a.id_profissional = p.id_profissional
        LEFT JOIN pagamento pg ON a.id_pagamento = pg.id_pagamento
        WHERE a.id_cliente = :id_cliente
        ORDER BY a.data_hora DESC
    ");
    $stmtAg->execute([':id_cliente' => $idCliente]);
    $agendamentos = $stmtAg->fetchAll();
} else {
    $clientes = $pdo->query("SELECT id_cliente, nome_cliente FROM cliente ORDER BY nome_cliente")->fetchAll();
    $agendamentos = $pdo->query("
        SELECT a.*, c.nome_cliente, c.alergias, p.nome_profissional, pg.forma_pagamento
        FROM agendamento a
        JOIN cliente c ON a.id_cliente = c.id_cliente
        JOIN profissional p ON a.id_profissional = p.id_profissional
        LEFT JOIN pagamento pg ON a.id_pagamento = pg.id_pagamento
        ORDER BY a.data_hora DESC
    ")->fetchAll();
}
?>

<?php if ($isCliente && !empty($dadosCliente)): ?>
    <div class="card bg-dark border-secondary mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="mb-1">Olá, <?= htmlspecialchars($dadosCliente['nome_cliente']) ?>!</h5>
                <small class="text-secondary">
                    Alergias registradas: <strong class="text-warning"><?= htmlspecialchars($dadosCliente['alergias']) ?></strong>
                    <?php if ($idadeCliente < 18): ?>
                        • <span class="text-info">Menor de idade (<?= $idadeCliente ?> anos — comparecer com responsável legal, RN02)</span>
                    <?php endif; ?>
                </small>
            </div>
            <div class="text-md-end">
                <small class="text-secondary d-block mb-1">Benefícios ativos do estúdio:</small>
                <span class="badge badge-sala me-1">Retoque grátis em tattoo (até 3 meses)</span>
                <span class="badge badge-sala">10% OFF no Piercing à vista</span>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">
        <i class="bi bi-calendar3 text-danger me-2"></i>
        <?= $isCliente ? 'Meus Agendamentos' : 'Agenda de Sessões' ?>
    </h3>
    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalAgendamento">
        <i class="bi bi-plus-lg me-1"></i> <?= $isCliente ? 'Solicitar Agendamento' : 'Novo Agendamento' ?>
    </button>
</div>

<div class="card bg-dark border-secondary">
    <div class="table-responsive">
        <table class="table table-dark table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Data / Hora</th>
                    <?php if (!$isCliente): ?>
                        <th>Cliente</th>
                    <?php endif; ?>
                    <th>Profissional</th>
                    <th>Procedimento / Sala</th>
                    <th>Valor</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($agendamentos)): ?>
                    <tr>
                        <td colspan="<?= $isCliente ? 6 : 7 ?>" class="text-center text-secondary py-5">
                            <i class="bi bi-calendar-x fs-3 d-block mb-2"></i>
                            Nenhum agendamento encontrado.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($agendamentos as $ag): ?>
                    <?php
                        $corStatus = match($ag['status_agendamento']) {
                            'Concluído'      => 'bg-success',
                            'Agendado'       => 'bg-primary',
                            'Cancelado'      => 'bg-danger',
                            'Não Compareceu' => 'bg-warning text-dark',
                        };
                    ?>
                    <tr>
                        <td class="fw-semibold"><?= date('d/m/Y H:i', strtotime($ag['data_hora'])) ?></td>
                        <?php if (!$isCliente): ?>
                            <td>
                                <?= htmlspecialchars($ag['nome_cliente']) ?>
                                <?php if ($ag['alergias'] !== 'Nenhuma'): ?>
                                    <br><small class="text-danger fw-bold">⚠️ <?= htmlspecialchars($ag['alergias']) ?></small>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars($ag['nome_profissional']) ?></td>
                        <td>
                            <div class="fw-medium"><?= htmlspecialchars($ag['procedimento']) ?></div>
                            <div class="mt-1">
                                <span class="badge badge-sala me-1">
                                    <i class="bi bi-door-open"></i> <?= htmlspecialchars($ag['sala_atendimento']) ?>
                                </span>
                                <small class="text-secondary"><?= htmlspecialchars($ag['forma_pagamento'] ?? 'A definir') ?></small>
                            </div>
                        </td>
                        <td>R$ <?= number_format($ag['valor_sessao'], 2, ',', '.') ?></td>
                        <td><span class="badge <?= $corStatus ?>"><?= $ag['status_agendamento'] ?></span></td>
                        <td>
                            <?php if ($isCliente): ?>
                                <?php if ($ag['status_agendamento'] === 'Agendado'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            onclick="abrirModalCancelar(<?= $ag['id_agendamento'] ?>, '<?= htmlspecialchars(addslashes($ag['procedimento'])) ?>')">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </button>
                                <?php else: ?>
                                    <small class="text-secondary">—</small>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="sessao_detalhes.php?id=<?= $ag['id_agendamento'] ?>" class="btn btn-sm btn-outline-light">
                                    <i class="bi bi-box-seam"></i> Sessão / Insumos
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Novo Agendamento -->
<div class="modal fade" id="modalAgendamento" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="../actions/agendamento_salvar.php" method="POST" id="formAgendamento" class="modal-content bg-dark border-secondary">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-calendar-plus text-danger me-2"></i>
                    <?= $isCliente ? 'Solicitar Agendamento' : 'Agendar Sessão' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <?php if ($isCliente): ?>
                    <input type="hidden" name="id_cliente" value="<?= $idCliente ?>">
                    <div class="col-md-6">
                        <label class="form-label">Cliente</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($dadosCliente['nome_cliente'] ?? $_SESSION['usuario_nome']) ?>" readonly>
                    </div>
                <?php else: ?>
                    <div class="col-md-6">
                        <label class="form-label">Cliente *</label>
                        <select name="id_cliente" class="form-select" required>
                            <option value="">Selecione o cliente...</option>
                            <?php foreach ($clientes as $c): ?>
                                <option value="<?= $c['id_cliente'] ?>"><?= htmlspecialchars($c['nome_cliente']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-md-6">
                    <label class="form-label">Profissional *</label>
                    <select name="id_profissional" id="select_profissional" class="form-select" required>
                        <option value="" data-sala="">Selecione o profissional...</option>
                        <?php foreach ($profissionais as $p): ?>
                            <?php
                                // RN02: Clientes de 13 a 15 anos só podem agendar Body Piercing
                                $ehPiercing = stripos($p['especialidade'], 'Piercing') !== false;
                                if ($isCliente && $idadeCliente < 16 && !$ehPiercing) {
                                    continue;
                                }
                            ?>
                            <option value="<?= $p['id_profissional'] ?>"
                                    data-sala="<?= htmlspecialchars($p['sala_padrao']) ?>"
                                    data-especialidade="<?= htmlspecialchars($p['especialidade']) ?>">
                                <?= htmlspecialchars($p['nome_profissional']) ?> — <?= htmlspecialchars($p['especialidade']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sala definida automaticamente pelo profissional (não editável pelo cliente) -->
                <div class="col-md-4">
                    <label class="form-label">Sala do Profissional</label>
                    <div id="display_sala_profissional" class="sala-auto-box vazio">
                        <span id="texto_sala_profissional">Escolha um profissional</span>
                        <i class="bi bi-lock-fill text-secondary" title="Sala vinculada automaticamente ao profissional"></i>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Data e Hora *</label>
                    <input type="datetime-local" id="ag_data_hora" name="data_hora" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label"><?= $isCliente ? 'Valor Estimado (R$) *' : 'Valor da Sessão (R$) *' ?></label>
                    <input type="number" step="0.01" name="valor_sessao" class="form-control" value="<?= $isCliente ? '150.00' : '' ?>" required>
                </div>

                <div class="col-md-8">
                    <label class="form-label">Procedimento / Descrição *</label>
                    <input type="text" name="procedimento" class="form-control"
                           placeholder="<?= ($isCliente && $idadeCliente < 16) ? 'Ex: Perfuração Septo ou Hélix (RN02)' : 'Ex: Tatuagem Antebraço 12cm ou Perfuração Septo' ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Forma de Pagamento</label>
                    <select name="id_pagamento" class="form-select">
                        <option value="">Definir depois</option>
                        <?php foreach ($pagamentos as $pg): ?>
                            <option value="<?= $pg['id_pagamento'] ?>"><?= htmlspecialchars($pg['forma_pagamento']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <div id="alerta-rn01" class="alert alert-danger d-none mb-0">
                        <strong>Regra do Estúdio (RN01):</strong> Atendimentos aos sábados e domingos exigem reserva antecipada (não é possível agendar para o mesmo dia no fim de semana).
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" id="btnSalvarAg" class="btn btn-danger">
                    <i class="bi bi-check2-circle me-1"></i> Confirmar Agendamento
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($isCliente): ?>
<!-- Modal Cancelar Agendamento com Justificativa (RF04 / RN05) -->
<div class="modal fade" id="modalCancelar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="/studio_tatuagem/pages/agendamentos.php" class="modal-content bg-dark border-secondary">
            <div class="modal-header">
                <h5 class="modal-title">Cancelar Agendamento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="acao" value="cancelar_cliente">
                <input type="hidden" name="id_agendamento" id="cancel_id_agendamento">
                <p class="mb-2">Procedimento: <strong id="cancel_nome_proc"></strong></p>
                <div class="alert alert-warning small">
                    <strong>Atenção (RN05):</strong> Cancelamentos com menos de 24 horas de antecedência ou sem justificativa estão sujeitos à taxa de 10% do valor do serviço.
                </div>
                <label class="form-label">Motivo do cancelamento *</label>
                <textarea name="motivo_cancelamento" class="form-control" rows="3" required placeholder="Informe o motivo do cancelamento ou solicitação de reagendamento..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Voltar</button>
                <button type="submit" class="btn btn-danger">Confirmar Cancelamento</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
// Atualiza automaticamente a sala vinculada ao profissional selecionado
document.getElementById('select_profissional')?.addEventListener('change', function () {
    const opcao = this.options[this.selectedIndex];
    const sala = opcao.getAttribute('data-sala') || '';
    const box = document.getElementById('display_sala_profissional');
    const texto = document.getElementById('texto_sala_profissional');

    if (sala) {
        box.classList.remove('vazio');
        texto.innerHTML = '<i class="bi bi-door-open me-1"></i> ' + sala;
    } else {
        box.classList.add('vazio');
        texto.textContent = 'Escolha um profissional';
    }
});

// Validação RN01: Sábado (6) e Domingo (0) exigem reserva antecipada
document.getElementById('ag_data_hora')?.addEventListener('change', function () {
    const dt = new Date(this.value);
    const alerta = document.getElementById('alerta-rn01');
    const btn = document.getElementById('btnSalvarAg');
    alerta.classList.add('d-none');
    btn.disabled = false;

    if (isNaN(dt.getTime())) return;

    const hoje = new Date();
    const mesmoDia = dt.toDateString() === hoje.toDateString();
    const diaSemana = dt.getDay();

    if ((diaSemana === 0 || diaSemana === 6) && mesmoDia) {
        alerta.classList.remove('d-none');
        btn.disabled = true;
    }
});

function abrirModalCancelar(id, procedimento) {
    document.getElementById('cancel_id_agendamento').value = id;
    document.getElementById('cancel_nome_proc').textContent = procedimento;
    new bootstrap.Modal(document.getElementById('modalCancelar')).show();
}
</script>

<?php require_once '../includes/footer.php'; ?>