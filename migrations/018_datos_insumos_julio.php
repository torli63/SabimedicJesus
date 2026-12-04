<?php
/** Carga masiva de insumos e ingresos desde julio 2026 (datos aleatorios de demostracion). */
require_once __DIR__.'/../config/db.php';
$pdo=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
mt_srand(20260701);

$descartables=[
 ['Guantes de nitrilo talla S','Guantes de examen sin polvo'],
 ['Mascarillas quirúrgicas triples','Mascarilla desechable de tres capas'],
 ['Gasas estériles 10x10','Gasa de algodón estéril, 8 capas'],
 ['Vendas de algodón 5 cm','Venda de compresión desechable'],
 ['Jeringas 5 ml','Jeringa desechable con aguja'],
 ['Jeringas 20 ml','Jeringa desechable sin aguja'],
 ['Agujas 21 G','Aguja hipodérmica estéril'],
 ['Sutura de nylon 3-0','Monofilamento no absorbible'],
 ['Sutura de seda 2-0','Hilo de seda estéril con aguja'],
 ['Apósitos adhesivos','Apósito estéril con almohadilla'],
 ['Alcohol etílico 70%','Solución antiséptica de uso tópico'],
 ['Clorhexidina 2%','Antiséptico para preparación de piel'],
 ['Hisopos estériles','Hisopo de algodón con aplicador'],
 ['Respiradores N95','Protección respiratoria desechable'],
 ['Batas desechables','Bata de uso quirúrgico'],
 ['Guantes de látex talla L','Guantes estériles sin polvo'],
 ['Catéteres venosos 18G','Catéter periférico desechable'],
 ['Tubos de succión','Tubo de aspiración de uso único'],
 ['Compressas estériles','Compresa de gasa estéril'],
 ['Cinta adhesiva quirúrgica','Cinta de fijación hipoalergénica']
];
$reutilizables=[
 ['Pinzas hemostáticas','Instrumental de acero inoxidable'],
 ['Tijeras quirúrgicas','Tijera de disección de acero inoxidable'],
 ['Bandejas de acero','Bandeja reusable para instrumental'],
 ['Portaagujas','Portaagujas de acero inoxidable'],
 ['Elevadores de periostio','Elevador de tejido reusable'],
 ['Espéculos vaginales','Espéculo de acero reutilizable'],
 ['Estetoscopios','Estetoscopio de uso clínico'],
 ['Termómetros clínicos','Termómetro digital reutilizable'],
 ['Cubetas de acero','Cubeta para instrumentos'],
 ['Carros de instrumental','Carro de acero para cirugía']
];

$central=(int)$pdo->query("SELECT id_sucursal FROM sucursales WHERE estado='Activa' ORDER BY id_sucursal LIMIT 1")->fetchColumn();
$prov=$pdo->query('SELECT id_proveedor FROM proveedores WHERE estado=\'Activo\'')->fetchAll(PDO::FETCH_COLUMN);
if(!$prov) $prov=[1];
$usu=$pdo->query('SELECT id_usuario FROM usuarios WHERE estado=\'Activo\'')->fetchAll(PDO::FETCH_COLUMN);
if(!$usu) $usu=[1];
$maxDesc=(int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(codigo_interno,6) AS UNSIGNED)),0) FROM insumos WHERE codigo_interno LIKE 'DESC-%'")->fetchColumn();
$maxReut=(int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(codigo_interno,6) AS UNSIGNED)),0) FROM insumos WHERE codigo_interno LIKE 'REUT-%'")->fetchColumn();

$inicio=strtotime('2026-07-01 08:00:00');
$fin=strtotime('2026-11-27 23:59:59');
$ingresos=0;
$pdo->beginTransaction();
try{
 $stmtInsumo=$pdo->prepare('INSERT INTO insumos(categoria,id_sucursal,codigo_interno,nombre_comercial,descripcion_tecnica,fecha_vencimiento,estado) VALUES(?,?,?,?,?,?,?)');
 $stmtIngreso=$pdo->prepare('INSERT INTO ingresos_insumos(numero_ingreso,fecha_ingreso,id_sucursal,id_producto,cantidad,id_proveedor,fecha_vencimiento,id_usuario_registra,observaciones) VALUES(?,?,?,?,?,?,?,?,?)');
 $stmtStock=$pdo->prepare('INSERT INTO inventario_sucursal(id_sucursal,id_producto,stock_actual,stock_minimo) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE stock_actual=stock_actual+VALUES(stock_actual)');
 foreach([['Insumos Descartables',$descartables,&$maxDesc,'DESC-'],['Insumos Reutilizables',$reutilizables,&$maxReut,'REUT-']] as &$grupo){
   $cat=$grupo[0];$lista=$grupo[1];$pref=$grupo[3];
   foreach($lista as $item){
     $max=$pref==='DESC-'?$maxDesc++:$maxReut++;
     $codigo=$pref.str_pad((string)$max,4,'0',STR_PAD_LEFT);
     $venc=mt_rand(0,2)?date('Y-m-d',strtotime('+'.mt_rand(1,14).' months')):null;
     $stmtInsumo->execute([$cat,$central,$codigo,$item[0],$item[1],$venc,'Activo']);
     $id=(int)$pdo->lastInsertId();
     $total=0;
     $veces=mt_rand(2,4);
     for($i=0;$i<$veces;$i++){
       $fecha=date('Y-m-d H:i:s',$inicio+mt_rand(0,$fin-$inicio));
       $cant=mt_rand(10,100);
       $numero='ING-'.date('YmdHis',$inicio+mt_rand(0,$fin-$inicio)).mt_rand(10,99);
       $stmtIngreso->execute([$numero,$fecha,$central,$id,$cant,$prov[array_rand($prov)],$venc,$usu[array_rand($usu)],'Carga desde julio 2026']);
       $stmtStock->execute([$central,$id,$cant]);
       $total+=$cant;$ingresos++;
     }
   }
 }
 $pdo->commit();
 echo "Insumos nuevos: ".(count($descartables)+count($reutilizables))."\n";
 echo "Ingresos nuevos: $ingresos\n";
}catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  echo "ERROR: ".$e->getMessage()."\n";
}
