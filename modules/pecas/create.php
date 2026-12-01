<?php
require_once __DIR__.'/../../config/functions.php';requireLogin();requireRole('admin','tecnico');$db=getDB();$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 $nome=trim(post('nome'));$tipo=post('tipo')?:'outro';$qtd=max(0,(int)post('quantidade'));$min=max(0,(int)post('estoque_minimo'));
 if(!$nome)$errors[]='Nome é obrigatório.';if(!in_array($tipo,['memoria','ssd','hd','fonte','periferico','outro'],true))$errors[]='Tipo inválido.';
 if(!$errors){$db->prepare('INSERT INTO pecas (nome,tipo,quantidade,estoque_minimo) VALUES (?,?,?,?)')->execute([$nome,$tipo,$qtd,$min]);setFlash('Peça cadastrada com sucesso!','success');redirect(APP_URL.'/modules/pecas/index.php');}
}
$pageTitle='Nova Peça';$activePage='pecas';include __DIR__.'/../../includes/header.php';
?>
<div class="page-actions"><h2 class="page-subtitle">Nova Peça</h2><a href="<?=APP_URL?>/modules/pecas/index.php" class="btn btn-secondary">Voltar</a></div><?=renderFlash()?><?php if($errors):?><div class="alert alert-danger"><ul><?php foreach($errors as $e):?><li><?=h($e)?></li><?php endforeach;?></ul></div><?php endif;?>
<div class="card"><div class="card-header">Dados da Peça</div><div class="card-body"><form method="POST"><div class="form-grid form-grid-2">
<div class="form-group"><label class="form-label required">Nome</label><input name="nome" class="form-control" value="<?=h(post('nome'))?>" required></div>
<div class="form-group"><label class="form-label">Tipo</label><select name="tipo" class="form-control"><?php foreach(['memoria'=>'Memória','ssd'=>'SSD','hd'=>'HD','fonte'=>'Fonte','periferico'=>'Periférico','outro'=>'Outro'] as $v=>$l):?><option value="<?=$v?>" <?= (post('tipo')?:'outro')===$v?'selected':''?>><?=$l?></option><?php endforeach;?></select></div>
<div class="form-group"><label class="form-label">Quantidade inicial</label><input type="number" name="quantidade" class="form-control" min="0" value="<?=h(post('quantidade')?:0)?>"></div>
<div class="form-group"><label class="form-label">Estoque mínimo</label><input type="number" name="estoque_minimo" class="form-control" min="0" value="<?=h(post('estoque_minimo')?:2)?>"></div>
</div><div class="form-actions"><a href="<?=APP_URL?>/modules/pecas/index.php" class="btn btn-secondary">Cancelar</a><button class="btn btn-primary">Salvar Peça</button></div></form></div></div><?php include __DIR__.'/../../includes/footer.php';?>
