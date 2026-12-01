<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();

$db = getDB();

// Filtros
$filtro_setor   = (int)get('setor_id');
$filtro_tipo    = get('tipo');
$filtro_status  = get('status');
$filtro_pred    = get('preditivo');

$pagina    = max(1, (int)get('page'));
$porPagina = 15;
$offset    = ($pagina - 1) * $porPagina;


// ======================================================
// WHERE dinâmico
// ======================================================

$where  = ['1=1'];
$params = [];

if ($filtro_setor) {
    $where[]  = 'e.setor_id = ?';
    $params[] = $filtro_setor;
}

if ($filtro_tipo) {
    $where[]  = 'e.tipo = ?';
    $params[] = $filtro_tipo;
}

if ($filtro_status) {
    $where[]  = 'e.status = ?';
    $params[] = $filtro_status;
}


// ======================================================
// RN05 — Equipamentos preditivos
//
// Mais de 3 manutenções nos últimos 6 meses.
//
// Como manutencoes possui chamado_id e chamados possui
// equipamento_id, precisamos fazer o JOIN.
// ======================================================

$condicaoPreditivo = "
    (
        SELECT COUNT(*)
        FROM manutencoes AS m
        INNER JOIN chamados AS c
            ON c.id = m.chamado_id
        WHERE c.equipamento_id = e.id
          AND m.data_manutencao >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    ) > 3
";

if ($filtro_pred === '1') {
    $where[] = $condicaoPreditivo;
}

$whereStr = implode(' AND ', $where);


// ======================================================
// Total para paginação
// ======================================================

$countSql = "
    SELECT COUNT(*)
    FROM equipamentos AS e
    WHERE $whereStr
";

$stmt = $db->prepare($countSql);
$stmt->execute($params);

$total = (int)$stmt->fetchColumn();


// ======================================================
// Query principal
// ======================================================

$sql = "
    SELECT
        e.*,

        s.nome AS setor_nome,

        ($condicaoPreditivo) AS preditivo,

        -- Chamados ainda abertos
        (
            SELECT COUNT(*)
            FROM chamados AS c
            WHERE c.equipamento_id = e.id
              AND c.status NOT IN ('resolvido', 'fechado')
        ) AS chamados_abertos,

        -- Total de manutenções realizadas
        (
            SELECT COUNT(*)
            FROM manutencoes AS m
            INNER JOIN chamados AS c
                ON c.id = m.chamado_id
            WHERE c.equipamento_id = e.id
        ) AS total_manutencoes

    FROM equipamentos AS e

    LEFT JOIN setores AS s
        ON e.setor_id = s.id

    WHERE $whereStr

    ORDER BY preditivo DESC, e.marca ASC

    LIMIT $porPagina OFFSET $offset
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$equipamentos = $stmt->fetchAll();


// ======================================================
// Total de equipamentos preditivos
// ======================================================

$totalPred = (int)$db->query("
    SELECT COUNT(*)
    FROM equipamentos AS e
    WHERE $condicaoPreditivo
")->fetchColumn();


// ======================================================
// Setores para filtro
// ======================================================

$setores = $db->query("
    SELECT id, nome
    FROM setores
    ORDER BY nome
")->fetchAll();


$pageTitle  = 'Equipamentos';
$activePage = 'equipamentos';

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <h2 class="page-subtitle">Gestão de Equipamentos</h2>
    <?php if (isAdminOrTec()): ?>
    <a href="<?= APP_URL ?>/modules/equipamentos/create.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Novo Equipamento
    </a>
    <?php endif; ?>
</div>

<?= renderFlash() ?>

<?php if ($totalPred > 0): ?>
<div class="alert alert-warning" style="margin-bottom:1rem;">
    <i class="fas fa-exclamation-triangle"></i>
    <strong><?= $totalPred ?> equipamento(s) em alerta preditivo</strong> — mais de 3 manutenções nos últimos 6 meses.
    <?php if (!$filtro_pred): ?>
    <a href="?preditivo=1" style="margin-left:.5rem;text-decoration:underline;">Ver apenas preditivos</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Filtros -->
<div class="filter-bar">
    <form method="GET" class="filter-form" id="filterForm">
        <div class="filter-group">
            <label>Setor</label>
            <select name="setor_id" onchange="document.getElementById('filterForm').submit()">
                <option value="">Todos os setores</option>
                <?php foreach ($setores as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $filtro_setor == $s['id'] ? 'selected' : '' ?>>
                    <?= h($s['nome']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Tipo</label>
            <select name="tipo" onchange="document.getElementById('filterForm').submit()">
                <option value="">Todos os tipos</option>
                <?php foreach (['desktop','notebook','impressora','monitor','outro'] as $t): ?>
                <option value="<?= $t ?>" <?= $filtro_tipo === $t ? 'selected' : '' ?>>
                    <?= ucfirst($t) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Status</label>
            <select name="status" onchange="document.getElementById('filterForm').submit()">
                <option value="">Todos</option>
                <?php foreach (['ativo','manutencao','inativo'] as $st): ?>
                <option value="<?= $st ?>" <?= $filtro_status === $st ? 'selected' : '' ?>>
                    <?= ucfirst($st) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Preditivo</label>
            <select name="preditivo" onchange="document.getElementById('filterForm').submit()">
                <option value="">Todos</option>
                <option value="1" <?= $filtro_pred === '1' ? 'selected' : '' ?>>Somente preditivos</option>
            </select>
        </div>
        <?php if ($filtro_setor || $filtro_tipo || $filtro_status || $filtro_pred): ?>
        <a href="?" class="btn btn-secondary btn-sm">
            <i class="fas fa-times"></i> Limpar
        </a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <span><i class="fas fa-desktop"></i> <?= $total ?> equipamento(s)</span>
    </div>
    <?php if (empty($equipamentos)): ?>
    <div class="empty-state">
        <i class="fas fa-desktop"></i>
        <p>Nenhum equipamento encontrado.</p>
        <?php if (isAdminOrTec()): ?>
        <a href="<?= APP_URL ?>/modules/equipamentos/create.php" class="btn btn-primary">
            Cadastrar primeiro equipamento
        </a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Patrimônio</th>
                    <th>Nome</th>
                    <th>Tipo</th>
                    <th>Setor</th>
                    <th>Status</th>
                    <th>Manutenções</th>
                    <th>Chamados</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($equipamentos as $eq): ?>
                <tr class="<?= $eq['preditivo'] ? 'preditivo' : '' ?>">
                    <td>
                        <code><?= h($eq['patrimonio'] ?: '—') ?></code>
                        <?php if ($eq['preditivo']): ?>
                        <span class="badge badge-warning" title="Alerta Preditivo RN05">
                            <i class="fas fa-exclamation-triangle"></i> Preditivo
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= APP_URL ?>/modules/equipamentos/view.php?id=<?= $eq['id'] ?>">
                            <strong><?= h($eq['marca']) ?></strong>
                        </a>
                        <?php if ($eq['marca'] || $eq['modelo']): ?>
                        <br><small class="text-muted"><?= h($eq['marca']) ?> <?= h($eq['modelo']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= badgeTipo($eq['tipo']) ?></td>
                    <td><?= h($eq['setor_nome'] ?? '—') ?></td>
                    <td><?= badgeStatus($eq['status']) ?></td>
                    <td>
                        <span class="badge <?= $eq['total_manutencoes'] > 3 ? 'badge-warning' : 'badge-info' ?>">
                            <?= $eq['total_manutencoes'] ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($eq['chamados_abertos'] > 0): ?>
                        <span class="badge badge-danger"><?= $eq['chamados_abertos'] ?> aberto(s)</span>
                        <?php else: ?>
                        <span class="badge badge-success">Nenhum</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns">
                            <a href="<?= APP_URL ?>/modules/equipamentos/view.php?id=<?= $eq['id'] ?>"
                               class="btn btn-sm btn-secondary" title="Visualizar">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if (isAdminOrTec()): ?>
                            <a href="<?= APP_URL ?>/modules/equipamentos/update.php?id=<?= $eq['id'] ?>"
                               class="btn btn-sm btn-warning" title="Editar">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (isAdmin()): ?>
                            <button onclick="confirmDelete('<?= APP_URL ?>/modules/equipamentos/delete.php?id=<?= $eq['id'] ?>', '<?= h(addslashes($eq['marca'])) ?>')"
                                    class="btn btn-sm btn-danger" title="Excluir">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= paginate($total, $pagina, $porPagina, '?' . http_build_query(array_filter(['setor_id'=>$filtro_setor,'tipo'=>$filtro_tipo,'status'=>$filtro_status,'preditivo'=>$filtro_pred])) . '&') ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
