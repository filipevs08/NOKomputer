<?php
require_once __DIR__ . '/../../config/functions.php';
requireLogin();
requireRole('admin', 'tecnico');
$db=getDB(); $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $tipo=post('tipo'); $marca=trim(post('marca')); $modelo=trim(post('modelo'));
    $patrimonio=trim(post('patrimonio')); $setor_id=(int)post('setor_id') ?: null; $status=post('status') ?: 'ativo';
    if (!$tipo) $errors[]='Tipo é obrigatório.';
    if (!$patrimonio) $errors[]='Patrimônio é obrigatório.';
    if ($patrimonio) { $q=$db->prepare('SELECT id FROM equipamentos WHERE patrimonio=?'); $q->execute([$patrimonio]); if($q->fetch()) $errors[]='Patrimônio já cadastrado.'; }
    if (!in_array($tipo,['desktop','notebook','impressora','monitor','outro'],true)) $errors[]='Tipo de equipamento inválido.';
    if (!in_array($status,['ativo','manutencao','inativo'],true)) $errors[]='Status inválido.';
    if (!$errors) {
        $db->prepare('INSERT INTO equipamentos (patrimonio,tipo,marca,modelo,setor_id,status) VALUES (?,?,?,?,?,?)')->execute([$patrimonio,$tipo,$marca?:null,$modelo?:null,$setor_id,$status]);
        setFlash('Equipamento cadastrado com sucesso!','success'); redirect(APP_URL.'/modules/equipamentos/index.php');
    }
}
$setores=$db->query('SELECT id,nome FROM setores ORDER BY nome')->fetchAll();
$pageTitle='Novo Equipamento'; $activePage='equipamentos'; include __DIR__.'/../../includes/header.php';
?>
<div class="page-actions"><h2 class="page-subtitle">Novo Equipamento</h2><a href="<?=APP_URL?>/modules/equipamentos/index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Voltar</a></div>
<?=renderFlash()?><?php if($errors): ?><div class="alert alert-danger"><ul><?php foreach($errors as $e): ?><li><?=h($e)?></li><?php endforeach;?></ul></div><?php endif;?>
<div class="card"><div class="card-header"><i class="fas fa-desktop"></i> Dados do Equipamento</div><div class="card-body"><form method="POST"><div class="form-grid form-grid-2">
<div class="form-group"><label class="form-label required">Patrimônio</label><input type="text" name="patrimonio" class="form-control" value="<?=h(post('patrimonio'))?>" required></div>
<div class="form-group"><label class="form-label required">Tipo</label><select name="tipo" class="form-control" required><option value="">Selecione...</option><?php foreach(['desktop'=>'Desktop','notebook'=>'Notebook','impressora'=>'Impressora','monitor'=>'Monitor','outro'=>'Outro'] as $v=>$l): ?><option value="<?=$v?>" <?=post('tipo')===$v?'selected':''?>><?=$l?></option><?php endforeach;?></select></div>
<div class="form-group"><label class="form-label">Marca</label><input type="text" name="marca" class="form-control" value="<?=h(post('marca'))?>"></div>
<div class="form-group"><label class="form-label">Modelo</label><input type="text" name="modelo" class="form-control" value="<?=h(post('modelo'))?>"></div>
<div class="form-group"><label class="form-label">Setor</label><select name="setor_id" class="form-control"><option value="">Sem setor</option><?php foreach($setores as $s): ?><option value="<?=$s['id']?>" <?=post('setor_id')==$s['id']?'selected':''?>><?=h($s['nome'])?></option><?php endforeach;?></select></div>
<div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><?php foreach(['ativo'=>'Ativo','manutencao'=>'Em manutenção','inativo'=>'Inativo'] as $v=>$l): ?><option value="<?=$v?>" <?= (post('status')?:'ativo')===$v?'selected':''?>><?=$l?></option><?php endforeach;?></select></div>
</div><div class="form-actions"><a href="<?=APP_URL?>/modules/equipamentos/index.php" class="btn btn-secondary">Cancelar</a><button class="btn btn-primary"><i class="fas fa-save"></i> Salvar Equipamento</button></div></form></div></div>
<?php include __DIR__.'/../../includes/footer.php'; ?>
