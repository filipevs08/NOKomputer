<?php
// modules/chamados/index.php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();

$pageTitle  = 'Chamados';
$activePage = 'chamados';
$db = getDB();
$user = currentUser();

// --- Filtros ---
$fStatus   = get('status');
$fPrior    = get('prioridade');
$fTecnico  = get('tecnico_id');
$page      = max(1, (int)get('page', 1));
$perPage   = 15;

$where  = ['1=1'];
$params = [];

if ($fStatus)  { $where[] = 'c.status = ?';     $params[] = $fStatus; }
if ($fPrior)   { $where[] = 'c.prioridade = ?';  $params[] = $fPrior; }
if ($fTecnico) { $where[] = 'c.tecnico_id = ?';  $params[] = $fTecnico; }
if (!isAdminOrTec()) { $where[] = 'c.usuario_id = ?'; $params[] = $user['id']; }

$whereStr = implode(' AND ', $where);
$total    = $db->prepare("SELECT COUNT(*) FROM chamados c WHERE $whereStr");
$total->execute($params);
$total = (int)$total->fetchColumn();
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare("
    SELECT c.*,
           u.nome  AS usuario_nome,
           t.nome  AS tecnico_nome,
           e.patrimonio, e.marca, e.modelo,
           s.nome  AS setor_nome,
           sl.tempo_maximo_h,
           TIMESTAMPDIFF(HOUR, c.data_abertura, IFNULL(c.data_fechamento, NOW())) AS horas_decorridas,
           CASE WHEN c.status NOT IN ('resolvido','fechado')
                AND TIMESTAMPDIFF(HOUR, c.data_abertura, NOW()) > sl.tempo_maximo_h
                THEN 1 ELSE 0 END AS sla_vencido
    FROM chamados c
    JOIN usuarios u ON c.usuario_id = u.id
    LEFT JOIN usuarios t ON c.tecnico_id = t.id
    LEFT JOIN equipamentos e ON c.equipamento_id = e.id
    LEFT JOIN setores s ON e.setor_id = s.id
    LEFT JOIN sla sl ON c.prioridade = sl.prioridade
    WHERE $whereStr
    ORDER BY c.data_abertura DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$chamados = $stmt->fetchAll();

$tecnicos    = $db->query("SELECT id, nome FROM usuarios WHERE tipo = 'tecnico' AND ativo = 1 ORDER BY nome")->fetchAll();
$equipamentos = $db->query("SELECT id, patrimonio, marca, modelo FROM equipamentos WHERE status != 'inativo' ORDER BY patrimonio")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<?php renderFlash(); ?>

<div class="page-actions">
    <div class="page-actions-left">
        <!-- Filtros -->
        <form method="GET" class="filter-bar" style="margin:0">
            <div class="form-group">
                <select name="status" onchange="this.form.submit()">
                    <option value="">Todos os status</option>
                    <?php foreach (['aberto','em_andamento','resolvido','fechado'] as $s): ?>
                    <option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <select name="prioridade" onchange="this.form.submit()">
                    <option value="">Todas as prioridades</option>
                    <?php foreach (['critica','alta','media','baixa'] as $p): ?>
                    <option value="<?= $p ?>" <?= $fPrior === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (isAdminOrTec()): ?>
            <div class="form-group">
                <select name="tecnico_id" onchange="this.form.submit()">
                    <option value="">Todos os técnicos</option>
                    <?php foreach ($tecnicos as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= $fTecnico == $t['id'] ? 'selected' : '' ?>><?= h($t['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <?php if ($fStatus || $fPrior || $fTecnico): ?>
            <a href="?" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Limpar</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="page-actions-right">
        <button class="btn btn-primary" onclick="openModal('modalNovoChamado')">
            <i class="fas fa-plus"></i> Novo Chamado
        </button>
    </div>
</div>

<?php if ($slaVencidos = array_filter($chamados, fn($c) => $c['sla_vencido'])): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    <strong><?= count($slaVencidos) ?> chamado(s)</strong> com SLA vencido. Destacados em vermelho abaixo.
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-ticket-alt"></i> <?= $total ?> chamado(s)</span>
    </div>
    <div class="table-wrapper">
        <?php if ($chamados): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Descrição</th>
                    <th>Equipamento</th>
                    <th>Prioridade</th>
                    <th>Status</th>
                    <th>Técnico</th>
                    <th>Abertura</th>
                    <th>SLA</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($chamados as $c): ?>
                <tr class="<?= $c['sla_vencido'] ? 'sla-vencido' : '' ?>">
                    <td><strong>#<?= $c['id'] ?></strong></td>
                    <td style="max-width:220px">
                        <div style="overflow:hidden;white-space:nowrap;text-overflow:ellipsis" title="<?= h($c['descricao']) ?>">
                            <?= h(mb_substr($c['descricao'],0,60)) ?>...
                        </div>
                        <small style="color:var(--text-muted)"><?= h($c['usuario_nome']) ?></small>
                    </td>
                    <td>
                        <?php if ($c['patrimonio']): ?>
                            <strong><?= h($c['patrimonio']) ?></strong><br>
                            <small><?= h($c['marca'].' '.$c['modelo']) ?></small>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= badgePrioridade($c['prioridade']) ?></td>
                    <td><?= badgeStatus($c['status']) ?></td>
                    <td><?= $c['tecnico_nome'] ? h($c['tecnico_nome']) : '<em style="color:var(--text-muted)">Sem técnico</em>' ?></td>
                    <td style="white-space:nowrap"><?= fmtDate($c['data_abertura']) ?></td>
                    <td style="white-space:nowrap">
                        <?php if ($c['sla_vencido']): ?>
                            <span style="color:var(--danger);font-weight:600"><i class="fas fa-exclamation-circle"></i> Vencido</span>
                        <?php elseif ($c['status'] !== 'resolvido' && $c['status'] !== 'fechado'): ?>
                            <?= fmtHoras($c['horas_decorridas']) ?> / <?= fmtHoras($c['tempo_maximo_h']) ?>
                        <?php else: ?>
                            <span style="color:var(--success)"><i class="fas fa-check"></i> <?= fmtHoras($c['horas_decorridas']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="td-actions">
                            <a href="view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-secondary" title="Detalhe"><i class="fas fa-eye"></i></a>
                            <?php if (isAdmin() || (isAdminOrTec() && (empty($c['tecnico_id']) || (int)$c['tecnico_id'] === (int)$user['id']))): ?>
                            <button class="btn btn-sm btn-warning" title="Atualizar status"
                                onclick="abrirModalStatus(<?= $c['id'] ?>,'<?= $c['status'] ?>',<?= $c['tecnico_id'] ?? 'null' ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php endif; ?>
                            <?php if (isAdmin()): ?>
                            <a href="delete.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" title="Excluir"
                               onclick="return confirm('Excluir chamado #<?= $c['id'] ?>?')"><i class="fas fa-trash"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-ticket-alt"></i>
                <h3>Nenhum chamado encontrado</h3>
                <p>Tente ajustar os filtros ou crie um novo chamado.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= paginate($total, $page, $perPage, '?status='.urlencode($fStatus).'&prioridade='.urlencode($fPrior).'&tecnico_id='.urlencode($fTecnico)) ?>

<!-- Modal Novo Chamado -->
<div class="modal-backdrop" id="modalNovoChamado">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-plus-circle"></i> Novo Chamado</span>
            <button class="modal-close" onclick="closeModal('modalNovoChamado')">&times;</button>
        </div>
        <form method="POST" action="create.php">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Descrição do Problema <span style="color:var(--danger)">*</span></label>
                    <textarea name="descricao" rows="4" placeholder="Descreva o problema em detalhes..." required></textarea>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label><i class="fas fa-server"></i> Equipamento</label>
                        <select name="equipamento_id">
                            <option value="">Selecionar equipamento...</option>
                            <?php foreach ($equipamentos as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= h($e['patrimonio'].' — '.$e['marca'].' '.$e['modelo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-flag"></i> Prioridade</label>
                        <select name="prioridade">
                            <option value="media">Média</option>
                            <option value="baixa">Baixa</option>
                            <option value="alta">Alta</option>
                            <option value="critica">Crítica (auto-assign técnico)</option>
                        </select>
                    </div>
                </div>
                <?php if (isAdminOrTec()): ?>
                <div class="form-group">
                    <label><i class="fas fa-user-cog"></i> Técnico Responsável</label>
                    <select name="tecnico_id">
                        <option value="">Sem técnico (auto p/ críticos)</option>
                        <?php foreach ($tecnicos as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= h($t['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalNovoChamado')">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Abrir Chamado</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Atualizar Status -->
<div class="modal-backdrop" id="modalStatus">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-edit"></i> Atualizar Status</span>
            <button class="modal-close" onclick="closeModal('modalStatus')">&times;</button>
        </div>
        <form method="POST" action="update_status.php">
            <input type="hidden" name="id" id="statusChamadoId">
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Novo Status</label>
                    <select name="status" id="statusSelect">
                        <option value="aberto">Aberto</option>
                        <option value="em_andamento">Em Andamento</option>
                        <option value="resolvido">Resolvido</option>
                        <option value="fechado">Fechado</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user-cog"></i> Técnico Responsável</label>
                    <select name="tecnico_id" id="statusTecnico">
                        <option value="">Sem técnico</option>
                        <?php foreach ($tecnicos as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= h($t['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalStatus')">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalStatus(id, status, tecnico_id) {
    document.getElementById('statusChamadoId').value = id;
    document.getElementById('statusSelect').value    = status;
    const sel = document.getElementById('statusTecnico');
    for (let opt of sel.options) opt.selected = (opt.value == tecnico_id);
    openModal('modalStatus');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
