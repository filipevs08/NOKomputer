<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();
$id = (int)get('id');

if (!$id) { redirect(APP_URL . '/modules/setores/index.php'); }

$setor = $db->prepare("SELECT id, nome FROM setores WHERE id = ?");
$setor->execute([$id]);
$setor = $setor->fetch();

if (!$setor) {
    setFlash('Setor não encontrado.', 'danger');
    redirect(APP_URL . '/modules/setores/index.php');
}

// Verifica vínculos
$stmtUs = $db->prepare("SELECT COUNT(*) FROM usuarios WHERE setor_id = ?");
$stmtUs->execute([$id]);
if ((int)$stmtUs->fetchColumn() > 0) {
    setFlash('Não é possível excluir: setor possui usuários ativos vinculados.', 'danger');
    redirect(APP_URL . '/modules/setores/index.php');
}

$stmtEq = $db->prepare("SELECT COUNT(*) FROM equipamentos WHERE setor_id = ?");
$stmtEq->execute([$id]);
if ((int)$stmtEq->fetchColumn() > 0) {
    setFlash('Não é possível excluir: setor possui equipamentos vinculados. Remova ou mova-os primeiro.', 'danger');
    redirect(APP_URL . '/modules/setores/index.php');
}

// Remove referência de responsável em outros setores
$db->prepare("UPDATE setores SET responsavel_id = NULL WHERE responsavel_id IN (SELECT id FROM usuarios WHERE setor_id = ?)")
   ->execute([$id]);

$db->prepare("DELETE FROM setores WHERE id = ?")->execute([$id]);

setFlash('Setor "' . h($setor['nome']) . '" excluído com sucesso.', 'success');
redirect(APP_URL . '/modules/setores/index.php');
