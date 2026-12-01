<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();
$id = (int)get('id');

if (!$id) { redirect(APP_URL . '/modules/pecas/index.php'); }

$peca = $db->prepare("SELECT id, nome FROM pecas WHERE id = ?");
$peca->execute([$id]);
$peca = $peca->fetch();

if (!$peca) {
    setFlash('Peça não encontrada.', 'danger');
    redirect(APP_URL . '/modules/pecas/index.php');
}

try {
    // Verifica se a peça está em manutenções abertas
    $emUso = $db->prepare("
        SELECT COUNT(*) FROM pecas_utilizadas pu
        INNER JOIN manutencoes m ON pu.manutencao_id = m.id
        INNER JOIN chamados c ON m.chamado_id = c.id
        WHERE pu.peca_id = ? AND c.status NOT IN ('resolvido','fechado')
    ");
    $emUso->execute([$id]);
    if ((int)$emUso->fetchColumn() > 0) {
        setFlash('Não é possível excluir: peça em uso em manutenções ativas.', 'danger');
        redirect(APP_URL . '/modules/pecas/index.php');
    }

    // Remove peças_utilizadas históricas (em manutenções concluídas)
    $db->prepare("DELETE FROM pecas_utilizadas WHERE peca_id = ?")->execute([$id]);
    $db->prepare("DELETE FROM pecas WHERE id = ?")->execute([$id]);

    setFlash('Peça "' . h($peca['nome']) . '" excluída com sucesso.', 'success');
} catch (Exception $e) {
    setFlash('Erro ao excluir peça: ' . $e->getMessage(), 'danger');
}

redirect(APP_URL . '/modules/pecas/index.php');
