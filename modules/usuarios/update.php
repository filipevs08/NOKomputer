<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db     = getDB();
$id     = (int)get('id');
$errors = [];

if (!$id) { redirect(APP_URL . '/modules/usuarios/index.php'); }

$usuario = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$usuario->execute([$id]);
$usuario = $usuario->fetch();

if (!$usuario) {
    setFlash('Usuário não encontrado.', 'danger');
    redirect(APP_URL . '/modules/usuarios/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim(post('nome'));
    $email    = strtolower(trim(post('email')));
    $senha    = post('senha');
    $senha2   = post('senha2');
    $tipo     = post('tipo') ?: 'usuario';
    $setor_id = (int)post('setor_id') ?: null;
    $ativo    = post('ativo') === '1' ? 1 : 0;

    if (!$nome) $errors[] = 'Nome é obrigatório.';
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL))
                 $errors[] = 'E-mail inválido.';

    // E-mail único (exceto o próprio)
    if ($email) {
        $dup = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $dup->execute([$email, $id]);
        if ($dup->fetch()) $errors[] = 'E-mail já utilizado por outro usuário.';
    }

    // Não desativar/mudar perfil do próprio admin logado
    if ($id === currentUser()['id']) {
        if ($tipo !== 'admin') $errors[] = 'Você não pode alterar seu próprio perfil.';
        if (!$ativo)           $errors[] = 'Você não pode desativar sua própria conta.';
    }

    // Senha: só valida se preenchida
    if ($senha) {
        if (strlen($senha) < 6) $errors[] = 'Senha deve ter no mínimo 6 caracteres.';
        if ($senha !== $senha2) $errors[] = 'Senhas não conferem.';
    }

    if (empty($errors)) {
        if ($senha) {
            $hash = password_hash($senha, PASSWORD_BCRYPT);
            $db->prepare("
                UPDATE usuarios SET nome=?, email=?, senha_hash=?, tipo=?, setor_id=?, ativo=?
                WHERE id=?
            ")->execute([$nome, $email, $hash, $tipo, $setor_id, $ativo, $id]);
        } else {
            $db->prepare("
                UPDATE usuarios SET nome=?, email=?, tipo=?, setor_id=?, ativo=?
                WHERE id=?
            ")->execute([$nome, $email, $tipo, $setor_id, $ativo, $id]);
        }

        // Atualiza dados na sessão se for o próprio usuário logado
        if ($id === currentUser()['id']) {
            $_SESSION['usuario']['nome']  = $nome;
            $_SESSION['usuario']['email'] = $email;
        }

        setFlash('Usuário atualizado com sucesso!', 'success');
        redirect(APP_URL . '/modules/usuarios/index.php');
    }
    $usuario = array_merge($usuario, compact('nome','email','tipo','setor_id','ativo'));
}

$setores = $db->query("SELECT id, nome FROM setores ORDER BY nome")->fetchAll();

$pageTitle  = 'Editar Usuário';
$activePage = 'usuarios';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <h2 class="page-subtitle">Editar: <?= h($usuario['nome']) ?></h2>
    <a href="<?= APP_URL ?>/modules/usuarios/index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Voltar
    </a>
</div>

<?= renderFlash() ?>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul style="margin:0;padding-left:1.2rem;">
        <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="fas fa-edit"></i> Dados do Usuário</div>
    <div class="card-body">
        <form method="POST">
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label required">Nome Completo</label>
                    <input type="text" name="nome" class="form-control"
                           value="<?= h($usuario['nome']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label required">E-mail</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= h($usuario['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nova Senha <small>(deixe em branco para manter)</small></label>
                    <div style="position:relative;">
                        <input type="password" name="senha" id="senha" class="form-control"
                               placeholder="Nova senha (mín. 6 chars)">
                        <button type="button" onclick="togglePwd('senha','eyeSenha')"
                                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#6c757d;">
                            <i class="fas fa-eye" id="eyeSenha"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmar Nova Senha</label>
                    <div style="position:relative;">
                        <input type="password" name="senha2" id="senha2" class="form-control"
                               placeholder="Repita a nova senha">
                        <button type="button" onclick="togglePwd('senha2','eyeSenha2')"
                                style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#6c757d;">
                            <i class="fas fa-eye" id="eyeSenha2"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label required">Perfil</label>
                    <select name="tipo" class="form-control" <?= $id === currentUser()['id'] ? 'disabled' : '' ?>>
                        <?php foreach (['usuario'=>'Usuário (básico)','tecnico'=>'Técnico','admin'=>'Administrador'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $usuario['tipo'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($id === currentUser()['id']): ?>
                    <input type="hidden" name="tipo" value="<?= h($usuario['tipo']) ?>">
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label">Setor</label>
                    <select name="setor_id" class="form-control">
                        <option value="">Sem setor</option>
                        <?php foreach ($setores as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $usuario['setor_id'] == $s['id'] ? 'selected' : '' ?>>
                            <?= h($s['nome']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="ativo" class="form-control" <?= $id === currentUser()['id'] ? 'disabled' : '' ?>>
                        <option value="1" <?= $usuario['ativo'] ? 'selected' : '' ?>>Ativo</option>
                        <option value="0" <?= !$usuario['ativo'] ? 'selected' : '' ?>>Inativo</option>
                    </select>
                    <?php if ($id === currentUser()['id']): ?>
                    <input type="hidden" name="ativo" value="1">
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-actions">
                <a href="<?= APP_URL ?>/modules/usuarios/index.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function togglePwd(fieldId, iconId) {
    const f = document.getElementById(fieldId);
    const i = document.getElementById(iconId);
    if (f.type === 'password') {
        f.type = 'text'; i.classList.replace('fa-eye','fa-eye-slash');
    } else {
        f.type = 'password'; i.classList.replace('fa-eye-slash','fa-eye');
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
