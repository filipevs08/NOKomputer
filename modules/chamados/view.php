<?php
// modules/chamados/view.php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();

$db = getDB();
$user = currentUser();
$id = (int)get('id');

$stmt = $db->prepare("
    SELECT c.*,
           u.nome AS usuario_nome, u.email AS usuario_email,
           t.nome AS tecnico_nome,
           e.patrimonio, e.marca, e.modelo, e.tipo AS equip_tipo,
           s.nome AS setor_nome,
           sl.tempo_maximo_h,
           TIMESTAMPDIFF(HOUR, c.data_abertura, IFNULL(c.data_fechamento, NOW())) AS horas_dec,
           CASE WHEN c.status NOT IN ('resolvido','fechado')
                AND TIMESTAMPDIFF(HOUR, c.data_abertura, NOW()) > sl.tempo_maximo_h
                THEN 1 ELSE 0 END AS sla_vencido
    FROM chamados c
    JOIN  usuarios u  ON c.usuario_id = u.id
    LEFT JOIN usuarios t  ON c.tecnico_id = t.id
    LEFT JOIN equipamentos e ON c.equipamento_id = e.id
    LEFT JOIN setores s ON e.setor_id = s.id
    LEFT JOIN sla sl ON c.prioridade = sl.prioridade
    WHERE c.id = ?
");
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { setFlash('Chamado não encontrado.','error'); redirect(APP_URL.'/modules/chamados/index.php'); }

$manutencoes = $db->prepare("
    SELECT m.*, GROUP_CONCAT(CONCAT(p.nome,' ×',pu.quantidade) SEPARATOR ', ') AS pecas_str
    FROM manutencoes m
    LEFT JOIN pecas_utilizadas pu ON m.id = pu.manutencao_id
    LEFT JOIN pecas p ON pu.peca_id = p.id
    WHERE m.chamado_id = ?
    GROUP BY m.id
    ORDER BY m.data_manutencao DESC
");
$manutencoes->execute([$id]);
$manutencoes = $manutencoes->fetchAll();

$pageTitle  = 'Chamado #'.$id;
$activePage = 'chamados';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Voltar</a>
    <?php if ((isAdmin() || (isAdminOrTec() && $c['tecnico_id'] !== null && (int)$c['tecnico_id'] === (int)$user['id'])) && !in_array($c['status'], ['resolvido', 'fechado'], true)): ?>
    <a href="<?= APP_URL ?>/modules/manutencoes/create.php?chamado_id=<?= $id ?>" class="btn btn-success">
        <i class="fas fa-tools"></i> Registrar Manutenção
    </a>
    <?php endif; ?>
</div>

<?php if ($c['sla_vencido']): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> SLA VENCIDO! Este chamado ultrapassou o tempo máximo de atendimento.</div>
<?php endif; ?>

<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-ticket-alt"></i> Chamado #<?= $id ?></span>
        <div style="display:flex;gap:8px">
            <?= badgePrioridade($c['prioridade']) ?>
            <?= badgeStatus($c['status']) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="detail-grid">
            <div class="detail-item"><label>Solicitante</label><span><?= h($c['usuario_nome']) ?></span></div>
            <div class="detail-item"><label>Técnico</label><span><?= h($c['tecnico_nome'] ?? 'Sem técnico') ?></span></div>
            <div class="detail-item"><label>Abertura</label><span><?= fmtDate($c['data_abertura']) ?></span></div>
            <div class="detail-item"><label>Fechamento</label><span><?= fmtDate($c['data_fechamento']) ?></span></div>
            <?php if ($c['patrimonio']): ?>
            <div class="detail-item"><label>Equipamento</label><span><?= h($c['patrimonio'].' — '.$c['marca'].' '.$c['modelo']) ?></span></div>
            <div class="detail-item"><label>Setor</label><span><?= h($c['setor_nome'] ?? '—') ?></span></div>
            <?php endif; ?>
            <div class="detail-item"><label>Tempo</label>
                <span>
                    <?= fmtHoras($c['horas_dec']) ?> / <?= fmtHoras($c['tempo_maximo_h']) ?>
                    <?php if ($c['sla_vencido']): ?>
                        <span style="color:var(--danger);margin-left:4px"><i class="fas fa-exclamation-circle"></i></span>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        <div class="form-group">
            <label>Descrição</label>
            <div style="background:#f8fafc;border:1px solid var(--border);border-radius:var(--radius);padding:12px 14px;font-size:13.5px;line-height:1.6">
                <?= nl2br(h($c['descricao'])) ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-tools"></i> Histórico de Manutenções</span>
    </div>
    <?php if ($manutencoes): ?>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>#</th><th>Descrição</th><th>Peças Utilizadas</th><th>Tempo</th><th>Data</th></tr></thead>
            <tbody>
            <?php foreach ($manutencoes as $m): ?>
            <tr>
                <td><?= $m['id'] ?></td>
                <td><?= nl2br(h($m['descricao'])) ?></td>
                <td><?= $m['pecas_str'] ? h($m['pecas_str']) : '—' ?></td>
                <td><?= $m['tempo_gasto'] ? $m['tempo_gasto'].' min' : '—' ?></td>
                <td><?= fmtDate($m['data_manutencao']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty-state"><i class="fas fa-tools"></i><h3>Nenhuma manutenção registrada</h3></div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
