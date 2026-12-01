<?php
require_once 'config/conexao.php';
require_once 'includes/header.php';

// KPIs
$faturamento = $pdo->query("SELECT COALESCE(SUM(valor_sessao), 0) FROM agendamento WHERE status_agendamento = 'Concluído'")->fetchColumn();
$agendados   = $pdo->query("SELECT COUNT(*) FROM agendamento WHERE status_agendamento = 'Agendado'")->fetchColumn();
$clientes    = $pdo->query("SELECT COUNT(*) FROM cliente")->fetchColumn();
$alertasEst  = $pdo->query("SELECT COUNT(*) FROM produto WHERE quantidade_estoque <= estoque_minimo")->fetchColumn();

// Próximos agendamentos
$proximos = $pdo->query("
    SELECT a.*, c.nome_cliente, c.alergias, p.nome_profissional 
    FROM agendamento a
    JOIN cliente c ON a.id_cliente = c.id_cliente
    JOIN profissional p ON a.id_profissional = p.id_profissional
    WHERE a.status_agendamento = 'Agendado'
    ORDER BY a.data_hora ASC LIMIT 5
")->fetchAll();

// Produtos críticos
$criticos = $pdo->query("SELECT * FROM produto WHERE quantidade_estoque <= estoque_minimo ORDER BY quantidade_estoque ASC")->fetchAll();
?>

<h3 class="mb-4"><i class="bi bi-speedometer2 text-danger"></i> Painel Geral</h3>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-success bg-dark">
            <div class="card-body">
                <h6 class="text-secondary">Faturamento (Concluídos)</h6>
                <h3 class="text-success">R$ <?= number_format($faturamento, 2, ',', '.') ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-primary bg-dark">
            <div class="card-body">
                <h6 class="text-secondary">Sessões Agendadas</h6>
                <h3 class="text-primary"><?= $agendados ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-info bg-dark">
            <div class="card-body">
                <h6 class="text-secondary">Clientes Cadastrados</h6>
                <h3 class="text-info"><?= $clientes ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-warning bg-dark">
            <div class="card-body">
                <h6 class="text-secondary">Estoque Baixo / Mínimo</h6>
                <h3 class="text-warning"><?= $alertasEst ?> itens</h3>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card bg-dark border-secondary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-event"></i> Próximos Agendamentos</span>
                <a href="pages/agendamentos.php" class="btn btn-sm btn-outline-light">Ver todos</a>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Cliente</th>
                            <th>Profissional</th>
                            <th>Procedimento</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proximos as $ag): ?>
                            <tr>
                                <td><?= date('d/m H:i', strtotime($ag['data_hora'])) ?></td>
                                <td>
                                    <?= htmlspecialchars($ag['nome_cliente']) ?>
                                    <?php if ($ag['alergias'] !== 'Nenhuma'): ?>
                                        <span class="badge bg-danger" title="Alergia: <?= htmlspecialchars($ag['alergias']) ?>">!</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($ag['nome_profissional']) ?></td>
                                <td><?= htmlspecialchars($ag['procedimento']) ?></td>
                                <td>
                                    <a href="pages/sessao_detalhes.php?id=<?= $ag['id_agendamento'] ?>" class="btn btn-sm btn-danger">Abrir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card bg-dark border-warning">
            <div class="card-header text-warning">
                <i class="bi bi-exclamation-triangle"></i> Reposição Urgente
            </div>
            <ul class="list-group list-group-flush">
                <?php if (empty($criticos)): ?>
                    <li class="list-group-item bg-dark text-secondary">Estoque em dia!</li>
                <?php endif; ?>
                <?php foreach ($criticos as $c): ?>
                    <li class="list-group-item bg-dark d-flex justify-content-between align-items-center">
                        <span><?= htmlspecialchars($c['nome_produto']) ?></span>
                        <span class="badge bg-warning text-dark"><?= $c['quantidade_estoque'] ?> / min <?= $c['estoque_minimo'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>