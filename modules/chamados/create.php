<?php
// modules/chamados/create.php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();

$db       = getDB();
$user     = currentUser();
$descricao     = trim(post('descricao'));
$prioridade    = post('prioridade', 'media');
$equipamento_id = (int)post('equipamento_id') ?: null;
$tecnico_id    = (int)post('tecnico_id') ?: null;

if (!$descricao) {
    setFlash('Descrição é obrigatória.', 'error');
    redirect(APP_URL . '/modules/chamados/index.php');
}

// RN01 — chamados críticos auto-assign ao técnico com menos chamados abertos
if ($prioridade === 'critica' && !$tecnico_id) {
    $r = $db->query("
        SELECT u.id
        FROM usuarios u
        LEFT JOIN chamados c ON u.id = c.tecnico_id AND c.status IN ('aberto','em_andamento')
        WHERE u.tipo = 'tecnico' AND u.ativo = 1
        GROUP BY u.id
        ORDER BY COUNT(c.id) ASC
        LIMIT 1
    ")->fetch();
    if ($r) $tecnico_id = $r['id'];
}

$status = $tecnico_id ? 'em_andamento' : 'aberto';

$stmt = $db->prepare('INSERT INTO chamados (usuario_id, equipamento_id, tecnico_id, descricao, prioridade, status) VALUES (?,?,?,?,?,?)');
$stmt->execute([$user['id'], $equipamento_id, $tecnico_id, $descricao, $prioridade, $status]);

$msg = 'Chamado aberto com sucesso!';
if ($prioridade === 'critica' && $tecnico_id) {
    $msg .= ' Atribuído automaticamente ao técnico com menor carga (RN01).';
}
setFlash($msg, 'success');
redirect(APP_URL . '/modules/chamados/index.php');
