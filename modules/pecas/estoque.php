<?php
/**
 * estoque.php — Entrada manual de peças no estoque (RN03/RN04)
 * Saídas são feitas automaticamente na criação de manutenções.
 */
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin', 'tecnico');

$db     = getDB();
$id     = (int)get('id');
$acao   = get('acao') === 'saida' ? 'saida' : 'entrada';
$errors = [];

if (!$id) { redirect(APP_URL . '/modules/pecas/index.php'); }

$peca = $db->prepare("SELECT * FROM pecas WHERE id = ?");
$peca->execute([$id]);
$peca = $peca->fetch();

if (!$peca) {
    setFlash('Peça não encontrada.', 'danger');
    redirect(APP_URL . '/modules/pecas/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao_post  = post('acao') === 'saida' ? 'saida' : 'entrada';
    $quantidade = (int)post('quantidade');
    $motivo     = trim(post('motivo'));

    if ($quantidade <= 0) $errors[] = 'Quantidade deve ser maior que zero.';

    // RN04 — valida estoque suficiente para saída
    if ($acao_post === 'saida' && $quantidade > $peca['quantidade']) {
        $errors[] = "Estoque insuficiente. Disponível: {$peca['quantidade']} un.";
    }

    if (empty($errors)) {
        if ($acao_post === 'entrada') {
            $db->prepare("UPDATE pecas SET quantidade = quantidade + ? WHERE id = ?")
               ->execute([$quantidade, $id]);
        } else {
            $db->prepare("UPDATE pecas SET quantidade = quantidade - ? WHERE id = ?")
               ->execute([$quantidade, $id]);
        }

        $tipo_msg = $acao_post === 'entrada' ? 'Entrada' : 'Saída';
        setFlash("$tipo_msg de $quantidade un registrada para \"{$peca['nome']}\".", 'success');
        redirect(APP_URL . '/modules/pecas/index.php');
    }
}

$pageTitle  = ($acao === 'entrada' ? 'Entrada de Estoque' : 'Saída de Estoque') . ': ' . $peca['nome'];
$activePage = 'pecas';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-actions">
    <h2 class="page-subtitle">
        <i class="fas fa-<?= $acao === 'entrada' ? 'plus-circle' : 'minus-circle' ?>"></i>
        <?= $acao === 'entrada' ? 'Entrada de Estoque' : 'Saída de Estoque' ?>
    </h2>
    <a href="<?= APP_URL ?>/modules/pecas/index.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Voltar
    </a>
</div>

<?= renderFlash() ?>

<!-- Estoque atual -->
<div class="card" style="margin-bottom:1rem;">
    <div class="card-body" style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;padding:1rem;">
        <div>
            <small class="text-muted">Peça</small>
            <p style="margin:0;font-weight:600;"><?= h($peca['nome']) ?></p>
            <?php if ($peca['id']): ?>
            <small><code><?= h($peca['id']) ?></code></small>
            <?php endif; ?>
        </div>
        <div>
            <small class="text-muted">Estoque Atual</small>
            <?php $baixo = $peca['quantidade'] <= $peca['estoque_minimo']; ?>
            <p style="margin:0;font-size:1.5rem;font-weight:700;color:<?= $baixo ? '#dc3545' : '#198754' ?>">
                <?= $peca['quantidade'] ?> <small><?= 'un' ?></small>
            </p>
            <?php if ($baixo): ?>
            <span class="badge badge-danger">Estoque baixo</span>
            <?php endif; ?>
        </div>
        <div>
            <small class="text-muted">Quantidade Mínima</small>
            <p style="margin:0;font-size:1.2rem;font-weight:600;"><?= $peca['estoque_minimo'] ?> <?= 'un' ?></p>
        </div>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul style="margin:0;padding-left:1.2rem;">
        <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <i class="fas fa-exchange-alt"></i>
        Registrar Movimentação de Estoque
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="form-grid form-grid-2">
                <div class="form-group">
                    <label class="form-label required">Tipo de Movimentação</label>
                    <select name="acao" class="form-control" id="acaoSelect">
                        <option value="entrada" <?= $acao === 'entrada' ? 'selected' : '' ?>>
                            Entrada (recebimento, compra)
                        </option>
                        <option value="saida" <?= $acao === 'saida' ? 'selected' : '' ?>>
                            Saída (descarte, ajuste)
                        </option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required">Quantidade</label>
                    <input type="number" name="quantidade" class="form-control"
                           value="<?= h(post('quantidade') ?: '1') ?>"
                           min="1"
                           <?= $acao === 'saida' ? 'max="' . $peca['quantidade'] . '"' : '' ?>
                           required>
                    <?php if ($acao === 'saida'): ?>
                    <small class="text-muted">Máximo disponível: <?= $peca['quantidade'] ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Motivo / Observação</label>
                <input type="text" name="motivo" class="form-control"
                       value="<?= h(post('motivo')) ?>"
                       placeholder="Ex: Compra NF 123, Ajuste de inventário...">
            </div>
            <div class="form-actions">
                <a href="<?= APP_URL ?>/modules/pecas/index.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-<?= $acao === 'entrada' ? 'success' : 'danger' ?>">
                    <i class="fas fa-<?= $acao === 'entrada' ? 'plus-circle' : 'minus-circle' ?>"></i>
                    Confirmar <?= $acao === 'entrada' ? 'Entrada' : 'Saída' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('acaoSelect').addEventListener('change', function() {
    const url = new URL(window.location.href);
    url.searchParams.set('acao', this.value);
    window.location.href = url.toString();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
