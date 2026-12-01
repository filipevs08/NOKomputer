<?php
// modules/chamados/update_status.php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin', 'tecnico');

$db   = getDB();
$user = currentUser();
$id   = (int)post('id');
$status = post('status');

$statusesValidos = ['aberto', 'em_andamento', 'resolvido', 'fechado'];
if (!$id || !in_array($status, $statusesValidos, true)) {
    setFlash('Dados inválidos para atualização do chamado.', 'error');
    redirect(APP_URL . '/modules/chamados/index.php');
}

$stmt = $db->prepare('SELECT id, tecnico_id FROM chamados WHERE id = ?');
$stmt->execute([$id]);
$chamado = $stmt->fetch();

if (!$chamado) {
    setFlash('Chamado não encontrado.', 'error');
    redirect(APP_URL . '/modules/chamados/index.php');
}

// Administradores podem atualizar qualquer chamado.
// Técnicos só podem atualizar chamados próprios ou ainda sem responsável.
if (!isAdmin()) {
    $ehDono = $chamado['tecnico_id'] !== null
        && (int)$chamado['tecnico_id'] === (int)$user['id'];
    $estaSemTecnico = $chamado['tecnico_id'] === null;

    if (!$ehDono && !$estaSemTecnico) {
        setFlash('Você não tem permissão para modificar este chamado.', 'error');
        redirect(APP_URL . '/modules/chamados/index.php');
    }

    // Ao assumir um chamado sem técnico, o técnico logado passa a ser o responsável.
    // Um técnico não pode transferir um chamado para outro técnico.
    $tecnico_id = (int)$user['id'];
} else {
    $tecnico_id = (int)post('tecnico_id') ?: null;
}

$dataFecho = in_array($status, ['resolvido', 'fechado'], true)
    ? ', data_fechamento = NOW()'
    : ', data_fechamento = NULL';

$stmt = $db->prepare("UPDATE chamados SET status = ?, tecnico_id = ? $dataFecho WHERE id = ?");
$stmt->execute([$status, $tecnico_id, $id]);

setFlash('Status do chamado #' . $id . ' atualizado.', 'success');
redirect(APP_URL . '/modules/chamados/index.php');
