<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();

$setores = $db->query("
    SELECT s.*,
        u.nome AS responsavel_nome,
        (SELECT COUNT(*) FROM usuarios us WHERE us.setor_id = s.id ) AS total_usuarios,
        (SELECT COUNT(*) FROM equipamentos e WHERE e.setor_id = s.id) AS total_equipamentos,
        (SELECT COUNT(*) FROM chamados c
         INNER JOIN usuarios sol ON c.usuario_id = sol.id
         WHERE sol.setor_id = s.id AND c.status NOT IN ('resolvido','fechado')) AS chamados_abertos
    FROM setores s
    LEFT JOIN usuarios u ON s.responsavel_id = u.id
    ORDER BY s.nome
")->fetchAll();

$pageTitle  = 'Setores';
$activePage = 'setores';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <h2 class="page-subtitle">Setores / Departamentos</h2>
    <button class="btn btn-primary" onclick="openModal('modal-novo-setor')">
        <i class="fas fa-plus"></i> Novo Setor
    </button>
</div>

<?= renderFlash() ?>

<?php if (empty($setores)): ?>
<div class="empty-state card">
    <i class="fas fa-building"></i>
    <p>Nenhum setor cadastrado.</p>
    <button class="btn btn-primary" onclick="openModal('modal-novo-setor')">Criar primeiro setor</button>
</div>
<?php else: ?>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem;">
    <?php foreach ($setores as $s): ?>
    <div class="card" style="border-left:4px solid <?= '#3b82f6' ?>;">
        <div class="card-body" style="padding:1.25rem;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.75rem;">
                <div>
                    <h3 style="margin:0;font-size:1rem;font-weight:600;"><?= h($s['nome']) ?></h3>
                    <?php if ($s['descricao']): ?>
                    <p style="margin:.25rem 0 0;font-size:.82rem;color:#64748b;">
                        <?= h(mb_strimwidth($s['descricao'],0,80,'...')) ?>
                    </p>
                    <?php endif; ?>
                </div>
                <span class="badge badge-<?= 'success' ?>">
                    Ativo
                </span>
            </div>

            <!-- Stats -->
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.5rem;margin-bottom:1rem;text-align:center;">
                <div style="background:#f8f9fa;border-radius:6px;padding:.5rem;">
                    <div style="font-size:1.2rem;font-weight:700;color:#3b82f6;"><?= $s['total_usuarios'] ?></div>
                    <div style="font-size:.7rem;color:#6c757d;">Usuários</div>
                </div>
                <div style="background:#f8f9fa;border-radius:6px;padding:.5rem;">
                    <div style="font-size:1.2rem;font-weight:700;color:#8b5cf6;"><?= $s['total_equipamentos'] ?></div>
                    <div style="font-size:.7rem;color:#6c757d;">Equipamentos</div>
                </div>
                <div style="background:#f8f9fa;border-radius:6px;padding:.5rem;">
                    <div style="font-size:1.2rem;font-weight:700;color:<?= $s['chamados_abertos'] > 0 ? '#dc3545' : '#198754' ?>;">
                        <?= $s['chamados_abertos'] ?>
                    </div>
                    <div style="font-size:.7rem;color:#6c757d;">Chamados</div>
                </div>
            </div>

            <?php if ($s['responsavel_nome']): ?>
            <p style="font-size:.82rem;color:#64748b;margin-bottom:1rem;">
                <i class="fas fa-user-tie"></i> Responsável: <strong><?= h($s['responsavel_nome']) ?></strong>
            </p>
            <?php endif; ?>

            <div class="action-btns">
                <button onclick="openEditModal(<?= $s['id'] ?>, '<?= h(addslashes($s['nome'])) ?>', '<?= h(addslashes($s['descricao'])) ?>', <?= $s['responsavel_id'] ?: 'null' ?>)"
                        class="btn btn-sm btn-warning">
                    <i class="fas fa-edit"></i> Editar
                </button>
                <button onclick="confirmDelete('<?= APP_URL ?>/modules/setores/delete.php?id=<?= $s['id'] ?>', '<?= h(addslashes($s['nome'])) ?>')"
                        class="btn btn-sm btn-danger">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Modal: Novo Setor -->
<?php
$responsaveis = $db->query("SELECT id, nome FROM usuarios WHERE ativo = 1 ORDER BY nome")->fetchAll();
?>
<div id="modal-novo-setor" class="modal-overlay" style="display:none;">
    <div class="modal" style="max-width:500px;">
        <div class="modal-header">
            <h3><i class="fas fa-building"></i> Novo Setor</h3>
            <button class="modal-close" onclick="closeModal('modal-novo-setor')">&times;</button>
        </div>
        <form method="POST" action="<?= APP_URL ?>/modules/setores/create.php">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label required">Nome do Setor</label>
                    <input type="text" name="nome" class="form-control" placeholder="TI, RH, Financeiro..." required>
                </div>
                <div class="form-group">
                    <label class="form-label">Descrição</label>
                    <textarea name="descricao" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Responsável</label>
                    <select name="responsavel_id" class="form-control">
                        <option value="">Nenhum</option>
                        <?php foreach ($responsaveis as $r): ?>
                        <option value="<?= $r['id'] ?>"><?= h($r['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modal-novo-setor')">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Editar Setor -->
<div id="modal-edit-setor" class="modal-overlay" style="display:none;">
    <div class="modal" style="max-width:500px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Editar Setor</h3>
            <button class="modal-close" onclick="closeModal('modal-edit-setor')">&times;</button>
        </div>
        <form method="POST" action="<?= APP_URL ?>/modules/setores/update.php">
            <input type="hidden" name="id" id="edit_setor_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label required">Nome do Setor</label>
                    <input type="text" name="nome" id="edit_setor_nome" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Descrição</label>
                    <textarea name="descricao" id="edit_setor_desc" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Responsável</label>
                    <select name="responsavel_id" id="edit_setor_resp" class="form-control">
                        <option value="">Nenhum</option>
                        <?php foreach ($responsaveis as $r): ?>
                        <option value="<?= $r['id'] ?>"><?= h($r['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <input type="hidden" name="ativo" value="1">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modal-edit-setor')">Cancelar</button>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Atualizar</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
    const el = document.getElementById(id);

    if (el) {
        el.style.display = 'flex';
        el.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
}
function openEditModal(id, nome, descricao, respId) {
    document.getElementById('edit_setor_id').value   = id;
    document.getElementById('edit_setor_nome').value = nome;
    document.getElementById('edit_setor_desc').value = descricao;
    const sel = document.getElementById('edit_setor_resp');
    sel.value = respId ?? '';
    openModal('modal-edit-setor');
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
