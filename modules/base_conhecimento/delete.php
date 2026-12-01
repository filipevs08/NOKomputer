<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();
$id = (int)get('id');

if (!$id) { redirect(APP_URL . '/modules/base_conhecimento/index.php'); }

$artigo = $db->prepare("SELECT id, titulo FROM base_conhecimento WHERE id = ?");
$artigo->execute([$id]);
$artigo = $artigo->fetch();

if (!$artigo) {
    setFlash('Artigo não encontrado.', 'danger');
    redirect(APP_URL . '/modules/base_conhecimento/index.php');
}

$db->prepare("DELETE FROM base_conhecimento WHERE id = ?")->execute([$id]);

setFlash('Artigo "' . h($artigo['titulo']) . '" excluído com sucesso.', 'success');
redirect(APP_URL . '/modules/base_conhecimento/index.php');
