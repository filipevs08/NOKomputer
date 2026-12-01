<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db   = getDB();
$id   = (int)post('id');
$nome = trim(post('nome'));
$desc = trim(post('descricao'));
$resp = (int)post('responsavel_id') ?: null;

if (!$id || !$nome) {
    setFlash('Dados inválidos.', 'danger');
    redirect(APP_URL . '/modules/setores/index.php');
}

$db->prepare("UPDATE setores SET nome = ?, descricao = ?, responsavel_id = ? WHERE id = ?")
   ->execute([$nome, $desc ?: null, $resp, $id]);

setFlash("Setor \"$nome\" atualizado com sucesso!", 'success');
redirect(APP_URL . '/modules/setores/index.php');
