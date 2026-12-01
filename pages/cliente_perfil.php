<?php
require_once '../config/conexao.php';

if (($_SESSION['usuario_nivel'] ?? '') !== 'Cliente' || empty($_SESSION['id_cliente'])) {
    header('Location: /studio_tatuagem/index.php');
    exit;
}

$idCliente = (int) $_SESSION['id_cliente'];

$stmt = $pdo->prepare("SELECT * FROM cliente WHERE id_cliente = :id LIMIT 1");
$stmt->execute([':id' => $idCliente]);
$cliente = $stmt->fetch();

if (!$cliente) {
    setFlash('danger', 'Cadastro de cliente não encontrado.');
    header('Location: /studio_tatuagem/pages/agendamentos.php');
    exit;
}

// Formata CPF para exibição segura
$cpfLimpo     = preg_replace('/\D/', '', $cliente['cpf_cliente']);
$cpfFormatado = preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpfLimpo);

// Verifica status atual de alergia
$alergiaAtual  = trim($cliente['alergias'] ?? 'Nenhuma');
$possuiAlergia = ($alergiaAtual !== '' && strcasecmp($alergiaAtual, 'Nenhuma') !== 0);

// Limpa prefixo automático de menor de idade para exibição amigável no campo de texto
$obsLimpa = preg_replace('/^\[MENOR DE IDADE[^\]]*\]\s*/', '', $cliente['observacoes_medicas'] ?? '');
if ($obsLimpa === 'Sem observações') {
    $obsLimpa = '';
}

$instaLimpo = ($cliente['instagram_cliente'] ?? '') === 'Não informado' ? '' : ($cliente['instagram_cliente'] ?? '');

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1"><i class="bi bi-person-gear text-danger me-2"></i> Atualizar Informações</h3>
        <small class="text-secondary">Mantenha sua ficha de saúde, alergias e contatos sempre atualizados antes das sessões.</small>
    </div>
    <a href="/studio_tatuagem/pages/agendamentos.php" class="btn btn-outline-light btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Voltar para Agenda
    </a>
</div>

<form action="/studio_tatuagem/actions/cliente_perfil_salvar.php" method="POST" class="row g-4 mb-5">
    <!-- COLUNA ESQUERDA: FICHA DE SAÚDE E ALERGIAS (DESTAQUE) -->
    <div class="col-lg-7">
        <div class="card bg-dark border-secondary h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-heart-pulse text-danger me-2"></i> Ficha de Saúde e Alergias</span>
                <?php if ($possuiAlergia): ?>
                    <span class="badge bg-danger"><i class="bi bi-exclamation-triangle me-1"></i> Alerta de Alergia Ativo</span>
                <?php else: ?>
                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Sem Alergias</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <label class="form-label d-block mb-2">Você possui alguma alergia a materiais, tintas ou medicamentos? *</label>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <input type="radio" class="btn-check" name="possui_alergia" id="alergia_nao" value="nao" <?= !$possuiAlergia ? 'checked' : '' ?>>
                        <label class="btn btn-outline-success w-100 text-start py-2 px-3" for="alergia_nao">
                            <i class="bi bi-shield-check me-2"></i> <strong>Não possuo alergias</strong>
                            <small class="d-block opacity-75">Nenhuma restrição conhecida</small>
                        </label>
                    </div>
                    <div class="col-sm-6">
                        <input type="radio" class="btn-check" name="possui_alergia" id="alergia_sim" value="sim" <?= $possuiAlergia ? 'checked' : '' ?>>
                        <label class="btn btn-outline-danger w-100 text-start py-2 px-3" for="alergia_sim">
                            <i class="bi bi-exclamation-octagon me-2"></i> <strong>Sim, possuo alergia</strong>
                            <small class="d-block opacity-75">Informar substâncias abaixo</small>
                        </label>
                    </div>
                </div>

                <!-- Campo expandido quando "Sim" está marcado -->
                <div id="box_detalhes_alergia" class="<?= $possuiAlergia ? '' : 'd-none' ?> p-3 rounded mb-3" style="background: rgba(225, 29, 72, 0.08); border: 1px solid rgba(225, 29, 72, 0.35);">
                    <label for="input_alergias" class="form-label text-warning">Quais alergias você possui? *</label>
                    <input type="text" id="input_alergias" name="alergias" class="form-control mb-2"
                           maxlength="255"
                           value="<?= $possuiAlergia ? htmlspecialchars($alergiaAtual) : '' ?>"
                           placeholder="Ex: Látex, Níquel, Iodo, Pigmento vermelho...">

                    <small class="text-secondary d-block mb-2">Clique para adicionar rapidamente:</small>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (['Látex', 'Níquel', 'Iodo', 'Pigmento vermelho', 'Lidocaína / Anestésico', 'Esparadrapo'] as $item): ?>
                            <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" onclick="adicionarAlergia('<?= $item ?>')">
                                + <?= $item ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-0">
                    <label for="observacoes_medicas" class="form-label">Observações Médicas (Opcional)</label>
                    <textarea id="observacoes_medicas" name="observacoes_medicas" class="form-control" rows="3" maxlength="255"
                              placeholder="Ex: Pele sensível, propensão a queloide, pressão baixa, uso de anticoagulantes..."><?= htmlspecialchars($obsLimpa) ?></textarea>
                    <small class="text-secondary">Essas informações são sigilosas e visíveis apenas para o profissional que irá atendê-lo.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- COLUNA DIREITA: CONTATO E SEGURANÇA -->
    <div class="col-lg-5">
        <div class="card bg-dark border-secondary mb-4">
            <div class="card-header">
                <i class="bi bi-person-vcard text-danger me-2"></i> Dados Pessoais e Contato
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Nome Completo</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($cliente['nome_cliente']) ?>" readonly>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">CPF</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($cpfFormatado) ?>" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Nascimento</label>
                        <input type="text" class="form-control" value="<?= date('d/m/Y', strtotime($cliente['data_nascimento'])) ?>" readonly>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email_cliente" class="form-label">E-mail de Acesso *</label>
                    <input type="email" id="email_cliente" name="email_cliente" class="form-control" required
                           value="<?= htmlspecialchars($cliente['email_cliente'] ?? '') ?>">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label for="telefone_cliente" class="form-label">Telefone / WhatsApp *</label>
                        <input type="text" id="telefone_cliente" name="telefone_cliente" class="form-control" maxlength="20" required
                               value="<?= htmlspecialchars($cliente['telefone_cliente']) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label for="contato_emergencia" class="form-label">Contato de Emergência</label>
                        <input type="text" id="contato_emergencia" name="contato_emergencia" class="form-control" maxlength="20"
                               value="<?= htmlspecialchars($cliente['contato_emergencia'] ?? '') ?>"
                               placeholder="(11) 99999-0000">
                    </div>
                </div>

                <div class="mb-0">
                    <label for="instagram_cliente" class="form-label">Instagram</label>
                    <input type="text" id="instagram_cliente" name="instagram_cliente" class="form-control" maxlength="80"
                           value="<?= htmlspecialchars($instaLimpo) ?>" placeholder="@seuusuario">
                </div>
            </div>
        </div>

        <div class="card bg-dark border-secondary">
            <div class="card-header">
                <i class="bi bi-shield-lock text-danger me-2"></i> Alterar Senha (Opcional)
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label for="nova_senha" class="form-label">Nova Senha</label>
                        <input type="password" id="nova_senha" name="nova_senha" class="form-control" minlength="6" placeholder="Mín. 6 caracteres">
                    </div>
                    <div class="col-sm-6">
                        <label for="confirmar_senha" class="form-label">Confirmar Senha</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" class="form-control" minlength="6" placeholder="Repita a senha">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 d-flex justify-content-end gap-2">
        <a href="/studio_tatuagem/pages/agendamentos.php" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-danger px-4">
            <i class="bi bi-check2-circle me-1"></i> Salvar Alterações
        </button>
    </div>
</form>

<script>
const radioNao = document.getElementById('alergia_nao');
const radioSim = document.getElementById('alergia_sim');
const boxDetalhes = document.getElementById('box_detalhes_alergia');
const inputAlergias = document.getElementById('input_alergias');

function atualizarEstadoAlergia() {
    if (radioSim.checked) {
        boxDetalhes.classList.remove('d-none');
        inputAlergias.required = true;
        inputAlergias.focus();
    } else {
        boxDetalhes.classList.add('d-none');
        inputAlergias.required = false;
    }
}

radioNao.addEventListener('change', atualizarEstadoAlergia);
radioSim.addEventListener('change', atualizarEstadoAlergia);

function adicionarAlergia(termo) {
    const atual = inputAlergias.value.trim();
    if (!atual) {
        inputAlergias.value = termo;
        return;
    }
    const lista = atual.split(',').map(item => item.trim());
    if (!lista.some(item => item.toLowerCase() === termo.toLowerCase())) {
        lista.push(termo);
        inputAlergias.value = lista.join(', ');
    }
}

// Máscara de telefone
function aplicarMascaraTelefone(input) {
    input.addEventListener('input', function (e) {
        let v = e.target.value.replace(/\D/g, '').slice(0, 11);
        if (v.length > 10) {
            v = v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
        } else if (v.length > 5) {
            v = v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
        } else if (v.length > 2) {
            v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
        }
        e.target.value = v;
    });
}
aplicarMascaraTelefone(document.getElementById('telefone_cliente'));
aplicarMascaraTelefone(document.getElementById('contato_emergencia'));
</script>

<?php require_once '../includes/footer.php'; ?>