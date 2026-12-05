import { spawn, execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const BASE = 'http://localhost/tecnostock/';
const OUT = process.argv[2];
const MYSQL = '"C:/xampp/mysql/bin/mysql.exe" -u root tecnostock --default-character-set=utf8mb4 -N -e ';
fs.mkdirSync(OUT, { recursive: true });

const sql = q => execSync(MYSQL + JSON.stringify(q)).toString().trim();
const idDe = cod => sql(`SELECT id_producto FROM producto WHERE codigo='${cod}'`);

fs.rmSync(path.join(process.env.TEMP, 'ts-e2e-profile'), { recursive: true, force: true });
setTimeout(() => { console.log('TIMEOUT'); try { execSync('taskkill /T /F /PID ' + edge.pid); } catch {} process.exit(1); }, 240000);
const edge = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', [
  '--headless=new', '--remote-debugging-port=9333', '--window-size=1400,1000', '--hide-scrollbars',
  '--user-data-dir=' + path.join(process.env.TEMP, 'ts-e2e-profile'), '--no-first-run', 'about:blank']);
const sleep = ms => new Promise(r => setTimeout(r, ms));
let targets;
for (let i = 0; i < 40; i++) {
  try { targets = await (await fetch('http://127.0.0.1:9333/json/list')).json(); if (targets.find(t => t.type === 'page')) break; } catch {}
  await sleep(250);
}
const ws = new WebSocket(targets.find(t => t.type === 'page').webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r));
let seq = 0; const pend = new Map(); const listeners = [];
let alertFired = false;
ws.addEventListener('message', ev => {
  const m = JSON.parse(ev.data);
  if (m.id && pend.has(m.id)) { pend.get(m.id)(m); pend.delete(m.id); }
  if (m.method === 'Page.javascriptDialogOpening') {
    if (m.params.type === 'alert') alertFired = true;
    send('Page.handleJavaScriptDialog', { accept: true });
  }
  listeners.forEach(l => l(m));
});
const send = (method, params = {}) => new Promise(r => { const id = ++seq; pend.set(id, r); ws.send(JSON.stringify({ id, method, params })); });
const waitLoad = () => new Promise(r => { const l = m => { if (m.method === 'Page.loadEventFired') { listeners.splice(listeners.indexOf(l), 1); r(); } }; listeners.push(l); });
await send('Page.enable'); await send('Runtime.enable');
await send('Emulation.setDeviceMetricsOverride', { width: 1400, height: 1000, deviceScaleFactor: 1, mobile: false });

const ev = async expr => { const r = await send('Runtime.evaluate', { expression: expr, returnByValue: true, awaitPromise: true }); return r.result?.result?.value; };
const nav = async url => { const w = waitLoad(); await send('Page.navigate', { url: BASE + url }); await w; await sleep(150); };
const act = async js => { const w = waitLoad(); await ev(js); await w; await sleep(150); };
const confirmar = async js => { await ev(js); await sleep(600); await act('document.getElementById("confirmar-ok").click()'); };
const text = () => ev('document.body.innerText');
const url = () => ev('location.href');
const shot = async name => {
  const h = await ev('Math.min(document.documentElement.scrollHeight, 2200)');
  await send('Emulation.setDeviceMetricsOverride', { width: 1400, height: h, deviceScaleFactor: 1, mobile: false });
  const r = await send('Page.captureScreenshot', { format: 'png' });
  fs.writeFileSync(path.join(OUT, name + '.png'), Buffer.from(r.result.data, 'base64'));
  await send('Emulation.setDeviceMetricsOverride', { width: 1400, height: 1000, deviceScaleFactor: 1, mobile: false });
};
const fill = (vals) => Object.entries(vals).map(([k, v]) => `document.querySelector('[name="${k}"]').value=${JSON.stringify(v)};`).join('')
  + `document.querySelectorAll('input,select').forEach(x=>x.dispatchEvent(new Event('input',{bubbles:true}))) ;`;

const results = [];
const check = (id, ok, obtained) => { results.push({ id, ok: !!ok, obtained }); console.log((ok ? 'PASS ' : 'FAIL ') + id + ' - ' + obtained); };

try {
  await nav('productos.php');
  check('CP04', (await url()).endsWith('login.php') && (await text()).includes('Debe iniciar sesión'), 'Redirige a login.php con "Debe iniciar sesión para continuar."');
  await shot('CP04_sin_sesion');

  await act(fill({ correo: 'admin@tecnostock.cl', clave: '123' }) + 'document.querySelector("form button[type=submit]").click()');
  check('CP02', (await text()).includes('Correo o contraseña incorrectos.'), 'Mensaje "Correo o contraseña incorrectos."');
  await shot('CP02_login_incorrecto');

  await act(fill({ correo: 'inactivo@tecnostock.cl', clave: 'password' }) + 'document.querySelector("form button[type=submit]").click()');
  check('CP03', (await text()).includes('desactivado'), 'Mensaje "El usuario se encuentra desactivado..."');

  await act(fill({ correo: 'admin@tecnostock.cl', clave: 'password' }) + 'document.querySelector("form button[type=submit]").click()');
  let t = await text();
  check('CP01', (await url()).endsWith('index.php') && t.includes('Bienvenido/a'), 'Ingresa al Panel con "Bienvenido/a, Encargado de Inventario."');

  check('CP22', ['CAB-002', 'CAR-002', 'PER-002'].every(c => t.includes(c)) && t.includes('3 con stock bajo'),
    'Panel lista CAB-002, CAR-002, PER-002 en rojo; menú muestra "3 con stock bajo"');
  await shot('CP01_CP22_panel_alertas');

  await nav('productos.php');
  check('CP09', (await text()).includes('9 producto(s) encontrado(s)'), '9 productos activos listados');
  await shot('CP09_listado_productos');

  await nav('productos.php?q=hdmi'); const hdmi = await text();
  await nav('productos.php?q=CAR-'); const car = await text();
  check('CP10', hdmi.includes('1 producto(s)') && hdmi.includes('CAB-002') && car.includes('2 producto(s)'), '"hdmi" → 1 (CAB-002); "CAR-" → 2 (CAR-001, CAR-002)');
  await nav('productos.php?q=Audio'); const aud = await text();
  check('CP11', aud.includes('2 producto(s)') && aud.includes('AUD-001') && aud.includes('AUD-002'), '"Audio" → AUD-001 y AUD-002');
  await shot('CP11_busqueda_categoria');
  await nav('productos.php?q=' + encodeURIComponent("' OR 1=1 --")); const inj = await text();
  check('CP26', inj.includes('0 producto(s)') && !inj.includes('SQL'), "Búsqueda ' OR 1=1 -- devuelve 0 resultados, sin error");

  await nav('producto_form.php');
  await act(fill({ codigo: 'cab-010', nombre: 'Cable Lightning 1m', id_categoria: '1', precio: '3990', stock_actual: '20', stock_minimo: '5', descripcion: 'Certificado MFi' }) + 'document.querySelector("#form-producto button[type=submit]").click()');
  t = await text();
  const movIni = sql("SELECT CONCAT(tipo,' ',cantidad,' ',observacion) FROM movimiento m JOIN producto p USING(id_producto) WHERE p.codigo='CAB-010'");
  check('CP05', t.includes('Producto CAB-010 registrado correctamente.') && movIni === 'ENTRADA 20 Stock inicial', 'Registrado (código pasado a mayúsculas); movimiento "' + movIni + '"');
  await shot('CP05_producto_registrado');

  await nav('producto_form.php');
  await act(fill({ codigo: 'CAB-001', nombre: 'Duplicado', id_categoria: '1', precio: '1000', stock_actual: '1', stock_minimo: '1' }) + 'document.querySelector("#form-producto button[type=submit]").click()');
  check('CP06', (await text()).includes('Ya existe un producto con el código CAB-001.'), 'Mensaje "Ya existe un producto con el código CAB-001."');
  await shot('CP06_codigo_repetido');

  await nav('producto_form.php');
  await ev(fill({ codigo: 'TST-002', nombre: 'Prueba precio', id_categoria: '1', precio: '-500', stock_actual: '1', stock_minimo: '1' }) + 'document.querySelector("#form-producto button[type=submit]").click()');
  await sleep(300);
  const invalido = await ev('document.querySelector("#form-producto").classList.contains("was-validated") && !document.getElementById("precio").checkValidity()');
  check('CP07', invalido && (await url()).includes('producto_form.php') && !sql("SELECT COUNT(*) FROM producto WHERE codigo='TST-002'").startsWith('1'),
    'El formulario no se envía; campo precio marcado en rojo');
  await shot('CP07_validacion_cliente_precio');

  await act('document.getElementById("precio").removeAttribute("min"); document.getElementById("form-producto").submit()');
  check('CP08', (await text()).includes('El precio debe ser un número entero mayor o igual a 0.'), 'Servidor rechaza: "El precio debe ser un número entero mayor o igual a 0."');
  await shot('CP08_validacion_servidor_precio');

  await nav('producto_form.php?id=' + idDe('AUD-002'));
  await act(fill({ precio: '22990', descripcion: 'Resistente al agua IPX7', id_categoria: '3' }) + 'document.querySelector("#form-producto button[type=submit]").click()');
  check('CP12', (await text()).includes('actualizado correctamente') && sql("SELECT CONCAT(precio,'|',descripcion) FROM producto WHERE codigo='AUD-002'") === '22990|Resistente al agua IPX7',
    'AUD-002 actualizado: precio $22.990 y nueva descripción');

  await nav('producto_form.php?id=' + idDe('CAB-001'));
  await ev(fill({ stock_actual: '33' })); await sleep(200);
  const motivoVisible = await ev('!document.getElementById("bloque-motivo").classList.contains("d-none")');
  await ev(fill({ motivo_ajuste: 'conteo físico' }));
  await shot('CP13_ajuste_stock_form');
  await act('document.querySelector("#form-producto button[type=submit]").click()');
  const aj = sql("SELECT CONCAT(tipo,' ',cantidad,' ',stock_anterior,'->',stock_resultante,' ',observacion) FROM movimiento m JOIN producto p USING(id_producto) WHERE p.codigo='CAB-001' ORDER BY id_movimiento DESC LIMIT 1");
  check('CP13', motivoVisible && aj === 'AJUSTE 2 35->33 Ajuste manual: conteo físico', 'Aparece campo "motivo"; movimiento "' + aj + '"');

  await nav('movimientos.php?producto=' + idDe('CAB-002'));
  await ev(fill({ cantidad: '10', observacion: 'Compra a proveedor' }));
  await sleep(200); await shot('CP17_entrada_form');
  await act('document.querySelector("#form-movimiento button[type=submit]").click()');
  t = await text();
  check('CP17', t.includes('Stock: 4 → 14') && sql("SELECT stock_actual FROM producto WHERE codigo='CAB-002'") === '14' && !sql('SELECT codigo FROM v_productos_bajo_stock').includes('CAB-002'),
    'Stock de CAB-002 pasa de 4 a 14 y sale de las alertas');
  await shot('CP17_entrada_registrada');

  await nav('movimientos.php?producto=' + idDe('AUD-001'));
  await act(fill({ cantidad: '3', observacion: 'Venta boleta 1050' }) + 'document.getElementById("tipo-salida").click(); document.querySelector("#form-movimiento button[type=submit]").click()');
  check('CP18', (await text()).includes('Stock: 18 → 15'), 'Stock de AUD-001 pasa de 18 a 15');

  await nav('movimientos.php?producto=' + idDe('PER-002'));
  await ev('document.getElementById("tipo-salida").click();' + fill({ cantidad: '5' }) + 'document.querySelector("#form-movimiento button[type=submit]").click()');
  await sleep(300);
  const msg19 = await ev('document.getElementById("cantidad").validationMessage');
  check('CP19', msg19 === 'Stock insuficiente: solo hay 1 unidad(es).' && (await url()).includes('movimientos.php?producto'), 'No se envía; mensaje "' + msg19 + '"');
  await shot('CP19_salida_insuficiente_cliente');

  await act('document.getElementById("form-movimiento").submit()');
  check('CP20', (await text()).includes('Stock insuficiente: PER-002 tiene 1 unidad(es) y se intentó sacar 5.') && sql("SELECT stock_actual FROM producto WHERE codigo='PER-002'") === '1',
    'Servidor rechaza "Stock insuficiente: PER-002 tiene 1 unidad(es)..."; stock sigue en 1');
  await shot('CP20_salida_insuficiente_servidor');

  await nav('movimientos.php?producto=' + idDe('PER-002'));
  await act(fill({ cantidad: '0' }) + 'document.getElementById("form-movimiento").submit()');
  const c0 = (await text()).includes('La cantidad debe ser un número entero mayor que 0.');
  await nav('movimientos.php?producto=' + idDe('PER-002'));
  await act(fill({ cantidad: '-2' }) + 'document.getElementById("form-movimiento").submit()');
  const cneg = (await text()).includes('La cantidad debe ser un número entero mayor que 0.');
  const sinUsuario = sql('SELECT COUNT(*) FROM movimiento WHERE id_usuario IS NULL OR fecha_hora IS NULL');
  check('CP21', c0 && cneg && sinUsuario === '0', 'Cantidad 0 y -2 rechazadas; todos los movimientos tienen fecha y usuario');

  await nav('movimientos.php?producto=' + idDe('PER-001'));
  await act(fill({ cantidad: '1' }) + 'document.getElementById("tipo-salida").click(); document.querySelector("#form-movimiento button[type=submit]").click()');
  t = await text();
  check('CP23', t.includes('Alerta: PER-001 quedó bajo su stock mínimo (5).'), 'Aviso "Alerta: PER-001 quedó bajo su stock mínimo (5)."');
  await shot('CP23_alerta_bajo_minimo_y_historial');

  await nav('productos.php?q=ALM-001');
  await confirmar('document.querySelector("button[value=desactivar]").click()');
  check('CP14', (await text()).includes('Producto ALM-001 desactivado') && sql("SELECT estado FROM producto WHERE codigo='ALM-001'") === '0' && sql("SELECT COUNT(*) FROM movimiento m JOIN producto p USING(id_producto) WHERE codigo='ALM-001'") === '1',
    'ALM-001 queda inactivo; su historial se conserva');
  await shot('CP14_producto_desactivado');

  await nav('productos.php?q=CAB-001');
  const botonEliminar = await ev('!!document.querySelector("button[value=eliminar]")');
  await act(`(()=>{const f=document.querySelector('form[action="producto_estado.php"]');const i=document.createElement('input');i.type='hidden';i.name='accion';i.value='eliminar';f.appendChild(i);f.submit();})()`);
  check('CP15', !botonEliminar && (await text()).includes('tiene movimientos registrados: no puede eliminarse, solo desactivarse') && idDe('CAB-001') !== '',
    'Sin botón eliminar; POST forzado responde "...no puede eliminarse, solo desactivarse."');
  await shot('CP15_no_elimina_con_movimientos');

  await nav('producto_form.php');
  await act(fill({ codigo: 'TST-001', nombre: 'Producto de prueba', id_categoria: '1', precio: '100', stock_actual: '0', stock_minimo: '0' }) + 'document.querySelector("#form-producto button[type=submit]").click()');
  await nav('productos.php?q=TST-001');
  await confirmar('document.querySelector("button[value=eliminar]").click()');
  check('CP16', (await text()).includes('Producto TST-001 eliminado.') && idDe('TST-001') === '', 'TST-001 (sin movimientos) eliminado');

  await nav('categorias.php');
  await act(fill({ nombre: 'Gaming', descripcion: 'Accesorios gamer' }) + 'document.querySelector("form.needs-validation button[type=submit]").click()');
  await nav('producto_form.php');
  check('CP24', (await text()).includes('Gaming') || (await ev('[...document.querySelectorAll("#id_categoria option")].some(o=>o.text.trim()==="Gaming")')), 'Categoría "Gaming" creada y disponible en el formulario de productos');

  await nav('categorias.php');
  await confirmar(`[...document.querySelectorAll('tr')].find(r=>r.innerText.startsWith('Cables')).querySelector('button[value=desactivar]').click()`);
  check('CP25', (await text()).includes('No se puede desactivar: la categoría tiene 3 producto(s) activo(s)'), 'Mensaje "No se puede desactivar: la categoría tiene 3 producto(s) activo(s)..."');
  await shot('CP25_categoria_con_productos');

  await nav('producto_form.php');
  await act(fill({ codigo: 'XSS-001', nombre: '<script>alert(1)</script>', id_categoria: '1', precio: '100', stock_actual: '0', stock_minimo: '0' }) + 'document.querySelector("#form-producto button[type=submit]").click()');
  await nav('productos.php?q=XSS'); await sleep(300);
  check('CP27', !alertFired && (await text()).includes('<script>alert(1)</script>'), 'El nombre se muestra como texto; no se ejecuta el script');
  await shot('CP27_xss_escapado');
  await nav('productos.php?q=XSS-001');
  await confirmar('document.querySelector("button[value=eliminar]").click()');

  await nav('index.php'); await shot('panel_final');
  await nav('productos.php?bajo=1'); await shot('productos_filtro_stock_bajo');
  await nav('producto_form.php?id=' + idDe('CAB-002')); await shot('producto_editar');
} catch (e) { console.error('ERROR', e); }

fs.writeFileSync(path.join(OUT, 'resultados.json'), JSON.stringify(results, null, 1));
console.log(`\n${results.filter(r => r.ok).length}/${results.length} PASS`);
ws.close(); try { execSync('taskkill /T /F /PID ' + edge.pid); } catch {} process.exit(0);
