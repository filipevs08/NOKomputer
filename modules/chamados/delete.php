<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();
$id = (int)get('id');

if (!$id) {
    setFlash('ID inválido.', 'danger');
    redirect(APP_URL . '/modules/chamados/index.php');
}

$chamado = $db->prepare("SELECT id FROM chamados WHERE id = ?");
$chamado->execute([$id]);
$chamado = $chamado->fetch();

if (!$chamado) {
    setFlash('Chamado não encontrado.', 'danger');
    redirect(APP_URL . '/modules/chamados/index.php');
}

try {
    // Remove peças utilizadas vinculadas às manutenções deste chamado
    $db->prepare("
        DELETE pu FROM pecas_utilizadas pu
        INNER JOIN manutencoes m ON pu.manutencao_id = m.id
        WHERE m.chamado_id = ?
    ")->execute([$id]);

    // Remove manutenções
    $db->prepare("DELETE FROM manutencoes WHERE chamado_id = ?")->execute([$id]);

    // Remove chamado
    $db->prepare("DELETE FROM chamados WHERE id = ?")->execute([$id]);

    setFlash('Chamado ' . '#' . $chamado['id'] . ' excluído com sucesso.', 'success');
} catch (Exception $e) {
    setFlash('Erro ao excluir chamado: ' . $e->getMessage(), 'danger');
}

redirect(APP_URL . '/modules/chamados/index.php');
