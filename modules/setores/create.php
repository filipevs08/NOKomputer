<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db   = getDB();
$nome = trim(post('nome'));
$desc = trim(post('descricao'));
$resp = (int)post('responsavel_id') ?: null;

if (!$nome) {
    setFlash('Nome do setor é obrigatório.', 'danger');
    redirect(APP_URL . '/modules/setores/index.php');
}

$db->prepare("INSERT INTO setores (nome, descricao, responsavel_id) VALUES (?, ?, ?)")
   ->execute([$nome, $desc ?: null, $resp]);

setFlash("Setor \"$nome\" criado com sucesso!", 'success');
redirect(APP_URL . '/modules/setores/index.php');
