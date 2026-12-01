<?php
require_once __DIR__.'/../../config/functions.php';
requireLogin();
requireRole('admin');
$db=getDB();$id=(int)get('id');
if(!$id)redirect(APP_URL.'/modules/equipamentos/index.php');
$q=$db->prepare('SELECT id,marca,modelo,patrimonio FROM equipamentos WHERE id=?');$q->execute([$id]);$eq=$q->fetch();
if(!$eq){setFlash('Equipamento não encontrado.','danger');redirect(APP_URL.'/modules/equipamentos/index.php');}
$q=$db->prepare("SELECT COUNT(*) FROM chamados WHERE equipamento_id=? AND status NOT IN ('resolvido','fechado')");$q->execute([$id]);
if((int)$q->fetchColumn()>0){setFlash('Não é possível excluir: o equipamento possui chamado(s) aberto(s).','danger');redirect(APP_URL.'/modules/equipamentos/index.php');}
try{
 $db->beginTransaction();
 $db->prepare('DELETE pu FROM pecas_utilizadas pu INNER JOIN manutencoes m ON pu.manutencao_id=m.id INNER JOIN chamados c ON m.chamado_id=c.id WHERE c.equipamento_id=?')->execute([$id]);
 $db->prepare('DELETE m FROM manutencoes m INNER JOIN chamados c ON m.chamado_id=c.id WHERE c.equipamento_id=?')->execute([$id]);
 $db->prepare('DELETE FROM chamados WHERE equipamento_id=?')->execute([$id]);
 $db->prepare('DELETE FROM equipamentos WHERE id=?')->execute([$id]);
 $db->commit();setFlash('Equipamento "'.h($eq['patrimonio']).'" excluído com sucesso.','success');
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();setFlash('Erro ao excluir equipamento: '.$e->getMessage(),'danger');}
redirect(APP_URL.'/modules/equipamentos/index.php');
