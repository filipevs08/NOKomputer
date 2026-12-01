<?php
require_once __DIR__.'/../../config/functions.php'; requireLogin(); requireRole('admin','tecnico');
$db=getDB(); $id=(int)get('id'); $errors=[]; if(!$id) redirect(APP_URL.'/modules/equipamentos/index.php');
$q=$db->prepare('SELECT * FROM equipamentos WHERE id=?'); $q->execute([$id]); $eq=$q->fetch(); if(!$eq){setFlash('Equipamento não encontrado.','danger');redirect(APP_URL.'/modules/equipamentos/index.php');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $tipo=post('tipo');$marca=trim(post('marca'));$modelo=trim(post('modelo'));$patrimonio=trim(post('patrimonio'));$setor_id=(int)post('setor_id')?:null;$status=post('status')?:'ativo';
 if(!$tipo)$errors[]='Tipo é obrigatório.'; if(!$patrimonio)$errors[]='Patrimônio é obrigatório.';
 $q=$db->prepare('SELECT id FROM equipamentos WHERE patrimonio=? AND id!=?');$q->execute([$patrimonio,$id]);if($q->fetch())$errors[]='Patrimônio já cadastrado em outro equipamento.';
 if(!in_array($tipo,['desktop','notebook','impressora','monitor','outro'],true))$errors[]='Tipo inválido.'; if(!in_array($status,['ativo','manutencao','inativo'],true))$errors[]='Status inválido.';
 if(!$errors){$db->prepare('UPDATE equipamentos SET patrimonio=?,tipo=?,marca=?,modelo=?,setor_id=?,status=? WHERE id=?')->execute([$patrimonio,$tipo,$marca?:null,$modelo?:null,$setor_id,$status,$id]);setFlash('Equipamento atualizado com sucesso!','success');redirect(APP_URL.'/modules/equipamentos/view.php?id='.$id);}
 $eq=array_merge($eq,compact('patrimonio','tipo','marca','modelo','setor_id','status'));
}
$setores=$db->query('SELECT id,nome FROM setores ORDER BY nome')->fetchAll();$pageTitle='Editar Equipamento';$activePage='equipamentos';include __DIR__.'/../../includes/header.php';
?>
<div class="page-actions"><h2 class="page-subtitle">Editar: <?=h($eq['patrimonio'])?></h2><a href="<?=APP_URL?>/modules/equipamentos/view.php?id=<?=$id?>" class="btn btn-secondary">Voltar</a></div><?=renderFlash()?><?php if($errors):?><div class="alert alert-danger"><ul><?php foreach($errors as $e):?><li><?=h($e)?></li><?php endforeach;?></ul></div><?php endif;?>
<div class="card"><div class="card-header">Dados do Equipamento</div><div class="card-body"><form method="POST"><div class="form-grid form-grid-2">
<div class="form-group"><label class="form-label required">Patrimônio</label><input name="patrimonio" class="form-control" value="<?=h($eq['patrimonio'])?>" required></div>
<div class="form-group"><label class="form-label required">Tipo</label><select name="tipo" class="form-control"><?php foreach(['desktop'=>'Desktop','notebook'=>'Notebook','impressora'=>'Impressora','monitor'=>'Monitor','outro'=>'Outro'] as $v=>$l):?><option value="<?=$v?>" <?=$eq['tipo']===$v?'selected':''?>><?=$l?></option><?php endforeach;?></select></div>
<div class="form-group"><label class="form-label">Marca</label><input name="marca" class="form-control" value="<?=h($eq['marca'])?>"></div><div class="form-group"><label class="form-label">Modelo</label><input name="modelo" class="form-control" value="<?=h($eq['modelo'])?>"></div>
<div class="form-group"><label class="form-label">Setor</label><select name="setor_id" class="form-control"><option value="">Sem setor</option><?php foreach($setores as $s):?><option value="<?=$s['id']?>" <?=$eq['setor_id']==$s['id']?'selected':''?>><?=h($s['nome'])?></option><?php endforeach;?></select></div>
<div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><?php foreach(['ativo'=>'Ativo','manutencao'=>'Em manutenção','inativo'=>'Inativo'] as $v=>$l):?><option value="<?=$v?>" <?=$eq['status']===$v?'selected':''?>><?=$l?></option><?php endforeach;?></select></div>
</div><div class="form-actions">
    <a href="<?=APP_URL?>/modules/equipamentos/view.php?id=<?=$id?>" class="btn btn-secondary">Cancelar</a><button class="btn btn-primary">Salvar Alterações</button></div></form></div></div><?php include __DIR__.'/../../includes/footer.php';?>
