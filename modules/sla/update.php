<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin');

$db         = getDB();
$prioridade = post('prioridade');
$horas      = (int)post('tempo_maximo_h');
$descricao  = trim(post('descricao'));

$validas = ['critica','alta','media','baixa'];
if (!in_array($prioridade, $validas) || $horas < 1) {
    setFlash('Dados inválidos.', 'danger');
    redirect(APP_URL . '/modules/sla/index.php');
}

// Upsert — atualiza se existe, insere se não existe
$exists = $db->prepare("SELECT id FROM sla WHERE prioridade = ?");
$exists->execute([$prioridade]);

if ($exists->fetch()) {
    $db->prepare("UPDATE sla SET tempo_maximo_h = ?, descricao = ? WHERE prioridade = ?")
       ->execute([$horas, $descricao ?: null, $prioridade]);
} else {
    $db->prepare("INSERT INTO sla (prioridade, tempo_maximo_h, descricao) VALUES (?, ?, ?)")
       ->execute([$prioridade, $horas, $descricao ?: null]);
}

$labels = ['critica'=>'Crítica','alta'=>'Alta','media'=>'Média','baixa'=>'Baixa'];
setFlash("SLA Prioridade {$labels[$prioridade]} atualizado para {$horas}h.", 'success');
redirect(APP_URL . '/modules/sla/index.php');
