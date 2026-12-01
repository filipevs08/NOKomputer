<?php
// index.php — Dashboard
require_once __DIR__ . '/config/functions.php';
requireLogin();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
$db = getDB();

if (!isAdminOrTec()){
    header('Location: ' . APP_URL . '/modules/chamados/index.php');
    exit;
}
// --- Consultas para estatísticas ---


$chamAbertos    = $db->query("SELECT COUNT(*) FROM chamados WHERE status = 'aberto'")->fetchColumn();
$chamAndamento  = $db->query("SELECT COUNT(*) FROM chamados WHERE status = 'em_andamento'")->fetchColumn();
$resolvidosHoje = $db->query("SELECT COUNT(*) FROM chamados WHERE status IN ('resolvido','fechado') AND DATE(data_fechamento) = CURDATE()")->fetchColumn();
$slaVencidos    = $db->query("SELECT COUNT(*) FROM chamados c JOIN sla sl ON c.prioridade = sl.prioridade WHERE c.status IN ('aberto','em_andamento') AND TIMESTAMPDIFF(HOUR, c.data_abertura, NOW()) > sl.tempo_maximo_h")->fetchColumn();
$estoqueBaixo   = $db->query("SELECT COUNT(*) FROM pecas WHERE quantidade <= estoque_minimo")->fetchColumn();
$preditivos     = $db->query("SELECT COUNT(DISTINCT e.id) FROM equipamentos e JOIN chamados c ON e.id = c.equipamento_id JOIN manutencoes m ON c.id = m.chamado_id WHERE m.data_manutencao >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY e.id HAVING COUNT(m.id) > 3")->rowCount();

// --- Dados para gráficos ---
$porStatus    = $db->query("SELECT status, COUNT(*) as total FROM chamados GROUP BY status")->fetchAll();
$porPrior     = $db->query("SELECT prioridade, COUNT(*) as total FROM chamados WHERE status IN ('aberto','em_andamento') GROUP BY prioridade")->fetchAll();
$porMes       = $db->query("SELECT
    DATE_FORMAT(data_abertura, '%b/%y') AS mes,
    COUNT(*) AS total
FROM chamados
WHERE data_abertura >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
GROUP BY DATE_FORMAT(data_abertura, '%b/%y')
ORDER BY MIN(data_abertura);")->fetchAll();

// --- Listas ---
$estoqueBaixoList = $db->query("SELECT id, nome, tipo, quantidade, estoque_minimo FROM pecas WHERE quantidade <= estoque_minimo ORDER BY quantidade ASC LIMIT 5")->fetchAll();
$topDefeitos      = $db->query("SELECT e.patrimonio, e.marca, e.modelo, s.nome as setor, COUNT(c.id) as total FROM equipamentos e LEFT JOIN setores s ON e.setor_id = s.id LEFT JOIN chamados c ON e.id = c.equipamento_id GROUP BY e.id ORDER BY total DESC LIMIT 5")->fetchAll();
$tecnicosAtivos   = $db->query("SELECT u.nome, COUNT(c.id) as ativos FROM usuarios u LEFT JOIN chamados c ON u.id = c.tecnico_id AND c.status IN ('aberto','em_andamento') WHERE u.tipo = 'tecnico' AND u.ativo = 1 GROUP BY u.id ORDER BY ativos DESC")->fetchAll();

// Preparar dados JSON para Chart.js
$statusLabels = array_column($porStatus, 'status');
$statusData   = array_column($porStatus, 'total');
$statusColors = ['aberto' => '#3b82f6','em_andamento' => '#f59e0b','resolvido' => '#10b981','fechado' => '#94a3b8'];
$statusColArr = array_map(fn($s) => $statusColors[$s] ?? '#94a3b8', $statusLabels);
$statusLabels = array_map(fn($s) => ['aberto'=>'Aberto','em_andamento'=>'Em Andamento','resolvido'=>'Resolvido','fechado'=>'Fechado'][$s] ?? $s, $statusLabels);

$priorLabels  = array_map(fn($r) => ucfirst($r['prioridade']), $porPrior);
$priorData    = array_column($porPrior, 'total');
$priorColors  = ['Crítica'=>'#ef4444','Alta'=>'#f97316','Média'=>'#eab308','Baixa'=>'#22c55e'];
$priorColArr  = array_map(fn($l) => $priorColors[$l] ?? '#94a3b8', $priorLabels);

$mesLabels    = array_column($porMes, 'mes');
$mesData      = array_column($porMes, 'total');

require_once __DIR__ . '/includes/header.php';
?>

<?php renderFlash(); ?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-ticket-alt"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $chamAbertos ?></div>
            <div class="stat-label">Chamados Abertos</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="fas fa-spinner"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $chamAndamento ?></div>
            <div class="stat-label">Em Andamento</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $resolvidosHoje ?></div>
            <div class="stat-label">Resolvidos Hoje</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $slaVencidos ?></div>
            <div class="stat-label">SLA Vencidos</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="fas fa-boxes"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $estoqueBaixo ?></div>
            <div class="stat-label">Estoque Baixo</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $preditivos ?></div>
            <div class="stat-label">Equipamentos Preditivos</div>
        </div>
    </div>
</div>

<!-- Gráficos -->
<div class="charts-grid">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-pie"></i> Chamados por Status</span>
        </div>
        <div class="chart-container">
            <canvas id="chartStatus"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-bar"></i> Chamados Abertos por Prioridade</span>
        </div>
        <div class="chart-container">
            <canvas id="chartPrior"></canvas>
        </div>
    </div>
    <div class="card" style="grid-column: 1 / -1">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-line"></i> Chamados nos Últimos 6 Meses</span>
        </div>
        <div class="chart-container">
            <canvas id="chartMes"></canvas>
        </div>
    </div>
</div>

<!-- Listas -->
<div class="charts-grid">
    <!-- Estoque baixo -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-exclamation-triangle"></i> Estoque Crítico</span>
            <a href="<?= APP_URL ?>/modules/pecas/index.php" class="btn btn-sm btn-outline">Ver todas</a>
        </div>
        <div class="table-wrapper">
            <?php if ($estoqueBaixoList): ?>
            <table>
                <thead><tr><th>Peça</th><th>Qtd</th><th>Mín.</th></tr></thead>
                <tbody>
                <?php foreach ($estoqueBaixoList as $p): ?>
                    <tr class="estoque-critico">
                        <td><?= h($p['nome']) ?></td>
                        <td><strong style="color:var(--danger)"><?= $p['quantidade'] ?></strong></td>
                        <td><?= $p['estoque_minimo'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state" style="padding:24px">
                    <i class="fas fa-check-circle" style="color:var(--success)"></i>
                    <p>Estoque dentro do nível adequado</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Top equipamentos com defeitos -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-server"></i> Equipamentos com Mais Defeitos</span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Equipamento</th><th>Setor</th><th>Chamados</th></tr></thead>
                <tbody>
                <?php foreach ($topDefeitos as $e): ?>
                    <tr>
                        <td><strong><?= h($e['patrimonio']) ?></strong><br><small class="text-muted"><?= h($e['marca'].' '.$e['modelo']) ?></small></td>
                        <td><?= h($e['setor'] ?? '—') ?></td>
                        <td><strong><?= $e['total'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Técnicos ativos -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-user-cog"></i> Carga de Técnicos</span>
        </div>
        <div class="card-body">
        <?php if ($tecnicosAtivos): ?>
            <?php foreach ($tecnicosAtivos as $t): ?>
            <div style="margin-bottom:12px">
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;font-size:13px">
                    <span><?= h($t['nome']) ?></span>
                    <strong><?= $t['ativos'] ?> abertos</strong>
                </div>
                <?php $pct = min(100, $t['ativos'] * 20); ?>
                <div style="background:#e2e8f0;border-radius:99px;height:6px">
                    <div style="width:<?= $pct ?>%;background:<?= $pct > 60 ? 'var(--danger)' : ($pct > 30 ? 'var(--warning)' : 'var(--success)') ?>;height:100%;border-radius:99px"></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted" style="font-size:13px">Nenhum técnico cadastrado.</p>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php
$extraJs = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
const chartDefaults = { responsive: true, plugins: { legend: { position: "bottom" } } };

new Chart(document.getElementById("chartStatus"), {
    type: "doughnut",
    data: {
        labels: ' . json_encode($statusLabels) . ',
        datasets: [{ data: ' . json_encode($statusData) . ', backgroundColor: ' . json_encode($statusColArr) . ', borderWidth: 2 }]
    },
    options: chartDefaults
});

new Chart(document.getElementById("chartPrior"), {
    type: "bar",
    data: {
        labels: ' . json_encode($priorLabels) . ',
        datasets: [{ label: "Chamados", data: ' . json_encode($priorData) . ', backgroundColor: ' . json_encode($priorColArr) . ', borderRadius: 6 }]
    },
    options: { ...chartDefaults, plugins: { legend: { display: false } } }
});

new Chart(document.getElementById("chartMes"), {
    type: "line",
    data: {
        labels: ' . json_encode($mesLabels) . ',
        datasets: [{ label: "Chamados", data: ' . json_encode($mesData) . ', borderColor: "#2563eb", backgroundColor: "rgba(37,99,235,.1)", tension: .4, fill: true, pointRadius: 4 }]
    },
    options: { ...chartDefaults, plugins: { legend: { display: false } } }
});
</script>';
require_once __DIR__ . '/includes/footer.php';
?>
