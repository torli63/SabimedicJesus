/* Encabezado corporativo compartido por los comprobantes imprimibles (recibos).
   Reproduce el diseño: logo a la izquierda, SABIMEDIC JESUS en azul a la derecha,
   datos con viñetas, barra de colores y título centrado con Generado / Reportado por. */
function reciboEsc(s){
  return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function reciboCabecera(titulo,nombre,area,logoUrl){
  var d=new Date(),p=function(n){return String(n).padStart(2,'0');};
  var gen=p(d.getDate())+'/'+p(d.getMonth()+1)+'/'+d.getFullYear()+' '+p(d.getHours())+':'+p(d.getMinutes());
  var who=reciboEsc(nombre||'—')+(area?' &middot; '+reciboEsc(area):'');
  var css='<style>'
   +'body{font-family:Arial,sans-serif;padding:24px;color:#222;max-width:900px;margin:0 auto}'
   +'.rb-head{display:flex;align-items:flex-start;gap:14px}'
   +'.rb-head img{width:92px;height:auto;flex:none}'
   +'.rb-datos{flex:1;text-align:right;font-size:13px;line-height:1.4;color:#232d37}'
   +'.rb-datos b{display:block;font-size:26px;color:#0f3a64;letter-spacing:.5px;line-height:1.1;margin-bottom:2px}'
   +'.rb-linea{display:flex;align-items:center;justify-content:flex-end;gap:7px}'
   +'.rb-ico{width:8px;height:8px;border-radius:50%;display:inline-block;flex:none}'
   +'.rb-barra{display:flex;height:6px;margin:10px 0 18px}.rb-barra i{flex:1}'
   +'.rb-barra i:nth-child(1){background:#0d2b45}.rb-barra i:nth-child(2){background:#1b4f72}'
   +'.rb-barra i:nth-child(3){background:#5b9bc4}.rb-barra i:nth-child(4){background:#9aa9b5}'
   +'.rb-titulo{text-align:center;font-size:23px;color:#333;font-weight:600;margin:0 0 6px}'
   +'.rb-meta{text-align:center;font-size:13px;color:#555;margin:0 0 2px}'
   +'table{border-collapse:collapse;width:100%;margin-top:12px}'
   +'.rb-firmas{display:flex;gap:48px;margin-top:84px}.rb-firmas div{flex:1;text-align:center;font-size:12px;color:#333}'
   +'.rb-firmas i{display:block;border-top:1px solid #333;margin-bottom:6px}.rb-firmas b{display:block;font-size:13px;min-height:16px}'
   +'@media print{.no-print{display:none}}'
   +'td,th{border:1px solid #ccc;padding:8px;font-size:13px;text-align:left}th{background:#e6f0f4;width:190px}'
   +'</style>';
  return css
   +'<header class="rb-head"><img src="'+reciboEsc(logoUrl)+'" alt="SABIMEDIC"><div class="rb-datos"><b>SABIMEDIC JESUS</b>'
   +'<div class="rb-linea"><span class="rb-ico" style="background:#6e7e8e"></span>NIT: 01 95747234</div>'
   +'<div class="rb-linea"><span class="rb-ico" style="background:#5a8caf"></span>TEL: 52-32210 &middot; CEL: 75573730</div>'
   +'<div class="rb-linea"><span class="rb-ico" style="background:#6e7e8e"></span>ORURO - BOLIVIA</div>'
   +'</div></header><div class="rb-barra"><i></i><i></i><i></i><i></i></div>'
   +'<h1 class="rb-titulo">'+reciboEsc(titulo)+'</h1>'
   +'<p class="rb-meta">Generado: '+gen+'</p>'
   +'<p class="rb-meta">Reportado por: '+who+'</p>';
}

/* Bloque de firmas al pie del comprobante: lista de {nombre, cargo}. */
function reciboFirmas(lista){
  return '<div class="rb-firmas">'+(lista||[]).map(function(f){
    return '<div><i></i><b>'+reciboEsc(f.nombre||'')+'</b>'+reciboEsc(f.cargo||'')+'</div>';
  }).join('')+'</div>';
}
