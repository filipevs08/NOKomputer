<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db = getDB();
$id = (int)get('id');

if (!$id) { redirect(APP_URL . '/modules/usuarios/index.php'); }
if ($id === currentUser()['id']) {
    setFlash('Você não pode excluir sua própria conta.', 'danger');
    redirect(APP_URL . '/modules/usuarios/index.php');
}

$usuario = $db->prepare("SELECT id, nome, tipo FROM usuarios WHERE id = ?");
$usuario->execute([$id]);
$usuario = $usuario->fetch();

if (!$usuario) {
    setFlash('Usuário não encontrado.', 'danger');
    redirect(APP_URL . '/modules/usuarios/index.php');
}

// Verifica chamados abertos atribuídos ao técnico
if ($usuario['tipo'] === 'tecnico') {
    $stmt = $db->prepare("SELECT COUNT(*) FROM chamados WHERE tecnico_id = ? AND status IN ('aberto','em_andamento')");
    $stmt->execute([$id]);
    if ((int)$stmt->fetchColumn() > 0) {
        setFlash('Não é possível excluir: técnico possui chamados ativos.', 'danger');
        redirect(APP_URL . '/modules/usuarios/index.php');
    }
}

// O schema mantém referências aos usuários; desativa a conta para preservar integridade referencial.
$db->prepare("UPDATE usuarios SET ativo = 0 WHERE id = ?")->execute([$id]);

setFlash('Usuário "' . h($usuario['nome']) . '" desativado com sucesso.', 'success');
redirect(APP_URL . '/modules/usuarios/index.php');
