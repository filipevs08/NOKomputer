<?php
/**
 * sla/index.php — Configuração de SLA por prioridade (RN02)
 * 4 cards: Crítica, Alta, Média, Baixa
 */
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();

// Garantir que os 4 SLAs existem
$prioridades = [
    'critica' => ['label'=>'Crítica',  'horas'=>4,  'cor'=>'#dc3545', 'icone'=>'bolt'],
    'alta'    => ['label'=>'Alta',     'horas'=>8,  'cor'=>'#fd7e14', 'icone'=>'exclamation-circle'],
    'media'   => ['label'=>'Média',    'horas'=>24, 'cor'=>'#ffc107', 'icone'=>'clock'],
    'baixa'   => ['label'=>'Baixa',    'horas'=>72, 'cor'=>'#198754', 'icone'=>'check-circle'],
];

foreach ($prioridades as $prioridade => $info) {
    $exists = $db->prepare("SELECT id FROM sla WHERE prioridade = ?");
    $exists->execute([$prioridade]);
    if (!$exists->fetch()) {
        $db->prepare("INSERT INTO sla (prioridade, tempo_maximo_h, descricao) VALUES (?, ?, ?)")
           ->execute([$prioridade, $info['horas'], 'SLA padrão ' . $info['label']]);
    }
}

// Busca configs atuais
$slas = [];
$stmt = $db->query("SELECT * FROM sla ORDER BY FIELD(prioridade,'critica','alta','media','baixa')");
foreach ($stmt->fetchAll() as $row) {
    $slas[$row['prioridade']] = $row;
}

// Estatísticas de cumprimento por prioridade
$stats = [];
foreach (array_keys($prioridades) as $p) {
    $horas = $slas[$p]['tempo_maximo_h'] ?? $prioridades[$p]['horas'];
    $stmt2 = $db->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status IN ('resolvido','fechado') AND
                TIMESTAMPDIFF(HOUR, data_abertura, data_fechamento) <= ? THEN 1 ELSE 0 END) AS dentro_sla,
            SUM(CASE WHEN status NOT IN ('resolvido','fechado') AND
                TIMESTAMPDIFF(HOUR, data_abertura, NOW()) > ? THEN 1 ELSE 0 END) AS vencidos_abertos
        FROM chamados WHERE prioridade = ?
    ");
    $stmt2->execute([$horas, $horas, $p]);
    $stats[$p] = $stmt2->fetch();
}

$pageTitle  = 'Configuração de SLA';
$activePage = 'sla';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <h2 class="page-subtitle">Configuração de SLA <small style="font-size:.8rem;color:#64748b;">(RN02)</small></h2>
</div>

<?= renderFlash() ?>

<div class="alert alert-info" style="margin-bottom:1.5rem;">
    <i class="fas fa-info-circle"></i>
    <strong>SLA (Service Level Agreement)</strong> define o prazo máximo para resolução de chamados por prioridade.
    Chamados que excedem o prazo ficam marcados como <span class="badge badge-danger">SLA Vencido</span>.
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.5rem;margin-bottom:2rem;">
    <?php foreach ($prioridades as $p => $info): ?>
    <?php $sla = $slas[$p] ?? ['tempo_maximo_h'=>$info['horas'],'descricao'=>'']; ?>
    <?php $stat = $stats[$p]; ?>
    <div class="card sla-config-card" style="border-top:4px solid <?= $info['cor'] ?>;">
        <div class="card-body" style="padding:1.5rem;">
            <!-- Header do card -->
            <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1rem;">
                <div style="width:44px;height:44px;background:<?= $info['cor'] ?>20;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-<?= $info['icone'] ?>" style="color:<?= $info['cor'] ?>;font-size:1.2rem;"></i>
                </div>
                <div>
                    <h3 style="margin:0;font-size:1.1rem;font-weight:700;"><?= $info['label'] ?></h3>
                    <small style="color:#64748b;">Prioridade <?= $info['label'] ?></small>
                </div>
            </div>

            <!-- Tempo atual -->
            <div style="text-align:center;padding:1rem;background:#f8f9fa;border-radius:8px;margin-bottom:1rem;">
                <div style="font-size:2.5rem;font-weight:800;color:<?= $info['cor'] ?>;">
                    <?= $sla['tempo_maximo_h'] ?>h
                </div>
                <div style="font-size:.82rem;color:#64748b;">prazo máximo de resolução</div>
                <div style="font-size:.75rem;color:#94a3b8;margin-top:.2rem;">
                    = <?= round($sla['tempo_maximo_h'] / 24, 1) ?> dia(s)
                </div>
            </div>

            <!-- Estatísticas -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:1rem;">
                <div style="background:#f8f9fa;border-radius:6px;padding:.5rem;text-align:center;">
                    <div style="font-size:1.3rem;font-weight:700;"><?= $stat['total'] ?></div>
                    <div style="font-size:.7rem;color:#6c757d;">Total</div>
                </div>
                <div style="background:<?= (int)$stat['vencidos_abertos'] > 0 ? '#fff3f3' : '#f0fff4' ?>;border-radius:6px;padding:.5rem;text-align:center;">
                    <div style="font-size:1.3rem;font-weight:700;color:<?= (int)$stat['vencidos_abertos'] > 0 ? '#dc3545' : '#198754' ?>;">
                        <?= $stat['vencidos_abertos'] ?>
                    </div>
                    <div style="font-size:.7rem;color:#6c757d;">Vencidos abertos</div>
                </div>
            </div>

            <?php if ($sla['descricao']): ?>
            <p style="font-size:.82rem;color:#64748b;margin-bottom:1rem;">
                <?= h($sla['descricao']) ?>
            </p>
            <?php endif; ?>

            <!-- Botão editar -->
            <button onclick="openSlaModal('<?= $p ?>', '<?= $info['label'] ?>', <?= $sla['tempo_maximo_h'] ?>, '<?= h(addslashes($sla['descricao'])) ?>', '<?= $info['cor'] ?>')"
                    class="btn btn-outline btn-sm" style="width:100%;">
                <i class="fas fa-edit"></i> Configurar SLA
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tabela resumo -->
<div class="card">
    <div class="card-header"><i class="fas fa-table"></i> Resumo de Cumprimento de SLA</div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Prioridade</th>
                    <th>Prazo SLA</th>
                    <th>Total Chamados</th>
                    <th>Resolvidos dentro do SLA</th>
                    <th>Abertos com SLA Vencido</th>
                    <th>% Cumprimento</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prioridades as $p => $info): ?>
                <?php
                $sla  = $slas[$p];
                $stat = $stats[$p];
                $pct  = $stat['total'] > 0 ? round($stat['dentro_sla'] / $stat['total'] * 100) : 100;
                ?>
                <tr>
                    <td><?= badgePrioridade($p) ?></td>
                    <td><strong><?= $sla['tempo_maximo_h'] ?>h</strong></td>
                    <td><?= $stat['total'] ?></td>
                    <td><?= $stat['dentro_sla'] ?></td>
                    <td>
                        <?php if ((int)$stat['vencidos_abertos'] > 0): ?>
                        <span class="badge badge-danger"><?= $stat['vencidos_abertos'] ?></span>
                        <?php else: ?>
                        <span class="badge badge-success">0</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.5rem;">
                            <div style="flex:1;height:8px;background:#e9ecef;border-radius:4px;">
                                <div style="width:<?= $pct ?>%;height:100%;background:<?= $pct>=80?'#198754':($pct>=50?'#ffc107':'#dc3545') ?>;border-radius:4px;"></div>
                            </div>
                            <span style="font-size:.82rem;font-weight:600;"><?= $pct ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal editar SLA -->
<div id="modal-sla" class="modal-overlay" style="display:none;">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <h3 id="sla-modal-title"><i class="fas fa-clock"></i> Configurar SLA</h3>
            <button class="modal-close" onclick="closeModal('modal-sla')">&times;</button>
        </div>
        <form method="POST" action="<?= APP_URL ?>/modules/sla/update.php">
            <input type="hidden" name="prioridade" id="sla_prioridade">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label required">Horas para Resolução</label>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <input type="number" name="tempo_maximo_h" id="sla_horas"
                               class="form-control" min="1" max="720" required style="max-width:120px;">
                        <span style="color:#6c757d;">horas</span>
                    </div>
                    <small id="sla_dias_preview" style="color:#64748b;"></small>
                </div>
                <div class="form-group">
                    <label class="form-label">Descrição / Observação</label>
                    <textarea name="descricao" id="sla_descricao" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modal-sla')">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar SLA</button>
            </div>
        </form>
    </div>
</div>

<script>
function openSlaModal(prioridade, label, horas, descricao, cor) {
    document.getElementById('sla_prioridade').value = prioridade;
    document.getElementById('sla_horas').value      = horas;
    document.getElementById('sla_descricao').value  = descricao;
    document.getElementById('sla-modal-title').innerHTML =
        '<i class="fas fa-clock" style="color:'+cor+'"></i> SLA: Prioridade ' + label;
    updateDias(horas);
    openModal('modal-sla');
}
function updateDias(h) {
    const el = document.getElementById('sla_dias_preview');
    if (el) el.textContent = '= ' + (h/24).toFixed(1) + ' dia(s)';
}
document.addEventListener('DOMContentLoaded', () => {
    const inp = document.getElementById('sla_horas');
    if (inp) inp.addEventListener('input', () => updateDias(inp.value));
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
