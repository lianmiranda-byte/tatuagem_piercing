<?php
require_once __DIR__ . '/config/conexao.php';

// Se já estiver logado, redireciona conforme o perfil (RF06)
if (isset($_SESSION['usuario_id'])) {
    if (($_SESSION['usuario_nivel'] ?? '') === 'Cliente') {
        header('Location: /studio_tatuagem/pages/agendamentos.php');
    } else {
        header('Location: /studio_tatuagem/index.php');
    }
    exit;
}

$abaAtiva = ($_GET['aba'] ?? 'login') === 'cadastro' ? 'cadastro' : 'login';
$erroLogin = '';

// Processamento do Login (Aba Entrar)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'login') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erroLogin = 'Preencha o e-mail e a senha.';
    } else {
        $stmt = $pdo->prepare("SELECT id_usuario, nome, email, senha, nivel, id_cliente FROM usuario WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        // Verifica hash seguro (RNF01) com fallback para senhas antigas de teste
        if ($usuario && (password_verify($senha, $usuario['senha']) || $senha === $usuario['senha'])) {
            session_regenerate_id(true);

            // Garante identificação do perfil Cliente mesmo se o ENUM não tiver sido alterado
            $nivel = !empty($usuario['nivel'])
                ? $usuario['nivel']
                : (!empty($usuario['id_cliente']) ? 'Cliente' : 'Admin');

            $_SESSION['id_usuario']    = $usuario['id_usuario'];
            $_SESSION['usuario_id']    = $usuario['id_usuario'];
            $_SESSION['usuario_nome']  = $usuario['nome'];
            $_SESSION['usuario_nivel'] = $nivel;
            $_SESSION['id_cliente']    = $usuario['id_cliente'] ?? null;

            if ($nivel === 'Cliente') {
                header('Location: /studio_tatuagem/pages/agendamentos.php');
            } else {
                header('Location: /studio_tatuagem/index.php');
            }
            exit;
        } else {
            $erroLogin = 'E-mail ou senha inválidos.';
        }
    }
}

$erroCadastro    = $_SESSION['erro_cadastro'] ?? '';
$sucessoCadastro = $_SESSION['sucesso_cadastro'] ?? '';
$old             = $_SESSION['form_cadastro'] ?? [];
unset($_SESSION['erro_cadastro'], $_SESSION['sucesso_cadastro'], $_SESSION['form_cadastro']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verso Sobre Pele — Acesso e Cadastro</title>
    <style>
        :root {
            --bg-dark: #120f16;
            --card-bg: #1c1722;
            --input-bg: #261f2e;
            --primary: #7c3aed;
            --primary-hover: #6d28d9;
            --accent: #9d174d;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --border: #352b40;
            --danger-bg: rgba(220, 38, 38, 0.15);
            --danger-border: #ef4444;
            --warn-bg: rgba(245, 158, 11, 0.15);
            --warn-border: #f59e0b;
            --success-bg: rgba(16, 185, 129, 0.15);
            --success-border: #10b981;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }

        body {
            background: radial-gradient(circle at top right, #2e1647, var(--bg-dark) 60%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .auth-container {
            width: 100%;
            max-width: 680px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.55);
            overflow: hidden;
        }

        .brand-header {
            padding: 28px 32px 20px;
            text-align: center;
            border-bottom: 1px solid var(--border);
            background: linear-gradient(180deg, rgba(124, 58, 237, 0.14), transparent);
        }

        .brand-header h1 { font-size: 1.65rem; letter-spacing: 0.5px; color: #fff; }
        .brand-header p { color: var(--text-muted); font-size: 0.9rem; margin-top: 4px; }

        .tabs { display: flex; background: #16121b; border-bottom: 1px solid var(--border); }

        .tab-btn {
            flex: 1;
            padding: 14px;
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 0.98rem;
            font-weight: 600;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.2s ease;
        }

        .tab-btn:hover { color: #fff; }
        .tab-btn.active { color: #fff; border-bottom-color: var(--primary); background: rgba(124, 58, 237, 0.08); }

        .tab-panel { display: none; padding: 28px 32px; }
        .tab-panel.active { display: block; }

        .section-title {
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #c4b5fd;
            margin: 18px 0 12px;
            padding-bottom: 6px;
            border-bottom: 1px solid var(--border);
        }

        .section-title:first-child { margin-top: 0; }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

        @media (max-width: 600px) {
            .grid-2 { grid-template-columns: 1fr; }
            .tab-panel { padding: 20px; }
        }

        .form-group { margin-bottom: 14px; }

        label { display: block; font-size: 0.86rem; color: #d1d5db; margin-bottom: 6px; font-weight: 500; }
        label .req { color: #f43f5e; }

        input, textarea, select {
            width: 100%;
            padding: 11px 13px;
            background: var(--input-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: #fff;
            font-size: 0.94rem;
            transition: border-color 0.2s;
        }

        input:focus, textarea:focus, select:focus { outline: none; border-color: var(--primary); }
        textarea { resize: vertical; min-height: 68px; }

        .alert { padding: 12px 14px; border-radius: 8px; font-size: 0.88rem; margin-bottom: 18px; line-height: 1.45; }
        .alert-danger { background: var(--danger-bg); border: 1px solid var(--danger-border); color: #fecaca; }
        .alert-warning { background: var(--warn-bg); border: 1px solid var(--warn-border); color: #fde68a; }
        .alert-success { background: var(--success-bg); border: 1px solid var(--success-border); color: #a7f3d0; }

        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 14px 0;
            font-size: 0.85rem;
            color: #d1d5db;
            line-height: 1.4;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-top: 2px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        .btn-submit {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border: none;
            border-radius: 8px;
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: opacity 0.2s, transform 0.1s;
        }

        .btn-submit:hover { opacity: 0.93; }
        .btn-submit:disabled { opacity: 0.45; cursor: not-allowed; }
        .hidden { display: none; }
    </style>
</head>
<body>

<div class="auth-container">
    <div class="brand-header">
        <h1>Verso Sobre Pele</h1>
        <p>Tatuagem • Body Piercing • Procedimentos Estéticos</p>
    </div>

    <div class="tabs" role="tablist">
        <button type="button" class="tab-btn <?= $abaAtiva === 'login' ? 'active' : '' ?>" onclick="trocarAba('login')">
            Entrar
        </button>
        <button type="button" class="tab-btn <?= $abaAtiva === 'cadastro' ? 'active' : '' ?>" onclick="trocarAba('cadastro')">
            Criar Conta (Cliente)
        </button>
    </div>

    <!-- ABA 1: LOGIN -->
    <div id="painel-login" class="tab-panel <?= $abaAtiva === 'login' ? 'active' : '' ?>">
        <?php if ($sucessoCadastro): ?>
            <div class="alert alert-success"><?= htmlspecialchars($sucessoCadastro) ?></div>
        <?php endif; ?>

        <?php if ($erroLogin): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erroLogin) ?></div>
        <?php endif; ?>

        <form method="POST" action="/studio_tatuagem/login.php?aba=login">
            <input type="hidden" name="acao" value="login">

            <div class="form-group">
                <label for="login_email">E-mail</label>
                <input type="email" id="login_email" name="email" placeholder="seuemail@exemplo.com" required>
            </div>

            <div class="form-group">
                <label for="login_senha">Senha</label>
                <input type="password" id="login_senha" name="senha" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-submit">Acessar Sistema</button>
        </form>
    </div>

    <!-- ABA 2: CADASTRO DE NOVO CLIENTE -->
    <div id="painel-cadastro" class="tab-panel <?= $abaAtiva === 'cadastro' ? 'active' : '' ?>">
        <?php if ($erroCadastro): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erroCadastro) ?></div>
        <?php endif; ?>

        <form method="POST" action="/studio_tatuagem/actions/cliente_registrar.php" id="formCadastroCliente">
            <div class="section-title">1. Dados Pessoais e Elegibilidade</div>

            <div class="form-group">
                <label for="nome_cliente">Nome Completo <span class="req">*</span></label>
                <input type="text" id="nome_cliente" name="nome_cliente" maxlength="100" required
                       value="<?= htmlspecialchars($old['nome_cliente'] ?? '') ?>"
                       placeholder="Ex: Mariana Costa">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="cpf_cliente">CPF <span class="req">*</span></label>
                    <input type="text" id="cpf_cliente" name="cpf_cliente" maxlength="14" required
                           value="<?= htmlspecialchars($old['cpf_cliente'] ?? '') ?>"
                           placeholder="000.000.000-00">
                </div>

                <div class="form-group">
                    <label for="data_nascimento">Data de Nascimento <span class="req">*</span></label>
                    <input type="date" id="data_nascimento" name="data_nascimento" required
                           max="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($old['data_nascimento'] ?? '') ?>">
                </div>
            </div>

            <div id="aviso-menor" class="alert alert-warning hidden"></div>
            <div id="bloqueio-menor" class="alert alert-danger hidden"></div>

            <div id="box-autorizacao-menor" class="checkbox-group hidden">
                <input type="checkbox" id="ciente_menor" name="ciente_menor" value="1">
                <label for="ciente_menor" style="margin:0; font-weight:400;">
                    <strong>Declaração de Responsabilidade (RN02):</strong> Estou ciente de que, por ser menor de 18 anos, o atendimento exige presença obrigatória dos pais ou responsável legal com documento oficial para verificação presencial no estúdio (mínimo 13 anos para piercing e 16 anos para tatuagem).
                </label>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="telefone_cliente">Telefone / WhatsApp <span class="req">*</span></label>
                    <input type="text" id="telefone_cliente" name="telefone_cliente" maxlength="20" required
                           value="<?= htmlspecialchars($old['telefone_cliente'] ?? '') ?>"
                           placeholder="(11) 98765-4321">
                </div>

                <div class="form-group">
                    <label for="contato_emergencia">Contato de Emergência / Responsável</label>
                    <input type="text" id="contato_emergencia" name="contato_emergencia" maxlength="20"
                           value="<?= htmlspecialchars($old['contato_emergencia'] ?? '') ?>"
                           placeholder="(11) 99999-0000">
                </div>
            </div>

            <div class="form-group">
                <label for="instagram_cliente">Instagram (Opcional)</label>
                <input type="text" id="instagram_cliente" name="instagram_cliente" maxlength="80"
                       value="<?= htmlspecialchars($old['instagram_cliente'] ?? '') ?>"
                       placeholder="@seuusuario">
            </div>

            <div class="section-title">2. Ficha de Saúde e Alergias (RF02)</div>

            <div class="form-group">
                <label for="alergias">Possui alguma alergia? <span class="req">*</span></label>
                <input type="text" id="alergias" name="alergias" maxlength="255" required
                       value="<?= htmlspecialchars($old['alergias'] ?? 'Nenhuma') ?>"
                       placeholder="Ex: Látex, Níquel, Iodo, Pigmento vermelho ou Nenhuma">
            </div>

            <div class="form-group">
                <label for="observacoes_medicas">Observações Médicas (Opcional)</label>
                <textarea id="observacoes_medicas" name="observacoes_medicas" maxlength="255"
                          placeholder="Ex: Pele sensível, propensão a queloide, pressão baixa..."><?= htmlspecialchars($old['observacoes_medicas'] ?? '') ?></textarea>
            </div>

            <div class="section-title">3. Dados de Acesso (RF06 / RNF01)</div>

            <div class="form-group">
                <label for="email_cliente">E-mail de Acesso <span class="req">*</span></label>
                <input type="email" id="email_cliente" name="email_cliente" maxlength="150" required
                       value="<?= htmlspecialchars($old['email_cliente'] ?? '') ?>"
                       placeholder="seuemail@exemplo.com">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="senha">Senha (mín. 6 caracteres) <span class="req">*</span></label>
                    <input type="password" id="senha" name="senha" minlength="6" required placeholder="••••••••">
                </div>

                <div class="form-group">
                    <label for="confirmar_senha">Confirmar Senha <span class="req">*</span></label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" minlength="6" required placeholder="••••••••">
                </div>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="aceite_lgpd" name="aceite_lgpd" value="1" required>
                <label for="aceite_lgpd" style="margin:0; font-weight:400;">
                    Concordo com o armazenamento seguro e sigiloso dos meus dados pessoais e de saúde (CPF e alergias) exclusivamente para fins de atendimento e segurança nos procedimentos, conforme a LGPD (RNF05). <span class="req">*</span>
                </label>
            </div>

            <button type="submit" id="btnCadastrar" class="btn-submit">Criar Minha Conta</button>
        </form>
    </div>
</div>

<script>
function trocarAba(aba) {
    document.querySelectorAll('.tab-btn').forEach((btn, idx) => {
        btn.classList.toggle('active', (aba === 'login' && idx === 0) || (aba === 'cadastro' && idx === 1));
    });
    document.getElementById('painel-login').classList.toggle('active', aba === 'login');
    document.getElementById('painel-cadastro').classList.toggle('active', aba === 'cadastro');
}

document.getElementById('cpf_cliente').addEventListener('input', function (e) {
    let v = e.target.value.replace(/\D/g, '').slice(0, 11);
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    e.target.value = v;
});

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

document.getElementById('data_nascimento').addEventListener('change', function () {
    const nasc = new Date(this.value + 'T00:00:00');
    const avisoMenor = document.getElementById('aviso-menor');
    const bloqueioMenor = document.getElementById('bloqueio-menor');
    const boxAutorizacao = document.getElementById('box-autorizacao-menor');
    const checkMenor = document.getElementById('ciente_menor');
    const btnCadastrar = document.getElementById('btnCadastrar');

    avisoMenor.classList.add('hidden');
    bloqueioMenor.classList.add('hidden');
    boxAutorizacao.classList.add('hidden');
    checkMenor.required = false;
    btnCadastrar.disabled = false;

    if (isNaN(nasc.getTime())) return;

    const hoje = new Date();
    let idade = hoje.getFullYear() - nasc.getFullYear();
    const m = hoje.getMonth() - nasc.getMonth();
    if (m < 0 || (m === 0 && hoje.getDate() < nasc.getDate())) {
        idade--;
    }

    if (idade < 13) {
        bloqueioMenor.textContent = 'Regra do Estúdio (RN02): Não realizamos procedimentos em menores de 13 anos. O cadastro não pode ser concluído.';
        bloqueioMenor.classList.remove('hidden');
        btnCadastrar.disabled = true;
    } else if (idade >= 13 && idade < 16) {
        avisoMenor.textContent = 'Atenção (RN02): Com ' + idade + ' anos, você está elegível apenas para Body Piercing. É obrigatório comparecer acompanhado(a) pelos pais/responsável com documento.';
        avisoMenor.classList.remove('hidden');
        boxAutorizacao.classList.remove('hidden');
        checkMenor.required = true;
    } else if (idade >= 16 && idade < 18) {
        avisoMenor.textContent = 'Atenção (RN02): Com ' + idade + ' anos, você está elegível para Tatuagem e Body Piercing, desde que compareça acompanhado(a) pelos pais/responsável com documento.';
        avisoMenor.classList.remove('hidden');
        boxAutorizacao.classList.remove('hidden');
        checkMenor.required = true;
    }
});
</script>

</body>
</html>