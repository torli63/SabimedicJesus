<?php
/**
 * Recibo de salida de insumos (SABIMEDIC JESUS).
 *   recibo_salida.php?id=N                       -> salida ya registrada
 *   recibo_salida.php?borrador=1&tipo=..&product=..&qty=..[&devuelto=..&note=..]
 *                                                -> vista previa ANTES de registrar (no escribe en la BD)
 *   &fmt=pdf            -> PDF en línea      &fmt=pdf&dl=1 -> PDF como descarga
 *   (sin fmt)           -> HTML imprimible para el visor de vista previa
 * Todos los datos se calculan en el servidor a partir de la sesión y la base de datos.
 */
session_start(); require_once __DIR__.'/config/db.php'; require_once __DIR__.'/includes/security.php';
if(empty($_SESSION['uid'])){header('Location: sistema.php');exit;}
$db=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
require_once __DIR__.'/includes/fpdf/fpdf.php';
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function tx($s){return mb_convert_encoding(str_replace(['—','·','–'],['-','-','-'],(string)$s),'ISO-8859-1','UTF-8');}
function fallo($c,$m){http_response_code($c);header('Content-Type: text/html; charset=utf-8');die('<p style="font-family:Arial;padding:20px;color:#a33">'.h($m).'</p>');}
touch_session($db); require_module($db,'operaciones');

$esOp=is_operador($db);
$yoLogin=login_usuario($db);
$suSalida=sucursal_del_usuario($db);
$qCentral=$db->query("SELECT id_sucursal,nombre FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetch();
$central=(int)($qCentral['id_sucursal']??0);$centralNombre=(string)($qCentral['nombre']??'Sucursal principal');
$mapaArea=['Personal de Quirófano'=>'Personal de Quirófano','Personal de Enfermería'=>'Personal de Enfermería','Personal de Emergencia'=>'Personal de Emergencias'];

$d=null;
if(!empty($_GET['borrador'])){
  // ---- Vista previa antes de registrar ----
  $prod=(int)($_GET['product']??0);$qty=(int)($_GET['qty']??0);
  $q=$db->prepare("SELECT categoria,codigo_interno,nombre_comercial FROM insumos WHERE id_producto=? AND estado='Activo'");
  $q->execute([$prod]);$ins=$q->fetch();
  if(!$ins||$qty<1)fallo(400,'Seleccione el insumo y la cantidad para ver la vista previa.');
  if($esOp){
    $tp=trim((string)($_GET['tipo']??''));
    if(!isset($mapaArea[$tp]))fallo(400,'Seleccione el personal a cargo que recibirá la salida.');
    $qa=$db->prepare("SELECT nombre,apellido FROM usuarios WHERE estado='Activo' AND area=? ORDER BY nombre");
    $qa->execute([$mapaArea[$tp]]);$noms=[];foreach($qa->fetchAll() as $x)$noms[]=trim($x['nombre'].' '.$x['apellido']);
    if(!$noms)fallo(400,'No hay personal registrado y activo en esa área.');
    $destino=$tp.' — '.implode(' / ',$noms);$site=$central;
  }else{
    $site=(int)($suSalida['id_sucursal']??0);$destino=(string)($suSalida['nombre']??'');
    if($site<1)fallo(400,'Su usuario no tiene una sucursal asignada.');
  }
  $q=$db->prepare('SELECT stock_actual FROM inventario_sucursal WHERE id_sucursal=? AND id_producto=?');
  $q->execute([$site,$prod]);$st=(int)$q->fetchColumn(); // stock del sitio que despacha
  if($st<$qty)fallo(400,'La cantidad a enviar ('.$qty.') supera la cantidad existente ('.$st.').');
  $dev=$ins['categoria']==='Insumos Reutilizables'?(((int)($_GET['devuelto']??0))?'Devuelto':'No devuelto'):'No aplica';
  $nota=trim((string)($_GET['note']??''));
  $d=['num'=>'Pendiente de registro','fecha'=>date('d/m/Y H:i'),'origen'=>$esOp?$centralNombre:$destino,'destino'=>$destino,
      'categoria'=>$ins['categoria'],'codigo'=>$ins['codigo_interno'],'insumo'=>$ins['nombre_comercial'],'cantidad'=>$qty,
      'enviado'=>(string)($_SESSION['nombre']??'').' — '.descripcion_sacado($yoLogin),'devuelto'=>$dev,'obs'=>$nota!==''?$nota:'—','borrador'=>true];
}else{
  // ---- Salida ya registrada ----
  $id=(int)($_GET['id']??0);
  $sql='SELECT s.*,su.nombre sucursal,i.categoria,i.codigo_interno,i.nombre_comercial,CONCAT(u.nombre," ",u.apellido) enviado_por,u.correo enviado_login
        FROM salidas_inventario s JOIN sucursales su ON su.id_sucursal=s.id_sucursal
        JOIN insumos i ON i.id_producto=s.id_producto JOIN usuarios u ON u.id_usuario=s.id_usuario_envia WHERE s.id_salida=?';
  $params=[$id];
  if(!$esOp){$sql.=' AND s.id_sucursal=?';$params[]=(int)($suSalida['id_sucursal']??0);}
  $q=$db->prepare($sql);$q->execute($params);$s=$q->fetch();
  if(!$s)fallo(404,'No se encontró la salida solicitada o no tiene permiso para verla.');
  $dest=trim((string)($s['destinatario']??''))!==''?$s['destinatario']:$s['sucursal'];
  $d=['num'=>$s['numero_salida'],'fecha'=>date('d/m/Y H:i',strtotime($s['fecha_salida'])),'origen'=>trim((string)($s['destinatario']??''))!==''?$centralNombre:$s['sucursal'],'destino'=>$dest,
      'categoria'=>$s['categoria'],'codigo'=>$s['codigo_interno'],'insumo'=>$s['nombre_comercial'],'cantidad'=>(int)$s['cantidad'],
      'enviado'=>$s['enviado_por'].' — '.descripcion_sacado($s['enviado_login']),
      'devuelto'=>$s['devuelto']===null?'No aplica':((int)$s['devuelto']?'Devuelto':'No devuelto'),'obs'=>$s['observaciones']?:'—','borrador'=>false];
}
$env=explode(' — ',$d['enviado']);$rec=explode(' — ',$d['destino']);
$firmaEnv=['nombre'=>$env[0],'cargo'=>'Entregado por'.(isset($env[1])?' - '.$env[1]:'')];
$firmaRec=['nombre'=>count($rec)>1?implode(' — ',array_slice($rec,1)):'','cargo'=>'Recibido por - '.$rec[0]];
$titulo=$d['borrador']?'Vista previa - Recibo de salida de insumos':'Recibo de salida de insumos';
$reporta=(string)($_SESSION['nombre']??'—').(!empty($_SESSION['area'])?' · '.$_SESSION['area']:'');
$filas=[['Número',$d['num']],['Fecha',$d['fecha']],[$esOp?'Desde (central)':'Desde (sucursal)',$d['origen']],['Destino',$d['destino']],['Categoría',$d['categoria']],
  ['Código interno',$d['codigo']],['Insumo',$d['insumo']],['Cantidad',$d['cantidad']],['Sacado por',$d['enviado']],
  ['Estado del insumo',$d['devuelto']],['Observaciones',$d['obs']]];
$archivo='Recibo_'.preg_replace('/[^A-Za-z0-9_-]/','_',$d['borrador']?'vista_previa':$d['num']).'.pdf';

if(($_GET['fmt']??'')==='pdf'){
  // ================= PDF =================
  class ReciboPDF extends FPDF{
    public $titulo='';public $meta='';
    function Header(){
      $logo=__DIR__.'/assets/img/logo-home.png';
      if(file_exists($logo))$this->Image($logo,15,10,26);
      $this->SetXY(45,11);$this->SetFont('Helvetica','B',20);$this->SetTextColor(15,58,100);
      $this->Cell(150,9,tx('SABIMEDIC JESUS'),0,1,'R');
      $this->SetFont('Helvetica','',9);$this->SetTextColor(35,45,55);
      foreach(['NIT: 01 95747234','TEL: 52-32210  -  CEL: 75573730','ORURO - BOLIVIA'] as $i=>$t){$this->SetXY(45,21+$i*5);$this->Cell(150,5,tx($t),0,1,'R');}
      $y=39;$cols=[[13,43,69],[27,79,114],[91,155,196],[154,169,181]];
      foreach($cols as $i=>$c){$this->SetFillColor($c[0],$c[1],$c[2]);$this->Rect(15+$i*45,$y,45,2,'F');}
      $this->SetY($y+8);
      $this->SetFont('Helvetica','B',15);$this->SetTextColor(51,51,51);$this->Cell(0,8,tx($this->titulo),0,1,'C');
      $this->SetFont('Helvetica','',9);$this->SetTextColor(85,85,85);
      $this->Cell(0,5,tx('Generado: '.date('d/m/Y H:i')),0,1,'C');
      $this->Cell(0,5,tx('Reportado por: '.$this->meta),0,1,'C');
      $this->Ln(5);
    }
    function Footer(){$this->SetY(-14);$this->SetFont('Helvetica','I',8);$this->SetTextColor(120,120,120);$this->Cell(0,6,tx('Clínica SABIMEDIC JESUS - Oruro, Bolivia'),0,0,'C');}
  }
  $pdf=new ReciboPDF('P','mm','A4');$pdf->SetMargins(15,10,15);$pdf->SetAutoPageBreak(true,20);
  $pdf->titulo=$titulo;$pdf->meta=$reporta;$pdf->AddPage();
  foreach($filas as $f){
    $pdf->SetFont('Helvetica','B',10);$pdf->SetFillColor(230,240,244);$pdf->SetTextColor(35,45,55);$pdf->SetDrawColor(200,200,200);
    $x=$pdf->GetX();$y=$pdf->GetY();
    $pdf->SetFont('Helvetica','',10);
    $lineas=max(1,(int)ceil($pdf->GetStringWidth(tx((string)$f[1]))/(120-3)));
    $alto=6*$lineas+2;
    $pdf->SetFont('Helvetica','B',10);
    $pdf->Cell(60,$alto,tx($f[0]),1,0,'L',true);
    $pdf->SetFont('Helvetica','',10);
    $pdf->SetXY($x+60,$y);
    $pdf->MultiCell(120,$alto/$lineas,tx((string)$f[1]),1,'L');
    $pdf->SetY($y+$alto);
  }
  $pdf->Ln(34);
  if($pdf->GetY()>240)$pdf->AddPage();
  $y=$pdf->GetY()+14;$pdf->SetDrawColor(51,51,51);
  foreach([$firmaEnv,$firmaRec] as $i=>$f){
    $x=15+$i*95;$pdf->Line($x+5,$y,$x+80,$y);
    $pdf->SetXY($x,$y+1);$pdf->SetFont('Helvetica','B',10);$pdf->SetTextColor(51,51,51);$pdf->Cell(85,6,tx($f['nombre']),0,2,'C');
    $pdf->SetFont('Helvetica','',9);$pdf->Cell(85,5,tx($f['cargo']),0,0,'C');
  }
  while(ob_get_level())ob_end_clean();
  $pdf->Output(!empty($_GET['dl'])?'D':'I',$archivo);
  exit;
}

// ================= HTML (vista previa imprimible) =================
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="es"><head><meta charset="utf-8"><title><?=h($titulo)?></title>
<style>
body{font-family:Arial,sans-serif;padding:24px;color:#222;max-width:900px;margin:0 auto}
.rb-head{display:flex;align-items:flex-start;gap:14px}.rb-head img{width:92px;height:auto;flex:none}
.rb-datos{flex:1;text-align:right;font-size:13px;line-height:1.4;color:#232d37}
.rb-datos b{display:block;font-size:26px;color:#0f3a64;letter-spacing:.5px;line-height:1.1;margin-bottom:2px}
.rb-barra{display:flex;height:6px;margin:10px 0 18px}.rb-barra i{flex:1}
.rb-barra i:nth-child(1){background:#0d2b45}.rb-barra i:nth-child(2){background:#1b4f72}.rb-barra i:nth-child(3){background:#5b9bc4}.rb-barra i:nth-child(4){background:#9aa9b5}
.rb-titulo{text-align:center;font-size:23px;color:#333;font-weight:600;margin:0 0 6px}
.rb-meta{text-align:center;font-size:13px;color:#555;margin:0 0 2px}
table{border-collapse:collapse;width:100%;margin-top:12px}td,th{border:1px solid #ccc;padding:8px;font-size:13px;text-align:left}th{background:#e6f0f4;width:190px}
.rb-firmas{display:flex;gap:48px;margin-top:84px}.rb-firmas div{flex:1;text-align:center;font-size:12px;color:#333}
.rb-firmas i{display:block;border-top:1px solid #333;margin-bottom:6px}.rb-firmas b{display:block;font-size:13px;min-height:16px}
.acciones{text-align:center;margin-top:24px}.acciones a,.acciones button{font:inherit;padding:8px 14px;margin:0 4px;cursor:pointer}
@media print{.no-print{display:none}}
</style></head><body>
<header class="rb-head"><img src="assets/img/logo-home.png" alt="SABIMEDIC"><div class="rb-datos"><b>SABIMEDIC JESUS</b><div>NIT: 01 95747234</div><div>TEL: 52-32210 &middot; CEL: 75573730</div><div>ORURO - BOLIVIA</div></div></header>
<div class="rb-barra"><i></i><i></i><i></i><i></i></div>
<h1 class="rb-titulo"><?=h($d['borrador']?'Vista previa · Recibo de salida de insumos':'Recibo de salida de insumos')?></h1>
<p class="rb-meta">Generado: <?=h(date('d/m/Y H:i'))?></p><p class="rb-meta">Reportado por: <?=h($reporta)?></p>
<table><?php foreach($filas as $f):?><tr><th><?=h($f[0])?></th><td><?=h($f[1])?></td></tr><?php endforeach?></table>
<div class="rb-firmas"><?php foreach([$firmaEnv,$firmaRec] as $f):?><div><i></i><b><?=h($f['nombre'])?></b><?=h($f['cargo'])?></div><?php endforeach?></div>
<p class="acciones no-print"><button type="button" onclick="window.print()">Imprimir para firmar</button></p>
<script>if(window.parent!==window){var a=document.querySelector('.acciones');if(a)a.style.display='none';}</script>
</body></html>
