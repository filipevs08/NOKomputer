<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin', 'tecnico');

$db = getDB();

// Período padrão: últimos 30 dias
$dataInicio = get('data_inicio') ?: date('Y-m-01'); // Primeiro dia do mês atual
$dataFim    = get('data_fim')    ?: date('Y-m-d');

// Garante ordem correta
if ($dataInicio > $dataFim) { [$dataInicio, $dataFim] = [$dataFim, $dataInicio]; }

$di = $dataInicio . ' 00:00:00';
$df = $dataFim    . ' 23:59:59';

/* ===== CHAMADOS ===== */
// Totais por status
$chamStatus = $db->prepare("
    SELECT status, COUNT(*) AS total
    FROM chamados
    WHERE data_abertura BETWEEN ? AND ?
    GROUP BY status
")->execute([$di,$df]) ? [] : [];
$stmtCS = $db->prepare("SELECT status, COUNT(*) AS total FROM chamados WHERE data_abertura BETWEEN ? AND ? GROUP BY status");
$stmtCS->execute([$di, $df]);
$chamStatusArr = [];
foreach ($stmtCS->fetchAll() as $r) { $chamStatusArr[$r['status']] = $r['total']; }

// Totais por prioridade
$stmtCP = $db->prepare("SELECT prioridade, COUNT(*) AS total FROM chamados WHERE data_abertura BETWEEN ? AND ? GROUP BY prioridade ORDER BY FIELD(prioridade,'critica','alta','media','baixa')");
$stmtCP->execute([$di, $df]);
$chamPriArr = $stmtCP->fetchAll();

// Chamados por mês (últimos 6 meses)
$stmtCM = $db->query("
    SELECT DATE_FORMAT(data_abertura,'%Y-%m') AS mes,
           DATE_FORMAT(data_abertura,'%b/%Y') AS mes_label,
           COUNT(*) AS total
    FROM chamados
    WHERE data_abertura >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY mes, mes_label
    ORDER BY mes ASC
");
$chamMeses = $stmtCM->fetchAll();

// SLA: resolvidos dentro/fora do prazo
$stmtSLA = $db->prepare("
    SELECT
        c.prioridade,
        COUNT(*) AS total_resolvidos,
        SUM(CASE WHEN TIMESTAMPDIFF(HOUR, c.data_abertura, c.data_fechamento) <= sl.tempo_maximo_h THEN 1 ELSE 0 END) AS dentro_sla
    FROM chamados c
    INNER JOIN sla sl ON c.prioridade = sl.prioridade
    WHERE c.status IN ('resolvido','fechado')
      AND c.data_abertura BETWEEN ? AND ?
    GROUP BY c.prioridade
    ORDER BY FIELD(c.prioridade,'critica','alta','media','baixa')
");
$stmtSLA->execute([$di, $df]);
$slaReport = $stmtSLA->fetchAll();

/* ===== TÉCNICOS ===== */
$stmtTec = $db->prepare("
    SELECT u.nome,
        COUNT(c.id) AS total,
        SUM(c.status IN ('resolvido','fechado')) AS resolvidos,
        SUM(c.status IN ('aberto','em_andamento')) AS abertos,
        ROUND(AVG(CASE WHEN c.data_fechamento IS NOT NULL THEN TIMESTAMPDIFF(HOUR,c.data_abertura,c.data_fechamento) END),1) AS tempo_medio_h
    FROM usuarios u
    LEFT JOIN chamados c ON c.tecnico_id = u.id AND c.data_abertura BETWEEN ? AND ?
    WHERE u.tipo = 'tecnico' AND u.ativo = 1
    GROUP BY u.id, u.nome
    ORDER BY total DESC
");
$stmtTec->execute([$di, $df]);
$tecReport = $stmtTec->fetchAll();

/* ===== EQUIPAMENTOS ===== */
// Top equipamentos com mais manutenções
$stmtEq = $db->prepare("
    SELECT e.id, CONCAT_WS(' ',e.marca,e.modelo) AS nome, e.patrimonio AS numero_patrimonio, s.nome AS setor_nome,
        COUNT(m.id) AS total_manut,
        (COUNT(m.id) > 3) AS preditivo
    FROM equipamentos e
    LEFT JOIN chamados c ON c.equipamento_id = e.id
    LEFT JOIN manutencoes m ON m.chamado_id = c.id
        AND m.data_manutencao >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    LEFT JOIN setores s ON e.setor_id = s.id
    GROUP BY e.id, e.marca, e.modelo, e.patrimonio, s.nome
    HAVING total_manut > 0
    ORDER BY total_manut DESC
    LIMIT 10
");
$stmtEq->execute();
$eqReport = $stmtEq->fetchAll();

/* ===== ESTOQUE ===== */
$stmtPecas = $db->query("
    SELECT nome, id AS codigo, quantidade, estoque_minimo AS quantidade_minima,
        (quantidade <= estoque_minimo) AS estoque_baixo
    FROM pecas
    ORDER BY estoque_baixo DESC, quantidade ASC
    LIMIT 15
")->fetchAll();

/* ===== JSON para Chart.js ===== */
// Bar chart: chamados por prioridade
$priLabels = array_column($chamPriArr, 'prioridade');
$priData   = array_column($chamPriArr, 'total');
$priCores  = array_map(fn($p) => match($p) {
    'critica'=>'#dc3545','alta'=>'#fd7e14','media'=>'#ffc107','baixa'=>'#198754', default=>'#6c757d'
}, $priLabels);

// Line chart: chamados por mês
$mesLabels = array_column($chamMeses, 'mes_label');
$mesData   = array_column($chamMeses, 'total');

// Bar chart: técnicos
$tecLabels    = array_column($tecReport, 'nome');
$tecResolvidos = array_column($tecReport, 'resolvidos');
$tecAbertos    = array_column($tecReport, 'abertos');

$chartsJson = json_encode([
    'priLabels'  => $priLabels,   'priData'    => $priData,   'priCores'   => $priCores,
    'mesLabels'  => $mesLabels,   'mesData'    => $mesData,
    'tecLabels'  => $tecLabels,   'tecRes'     => $tecResolvidos, 'tecAb' => $tecAbertos,
]);

$pageTitle  = 'Relatórios';
$activePage = 'relatorios';
$extraJs    = "<script>const CHARTS = $chartsJson;</script>";
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <h2 class="page-subtitle">Relatórios Gerenciais</h2>
    <button onclick="window.print()" class="btn btn-secondary">
        <i class="fas fa-print"></i> Imprimir
    </button>
</div>

<?= renderFlash() ?>

<!-- Filtro de período -->
<div class="filter-bar" style="margin-bottom:1.5rem;">
    <form method="GET" class="filter-form">
        <div class="filter-group">
            <label>Data Início</label>
            <input type="date" name="data_inicio" class="form-control"
                   value="<?= h($dataInicio) ?>">
        </div>
        <div class="filter-group">
            <label>Data Fim</label>
            <input type="date" name="data_fim" class="form-control"
                   value="<?= h($dataFim) ?>">
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-filter"></i> Filtrar
        </button>
        <a href="?" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Limpar</a>
    </form>
    <small style="color:#64748b;align-self:center;">
        Período: <strong><?= fmtDate($dataInicio,'d/m/Y') ?></strong> a <strong><?= fmtDate($dataFim,'d/m/Y') ?></strong>
    </small>
</div>

<!-- Stat Cards -->
<?php
$totalCham    = array_sum($chamStatusArr);
$totalResolvidos = ($chamStatusArr['resolvido'] ?? 0) + ($chamStatusArr['fechado'] ?? 0);
$totalAbertos = ($chamStatusArr['aberto'] ?? 0) + ($chamStatusArr['em_andamento'] ?? 0);
$stmtTM = $db->prepare("SELECT COUNT(*) FROM manutencoes WHERE data_manutencao BETWEEN ? AND ?");
$stmtTM->execute([$di,$df]);
$totalManut = (int)$stmtTM->fetchColumn();
?>

<div class="stats-grid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem;">
    <div class="stat-card"><div class="stat-icon" style="background:#3b82f620;"><i class="fas fa-ticket-alt" style="color:#3b82f6;"></i></div><div class="stat-info"><span class="stat-value"><?= $totalCham ?></span><span class="stat-label">Chamados Abertos</span></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#19875420;"><i class="fas fa-check-circle" style="color:#198754;"></i></div><div class="stat-info"><span class="stat-value"><?= $totalResolvidos ?></span><span class="stat-label">Resolvidos</span></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#dc354520;"><i class="fas fa-exclamation-circle" style="color:#dc3545;"></i></div><div class="stat-info"><span class="stat-value"><?= $totalAbertos ?></span><span class="stat-label">Em Aberto</span></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#8b5cf620;"><i class="fas fa-wrench" style="color:#8b5cf6;"></i></div><div class="stat-info"><span class="stat-value"><?= $totalManut ?></span><span class="stat-label">Manutenções</span></div></div>
</div>

<!-- Gráficos -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
    <div class="card">
        <div class="card-header"><i class="fas fa-chart-bar"></i> Chamados por Prioridade</div>
        <div class="card-body" style="padding:1rem;">
            <div class="chart-container" style="height:220px;">
                <canvas id="chartPrioridade"></canvas>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><i class="fas fa-chart-line"></i> Chamados por Mês (6 meses)</div>
        <div class="card-body" style="padding:1rem;">
            <div class="chart-container" style="height:220px;">
                <canvas id="chartMeses"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Técnicos por desempenho -->
<?php if (!empty($tecReport)): ?>
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header"><i class="fas fa-chart-bar"></i> Desempenho por Técnico</div>
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1rem;">
        <div class="card-body" style="padding:1rem;">
            <div class="chart-container" style="height:200px;">
                <canvas id="chartTecnicos"></canvas>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table" style="font-size:.82rem;">
                <thead>
                    <tr><th>Técnico</th><th>Resolvidos</th><th>Abertos</th><th>Média (h)</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($tecReport as $t): ?>
                    <tr>
                        <td><?= h($t['nome']) ?></td>
                        <td><span class="badge badge-success"><?= $t['resolvidos'] ?></span></td>
                        <td><span class="badge badge-<?= $t['abertos'] > 5 ? 'danger' : 'info' ?>"><?= $t['abertos'] ?></span></td>
                        <td><?= $t['tempo_medio_h'] ? $t['tempo_medio_h'] . 'h' : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- SLA Report -->
<?php if (!empty($slaReport)): ?>
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header"><i class="fas fa-stopwatch"></i> Cumprimento de SLA por Prioridade</div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Prioridade</th><th>Resolvidos no Período</th><th>Dentro do SLA</th><th>Fora do SLA</th><th>% SLA</th></tr>
            </thead>
            <tbody>
                <?php foreach ($slaReport as $r): ?>
                <?php $pct = $r['total_resolvidos'] > 0 ? round($r['dentro_sla'] / $r['total_resolvidos'] * 100) : 100; ?>
                <tr>
                    <td><?= badgePrioridade($r['prioridade']) ?></td>
                    <td><?= $r['total_resolvidos'] ?></td>
                    <td><span class="badge badge-success"><?= $r['dentro_sla'] ?></span></td>
                    <td><span class="badge badge-<?= ($r['total_resolvidos'] - $r['dentro_sla']) > 0 ? 'danger' : 'success' ?>"><?= $r['total_resolvidos'] - $r['dentro_sla'] ?></span></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.5rem;">
                            <div style="flex:1;height:8px;background:#e9ecef;border-radius:4px;">
                                <div style="width:<?= $pct ?>%;height:100%;background:<?= $pct>=80?'#198754':($pct>=50?'#ffc107':'#dc3545') ?>;border-radius:4px;"></div>
                            </div>
                            <span style="font-weight:600;"><?= $pct ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Equipamentos preditivos -->
<?php if (!empty($eqReport)): ?>
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header">
        <span><i class="fas fa-desktop"></i> Equipamentos com Mais Manutenções (6 meses)</span>
        <small style="color:#94a3b8;font-size:.75rem;">RN05 — Análise Preditiva</small>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Equipamento</th><th>Patrimônio</th><th>Setor</th><th>Manutenções</th><th>Alerta</th></tr>
            </thead>
            <tbody>
                <?php foreach ($eqReport as $e): ?>
                <tr class="<?= $e['preditivo'] ? 'preditivo' : '' ?>">
                    <td><strong><?= h($e['nome']) ?></strong></td>
                    <td><code><?= h($e['numero_patrimonio'] ?? '—') ?></code></td>
                    <td><?= h($e['setor_nome'] ?? '—') ?></td>
                    <td><span class="badge badge-<?= $e['total_manut'] > 3 ? 'warning' : 'info' ?>"><?= $e['total_manut'] ?></span></td>
                    <td>
                        <?php if ($e['preditivo']): ?>
                        <span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i> Preditivo</span>
                        <?php else: ?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> Normal</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Estoque -->
<div class="card">
    <div class="card-header"><i class="fas fa-boxes"></i> Status do Estoque (Top 15)</div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Peça</th><th>Código</th><th>Estoque</th><th>Mínimo</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($stmtPecas as $p): ?>
                <tr class="<?= $p['estoque_baixo'] ? 'sla-vencido' : '' ?>">
                    <td><strong><?= h($p['nome']) ?></strong></td>
                    <td><code><?= h($p['codigo'] ?? '—') ?></code></td>
                    <td><strong><?= $p['quantidade'] ?> <?= 'un' ?></strong></td>
                    <td><?= $p['quantidade_minima'] ?></td>
                    <td>
                        <?php if ($p['estoque_baixo']): ?>
                        <span class="badge badge-danger"><i class="fas fa-exclamation-triangle"></i> Estoque baixo</span>
                        <?php else: ?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> OK</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function() {
    //const CHARTS = <?= $chartsJson ?: '{}' ?>;
    const d = CHARTS;
    // Bar: prioridade
    if (d.priLabels.length) {
        new Chart(document.getElementById('chartPrioridade'), {
            type: 'bar',
            data: { labels: d.priLabels, datasets: [{ label: 'Chamados', data: d.priData, backgroundColor: d.priCores }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    // Line: meses
    if (d.mesLabels.length) {
        new Chart(document.getElementById('chartMeses'), {
            type: 'line',
            data: {
                labels: d.mesLabels,
                datasets: [{ label: 'Chamados', data: d.mesData, borderColor: '#3b82f6', backgroundColor: '#3b82f620', tension: .4, fill: true }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    // Bar: técnicos
    const ctTec = document.getElementById('chartTecnicos');
    if (ctTec && d.tecLabels.length) {
        new Chart(ctTec, {
            type: 'bar',
            data: {
                labels: d.tecLabels,
                datasets: [
                    { label: 'Resolvidos', data: d.tecRes, backgroundColor: '#198754' },
                    { label: 'Abertos',    data: d.tecAb,  backgroundColor: '#3b82f6' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
