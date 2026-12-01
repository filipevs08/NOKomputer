<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();

$filtro_tipo  = get('tipo');
$filtro_ativo = get('ativo');
$pagina       = max(1, (int)get('page'));
$porPagina    = 20;
$offset       = ($pagina - 1) * $porPagina;

$where  = ['1=1'];
$params = [];

if ($filtro_tipo) {
    $where[]  = 'u.tipo = ?';
    $params[] = $filtro_tipo;
}
if ($filtro_ativo !== '') {
    if ($filtro_ativo === '1' || $filtro_ativo === '0') {
        $where[]  = 'u.ativo = ?';
        $params[] = (int)$filtro_ativo;
    }
}

$whereStr = implode(' AND ', $where);

$stmtCount = $db->prepare("SELECT COUNT(*) FROM usuarios u WHERE $whereStr");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();

$stmt = $db->prepare("
    SELECT u.*, s.nome AS setor_nome,
        (SELECT COUNT(*) FROM chamados c WHERE c.usuario_id = u.id) AS total_chamados,
        (SELECT COUNT(*) FROM chamados c WHERE c.tecnico_id = u.id AND c.status IN ('aberto','em_andamento')) AS chamados_ativos
    FROM usuarios u
    LEFT JOIN setores s ON u.setor_id = s.id
    WHERE $whereStr
    ORDER BY u.ativo DESC, u.tipo ASC, u.nome ASC
    LIMIT $porPagina OFFSET $offset
");
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

$pageTitle  = 'Usuários';
$activePage = 'usuarios';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <h2 class="page-subtitle">Gerenciamento de Usuários</h2>
    <a href="<?= APP_URL ?>/modules/usuarios/create.php" class="btn btn-primary">
        <i class="fas fa-user-plus"></i> Novo Usuário
    </a>
</div>

<?= renderFlash() ?>

<!-- Filtros -->
<div class="filter-bar">
    <form method="GET" class="filter-form" id="filterForm">
        <div class="filter-group">
            <label>Perfil</label>
            <select name="tipo" onchange="document.getElementById('filterForm').submit()">
                <option value="">Todos os perfis</option>
                <option value="admin"   <?= $filtro_tipo === 'admin'   ? 'selected' : '' ?>>Admin</option>
                <option value="tecnico" <?= $filtro_tipo === 'tecnico' ? 'selected' : '' ?>>Técnico</option>
                <option value="usuario" <?= $filtro_tipo === 'usuario' ? 'selected' : '' ?>>Usuário</option>
            </select>
        </div>
        <div class="filter-group">
            <label>Status</label>
            <select name="ativo" onchange="document.getElementById('filterForm').submit()">
                <option value="">Todos</option>
                <option value="1" <?= $filtro_ativo === '1' ? 'selected' : '' ?>>Ativos</option>
                <option value="0" <?= $filtro_ativo === '0' ? 'selected' : '' ?>>Inativos</option>
            </select>
        </div>
        <?php if ($filtro_tipo || $filtro_ativo !== ''): ?>
        <a href="?" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Limpar</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <span><i class="fas fa-users"></i> <?= $total ?> usuário(s)</span>
    </div>
    <?php if (empty($usuarios)): ?>
    <div class="empty-state"><i class="fas fa-users"></i><p>Nenhum usuário encontrado.</p></div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Email</th>
                    <th>Perfil</th>
                    <th>Setor</th>
                    <th>Status</th>
                    <th>Chamados</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                <tr style="<?= !$u['ativo'] ? 'opacity:.6;' : '' ?>">
                    <td>
                        <strong><?= h($u['nome']) ?></strong>
                        <?php if ($u['id'] == currentUser()['id']): ?>
                        <span class="badge badge-info" style="font-size:.65rem;">Você</span>
                        <?php endif; ?>
                    </td>
                    <td><?= h($u['email']) ?></td>
                    <td>
                        <?php
                        $badgeTipoMap = ['admin'=>'danger','tecnico'=>'warning','usuario'=>'info'];
                        $cor = $badgeTipoMap[$u['tipo']] ?? 'secondary';
                        ?>
                        <span class="badge badge-<?= $cor ?>">
                            <i class="fas fa-<?= $u['tipo'] === 'admin' ? 'shield-alt' : ($u['tipo'] === 'tecnico' ? 'wrench' : 'user') ?>"></i>
                            <?= ucfirst($u['tipo']) ?>
                        </span>
                    </td>
                    <td><?= h($u['setor_nome'] ?? '—') ?></td>
                    <td>
                        <span class="badge badge-<?= $u['ativo'] ? 'success' : 'secondary' ?>">
                            <?= $u['ativo'] ? 'Ativo' : 'Inativo' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['tipo'] === 'tecnico'): ?>
                        <span class="badge badge-<?= $u['chamados_ativos'] > 5 ? 'danger' : 'info' ?>">
                            <?= $u['chamados_ativos'] ?> aberto(s)
                        </span>
                        <?php else: ?>
                        <small><?= $u['total_chamados'] ?> total</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns">
                            <a href="<?= APP_URL ?>/modules/usuarios/update.php?id=<?= $u['id'] ?>"
                               class="btn btn-sm btn-warning" title="Editar">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if ($u['id'] != currentUser()['id']): ?>
                            <button onclick="confirmDelete('<?= APP_URL ?>/modules/usuarios/delete.php?id=<?= $u['id'] ?>', '<?= h(addslashes($u['nome'])) ?>')"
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
    <?= paginate($total, $pagina, $porPagina, '?' . http_build_query(array_filter(['tipo'=>$filtro_tipo,'ativo'=>$filtro_ativo])) . '&') ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
