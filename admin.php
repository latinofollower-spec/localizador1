<?php
session_start();
require_once 'config_veripagos.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$errorLogin = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_admin'])) {
    $u = $_POST['usuario'] ?? '';
    $p = $_POST['clave'] ?? '';
    if ($u === ADMIN_USER && $p === ADMIN_PASS) {
        $_SESSION['leo_admin_logged'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $errorLogin = 'Usuario o contraseña incorrectos.';
    }
}

if (empty($_SESSION['leo_admin_logged'])):
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Login | LEO SERVICE</title>
  <style>
    body { background: #07090f; color: #fff; font-family: 'Segoe UI', sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
    .login-box { background: #111624; border: 1px solid #1f2937; padding: 2.2rem; border-radius: 14px; width: 100%; max-width: 380px; text-align: center; }
    .login-box img { width: 70px; height: 70px; border-radius: 50%; object-fit: cover; margin-bottom: 0.8rem; border: 2px solid #00f2fe; }
    h2 { margin: 0 0 1.2rem; font-size: 1.35rem; }
    input { width: 100%; padding: 0.8rem; margin-bottom: 1rem; background: #090d16; border: 1px solid #374151; border-radius: 8px; color: #fff; box-sizing: border-box; }
    button { width: 100%; padding: 0.85rem; background: linear-gradient(90deg, #00f2fe, #4facfe); border: none; border-radius: 8px; font-weight: 800; color: #050811; cursor: pointer; }
    .err { color: #f87171; font-size: 0.85rem; margin-bottom: 1rem; }
  </style>
</head>
<body>
  <form class="login-box" method="POST">
    <img src="logo.jpg" alt="Leo Service" />
    <h2>Panel Admin • LEO SERVICE</h2>
    <?php if ($errorLogin): ?><div class="err"><?= htmlspecialchars($errorLogin) ?></div><?php endif; ?>
    <input type="text" name="usuario" placeholder="Usuario administrador" required />
    <input type="password" name="clave" placeholder="Contraseña" required />
    <button type="submit" name="login_admin">Ingresar al Panel</button>
  </form>
</body>
</html>
<?php
exit;
endif;

$db = cargarDB();
$mensajeAlerta = '';
$tabActiva = $_GET['tab'] ?? 'pedidos';

// Helper seguro para subir imagen de logo de red social
function subirLogoRed($fileInput) {
    if (!isset($fileInput) || $fileInput['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($fileInput['size'] > 3 * 1024 * 1024) { // Máximo 3MB
        return null;
    }
    $ext = strtolower(pathinfo($fileInput['name'], PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $permitidas, true)) {
        return null;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $fileInput['tmp_name']);
    finfo_close($finfo);
    $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $mimesPermitidos, true)) {
        return null;
    }
    $nombreFinal = 'red_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($fileInput['tmp_name'], UPLOAD_DIR . $nombreFinal)) {
        return 'uploads/' . $nombreFinal;
    }
    return null;
}

// 1. Agregar Nueva Red Social con Logo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_red'])) {
    $tabActiva = 'redes';
    $nombreRed = trim($_POST['nombre_red'] ?? '');
    $colorRed  = trim($_POST['color_red'] ?? '#00f2fe');
    $iconoRed  = trim($_POST['icono_red'] ?? '★');

    if ($nombreRed !== '') {
        $slug = preg_replace('/[^a-z0-9_]/', '', strtolower(str_replace(' ', '_', $nombreRed))) . '_' . rand(10, 99);
        $rutaLogo = subirLogoRed($_FILES['logo_red'] ?? null);

        $db['config']['redes'][] = [
            'id'     => $slug,
            'nombre' => $nombreRed,
            'color'  => $colorRed,
            'logo'   => $rutaLogo ?: '',
            'icono'  => $iconoRed ?: '★'
        ];
        guardarDB($db);
        $mensajeAlerta = "Red social \"$nombreRed\" agregada correctamente.";
    }
}

// 2. Actualizar Logo/Color de Red Existente o Eliminar Red
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_red'])) {
    $tabActiva = 'redes';
    $redId = $_POST['red_id'] ?? '';
    foreach ($db['config']['redes'] as &$r) {
        if ($r['id'] === $redId) {
            $r['nombre'] = trim($_POST['nombre_red'] ?? $r['nombre']);
            $r['color']  = trim($_POST['color_red'] ?? $r['color']);
            $nuevoLogo = subirLogoRed($_FILES['logo_red'] ?? null);
            if ($nuevoLogo) {
                $r['logo'] = $nuevoLogo;
            }
            break;
        }
    }
    guardarDB($db);
    $mensajeAlerta = 'Red social actualizada.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_red'])) {
    $tabActiva = 'redes';
    $redId = $_POST['red_id'] ?? '';
    $db['config']['redes'] = array_values(array_filter($db['config']['redes'], function($r) use ($redId) {
        return $r['id'] !== $redId;
    }));
    // También eliminar servicios asociados a esa red
    $db['config']['catalogo'] = array_values(array_filter($db['config']['catalogo'], function($s) use ($redId) {
        return $s['red_id'] !== $redId;
    }));
    guardarDB($db);
    $mensajeAlerta = 'Red social y sus servicios asociados fueron eliminados.';
}

// 3. Agregar Nuevo Servicio al Catálogo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_servicio'])) {
    $tabActiva = 'config';
    $redId      = trim($_POST['red_id'] ?? '');
    $servicio   = trim($_POST['servicio'] ?? '');
    $categoria  = trim($_POST['categoria'] ?? 'Sin Refill (Estándar)');
    $usd1000    = floatval($_POST['usd_1000'] ?? 0);
    $serviceId  = intval($_POST['service_id'] ?? 0);
    $cantidades = trim($_POST['cantidades'] ?? '100, 200, 300, 500, 1000, 2000, 3000, 5000');

    if ($redId !== '' && $servicio !== '' && $usd1000 > 0) {
        $db['config']['catalogo'][] = [
            'id'         => 'srv_' . uniqid(),
            'red_id'     => $redId,
            'servicio'   => $servicio,
            'categoria'  => $categoria,
            'usd_1000'   => $usd1000,
            'service_id' => $serviceId,
            'cantidades' => $cantidades
        ];
        guardarDB($db);
        $mensajeAlerta = "Nuevo servicio \"$servicio ($categoria)\" agregado correctamente.";
    }
}

// 4. Guardar Configuración General (Tipo de Cambio, Margen Fijo o %, API Key y Edición Masiva de Servicios)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_config'])) {
    $tabActiva = 'config';
    $db['config']['tipo_cambio_bob'] = floatval($_POST['tipo_cambio_bob']);
    $db['config']['tipo_margen']     = ($_POST['tipo_margen'] === 'porcentaje') ? 'porcentaje' : 'fijo';
    $db['config']['valor_margen']    = floatval($_POST['valor_margen']);
    $db['config']['smm_api_key']     = trim($_POST['smm_api_key']);

    if (isset($_POST['items']) && is_array($_POST['items'])) {
        $nuevoCatalogo = [];
        foreach ($db['config']['catalogo'] as $srv) {
            $id = $srv['id'];
            if (isset($_POST['items'][$id]['eliminar'])) {
                continue; // Omitir si marcó eliminar
            }
            if (isset($_POST['items'][$id])) {
                $srv['servicio']   = trim($_POST['items'][$id]['servicio']);
                $srv['categoria']  = trim($_POST['items'][$id]['categoria']);
                $srv['usd_1000']   = floatval($_POST['items'][$id]['usd_1000']);
                $srv['service_id'] = intval($_POST['items'][$id]['service_id']);
                $srv['cantidades'] = trim($_POST['items'][$id]['cantidades']);
            }
            $nuevoCatalogo[] = $srv;
        }
        $db['config']['catalogo'] = $nuevoCatalogo;
    }

    guardarDB($db);
    $mensajeAlerta = 'Precios, regla de ganancia y catálogo guardados correctamente.';
}

// 5. Reenviar Orden Manualmente a LatinoFollower
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reenviar_orden'])) {
    $tabActiva = 'pedidos';
    $ordenTarget = $_POST['orden_id'] ?? '';
    foreach ($db['pedidos'] as &$p) {
        if ($p['orden_id'] === $ordenTarget) {
            $resp = enviarOrdenLatinoFollower($p['service_id'], $p['enlace'], $p['cantidad']);
            if ($resp['ok']) {
                $p['estado_smm']   = 'Enviado a LatinoFollower';
                $p['smm_order_id'] = $resp['order_id'];
                $p['smm_error']    = null;
                $mensajeAlerta = "Orden #{$ordenTarget} enviada con éxito. ID LatinoFollower: #{$resp['order_id']}";
            } else {
                $p['estado_smm'] = 'Error al enviar SMM';
                $p['smm_error']  = $resp['error'];
                $mensajeAlerta = "Error al reenviar #{$ordenTarget}: {$resp['error']}";
            }
            guardarDB($db);
            break;
        }
    }
}

function obtenerSaldoLatinoFollower($apiUrl, $apiKey) {
    if (empty($apiKey)) return 'Sin API Key';
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['key' => $apiKey, 'action' => 'balance']));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return isset($res['balance']) ? '$' . $res['balance'] . ' ' . ($res['currency'] ?? 'USD') : 'No disponible';
}

$saldoSmm = obtenerSaldoLatinoFollower($db['config']['smm_api_url'], $db['config']['smm_api_key']);

$totalCobradoBob  = 0;
$totalCostoBob    = 0;
$totalGananciaBob = 0;
$pedidosPagados   = 0;

foreach ($db['pedidos'] as $ped) {
    if ($ped['estado_pago'] === 'Pagado') {
        $pedidosPagados++;
        $totalCobradoBob  += floatval($ped['precio_bob']);
        $totalCostoBob    += floatval($ped['costo_bob']);
        $totalGananciaBob += floatval($ped['ganancia_bob']);
    }
}

// Mapa rápido de nombres de red
$mapaRedes = [];
foreach ($db['config']['redes'] as $r) {
    $mapaRedes[$r['id']] = $r['nombre'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel Administrador | LEO SERVICE</title>
  <style>
    :root { --bg: #07090f; --card: #111624; --border: #1f2937; --accent: #00f2fe; --green: #10b981; --red: #ef4444; --text: #f9fafb; --muted: #9ca3af; }
    * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
    body { background: var(--bg); color: var(--text); margin: 0; padding: 0 4% 4rem; }
    header { display: flex; justify-content: space-between; align-items: center; padding: 1.2rem 0; border-bottom: 1px solid var(--border); margin-bottom: 1.8rem; flex-wrap: wrap; gap: 1rem; }
    .brand { display: flex; align-items: center; gap: 0.8rem; }
    .brand img { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent); }
    .btn-logout { background: rgba(239,68,68,0.15); color: #fca5a5; border: 1px solid rgba(239,68,68,0.4); padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; }
    .alert { background: rgba(16,185,129,0.15); border: 1px solid var(--green); color: #6ee7b7; padding: 0.9rem 1.2rem; border-radius: 10px; margin-bottom: 1.5rem; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.1rem; margin-bottom: 2rem; }
    .stat-card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.2rem; }
    .stat-card span { color: var(--muted); font-size: 0.82rem; display: block; margin-bottom: 0.3rem; }
    .stat-card strong { font-size: 1.55rem; color: var(--accent); }
    .stat-card.profit strong { color: var(--green); }
    .tabs { display: flex; gap: 0.6rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
    .tab-btn { background: var(--card); border: 1px solid var(--border); color: var(--muted); padding: 0.7rem 1.1rem; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 0.88rem; }
    .tab-btn.active { border-color: var(--accent); color: #fff; background: rgba(0,242,254,0.12); }
    .section-panel { display: none; background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 1.5rem; overflow-x: auto; }
    .section-panel.active { display: block; }
    table { width: 100%; border-collapse: collapse; font-size: 0.85rem; min-width: 820px; }
    th, td { text-align: left; padding: 0.75rem; border-bottom: 1px solid var(--border); vertical-align: middle; }
    th { color: var(--muted); font-weight: 700; background: rgba(0,0,0,0.25); }
    .badge { padding: 0.2rem 0.55rem; border-radius: 5px; font-size: 0.76rem; font-weight: 700; }
    .b-ok { background: rgba(16,185,129,0.18); color: #34d399; }
    .b-pend { background: rgba(245,158,11,0.18); color: #fbbf24; }
    .b-err { background: rgba(239,68,68,0.18); color: #f87171; }
    input[type="text"], input[type="number"], select { background: #090d16; border: 1px solid #374151; color: #fff; padding: 0.55rem 0.75rem; border-radius: 6px; width: 100%; font-size: 0.88rem; }
    input[type="color"] { background: #090d16; border: 1px solid #374151; height: 38px; width: 60px; border-radius: 6px; cursor: pointer; }
    input[type="file"] { color: var(--muted); font-size: 0.8rem; }
    .box-form { background: rgba(0,0,0,0.25); border: 1px solid var(--border); border-radius: 12px; padding: 1.3rem; margin-bottom: 1.8rem; }
    .grid-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: end; }
    .btn-save { background: linear-gradient(90deg, #00f2fe, #4facfe); color: #050811; border: none; padding: 0.8rem 1.5rem; border-radius: 8px; font-weight: 800; cursor: pointer; font-size: 0.9rem; }
    .btn-retry { background: #2563eb; color: #fff; border: none; padding: 0.45rem 0.8rem; border-radius: 6px; cursor: pointer; font-size: 0.78rem; font-weight: 600; }
    .btn-del { background: rgba(239,68,68,0.18); color: #fca5a5; border: 1px solid rgba(239,68,68,0.4); padding: 0.45rem 0.8rem; border-radius: 6px; cursor: pointer; font-size: 0.78rem; font-weight: 600; }
    .net-thumb { width: 34px; height: 34px; border-radius: 8px; object-fit: cover; border: 1px solid rgba(255,255,255,0.2); vertical-align: middle; }
  </style>
</head>
<body>

<header>
  <div class="brand">
    <img src="logo.jpg" alt="Leo Service" />
    <div>
      <strong style="font-size: 1.15rem;">LEO SERVICE — Panel Administrador</strong><br />
      <small style="color: var(--muted);">Gestión de Redes, Servicios, Ganancias y Automatización SMM</small>
    </div>
  </div>
  <div style="display:flex; gap:0.8rem; align-items:center;">
    <a href="index.html" target="_blank" style="color: var(--accent); font-size: 0.88rem; text-decoration: none;">Ver Tienda ↗</a>
    <a href="?logout=1" class="btn-logout">Cerrar Sesión</a>
  </div>
</header>

<?php if ($mensajeAlerta): ?>
  <div class="alert"><?= htmlspecialchars($mensajeAlerta) ?></div>
<?php endif; ?>

<div class="stats-grid">
  <div class="stat-card">
    <span>Saldo en LatinoFollower</span>
    <strong><?= htmlspecialchars($saldoSmm) ?></strong>
  </div>
  <div class="stat-card">
    <span>Total Cobrado QR (Pagados)</span>
    <strong><?= number_format($totalCobradoBob, 2) ?> Bs.</strong>
  </div>
  <div class="stat-card">
    <span>Costo Proveedor (SMM)</span>
    <strong><?= number_format($totalCostoBob, 2) ?> Bs.</strong>
  </div>
  <div class="stat-card profit">
    <span>Ganancia Neta</span>
    <strong><?= number_format($totalGananciaBob, 2) ?> Bs.</strong>
  </div>
  <div class="stat-card">
    <span>Pedidos Pagados / Usuarios</span>
    <strong><?= $pedidosPagados ?> / <?= count($db['usuarios']) ?></strong>
  </div>
</div>

<div class="tabs">
  <button class="tab-btn <?= $tabActiva === 'pedidos' ? 'active' : '' ?>" onclick="verTab('pedidos', this)">📦 Pedidos (<?= count($db['pedidos']) ?>)</button>
  <button class="tab-btn <?= $tabActiva === 'redes' ? 'active' : '' ?>" onclick="verTab('redes', this)">🌐 Redes Sociales y Logos (<?= count($db['config']['redes']) ?>)</button>
  <button class="tab-btn <?= $tabActiva === 'config' ? 'active' : '' ?>" onclick="verTab('config', this)">⚙️ Servicios, Precios y Ganancia (Bs. o %)</button>
  <button class="tab-btn <?= $tabActiva === 'pagos' ? 'active' : '' ?>" onclick="verTab('pagos', this)">💳 Pagos QR</button>
  <button class="tab-btn <?= $tabActiva === 'usuarios' ? 'active' : '' ?>" onclick="verTab('usuarios', this)">👥 Usuarios (<?= count($db['usuarios']) ?>)</button>
</div>

<!-- TAB 1: PEDIDOS -->
<div id="tab-pedidos" class="section-panel <?= $tabActiva === 'pedidos' ? 'active' : '' ?>">
  <table>
    <thead>
      <tr>
        <th>Orden / Fecha</th>
        <th>Cliente</th>
        <th>Servicio y Enlace</th>
        <th>Cobrado / Costo / Ganancia</th>
        <th>Pago QR</th>
        <th>Estado LatinoFollower</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($db['pedidos'])): ?>
        <tr><td colspan="7" style="color: var(--muted);">Aún no hay pedidos registrados.</td></tr>
      <?php else: foreach ($db['pedidos'] as $p): ?>
        <tr>
          <td><strong>#<?= htmlspecialchars($p['orden_id']) ?></strong><br><small style="color:var(--muted)"><?= $p['fecha_creacion'] ?></small></td>
          <td><?= htmlspecialchars($p['cliente_nombre']) ?><br><small style="color:var(--muted)"><?= htmlspecialchars($p['cliente_correo']) ?></small></td>
          <td>
            <strong><?= htmlspecialchars($p['red']) ?></strong> • <?= number_format($p['cantidad']) ?> <?= htmlspecialchars($p['servicio']) ?> (<?= htmlspecialchars($p['calidad']) ?>)<br>
            <a href="<?= htmlspecialchars($p['enlace']) ?>" target="_blank" style="color:var(--accent); font-size:0.78rem;"><?= htmlspecialchars(substr($p['enlace'], 0, 42)) ?>...</a>
          </td>
          <td>
            Cobrado: <strong><?= number_format($p['precio_bob'], 2) ?> Bs.</strong><br>
            <small style="color:var(--muted)">Costo: <?= number_format($p['costo_bob'], 2) ?> Bs. ($<?= $p['costo_usd'] ?>)</small><br>
            <small style="color:var(--green)">Ganancia: +<?= number_format($p['ganancia_bob'], 2) ?> Bs.</small>
          </td>
          <td>
            <span class="badge <?= $p['estado_pago'] === 'Pagado' ? 'b-ok' : 'b-pend' ?>">
              <?= htmlspecialchars($p['estado_pago']) ?>
            </span>
          </td>
          <td>
            <?php if (!empty($p['smm_order_id'])): ?>
              <span class="badge b-ok">Orden SMM #<?= htmlspecialchars($p['smm_order_id']) ?></span>
              <?php if (!empty($p['smm_status_live'])): ?>
                <br><small style="color:var(--accent)">Estado: <?= htmlspecialchars($p['smm_status_live']) ?></small>
              <?php endif; ?>
            <?php elseif ($p['estado_smm'] === 'Error al enviar SMM'): ?>
              <span class="badge b-err">Error SMM</span><br>
              <small style="color:#fca5a5"><?= htmlspecialchars($p['smm_error'] ?? '') ?></small>
            <?php else: ?>
              <span class="badge b-pend"><?= htmlspecialchars($p['estado_smm']) ?></span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($p['estado_pago'] === 'Pagado' && empty($p['smm_order_id'])): ?>
              <form method="POST">
                <input type="hidden" name="orden_id" value="<?= htmlspecialchars($p['orden_id']) ?>" />
                <button type="submit" name="reenviar_orden" class="btn-retry">Reenviar SMM</button>
              </form>
            <?php else: ?>
              <span style="color:var(--muted)">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- TAB 2: REDES SOCIALES Y LOGOS -->
<div id="tab-redes" class="section-panel <?= $tabActiva === 'redes' ? 'active' : '' ?>">
  <div class="box-form">
    <h3 style="margin-top:0; margin-bottom:0.8rem;">+ Añadir Nueva Red Social</h3>
    <form method="POST" enctype="multipart/form-data" class="grid-form">
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Nombre de la Red *</label>
        <input type="text" name="nombre_red" placeholder="Ej. YouTube, Kick, Twitch..." required />
      </div>
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Subir Logo (PNG/JPG/WEBP)</label>
        <input type="file" name="logo_red" accept="image/*" />
      </div>
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Color de brillo</label>
        <input type="color" name="color_red" value="#ff0000" />
      </div>
      <div>
        <button type="submit" name="agregar_red" class="btn-save" style="width:100%;">Agregar Red</button>
      </div>
    </form>
  </div>

  <table>
    <thead>
      <tr>
        <th>Logo Actual</th>
        <th>Nombre de la Red</th>
        <th>Cambiar Logo (Opcional)</th>
        <th>Color</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($db['config']['redes'] as $r): ?>
        <tr>
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="red_id" value="<?= htmlspecialchars($r['id']) ?>" />
            <td>
              <?php if (!empty($r['logo'])): ?>
                <img src="<?= htmlspecialchars($r['logo']) ?>" class="net-thumb" alt="Logo" />
              <?php else: ?>
                <span style="display:inline-flex; width:34px; height:34px; border-radius:8px; background:<?= htmlspecialchars($r['color']) ?>; align-items:center; justify-content:center; font-weight:900; color:#fff;">
                  <?= htmlspecialchars($r['icono'] ?? '★') ?>
                </span>
              <?php endif; ?>
            </td>
            <td><input type="text" name="nombre_red" value="<?= htmlspecialchars($r['nombre']) ?>" required /></td>
            <td><input type="file" name="logo_red" accept="image/*" /></td>
            <td><input type="color" name="color_red" value="<?= htmlspecialchars($r['color']) ?>" /></td>
            <td style="display:flex; gap:0.5rem;">
              <button type="submit" name="actualizar_red" class="btn-retry">Guardar</button>
              <button type="submit" name="eliminar_red" class="btn-del" onclick="return confirm('¿Seguro que deseas eliminar esta red social y sus servicios?');">Eliminar</button>
            </td>
          </form>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- TAB 3: SERVICIOS, PRECIOS Y GANANCIA (BS O %) -->
<div id="tab-config" class="section-panel <?= $tabActiva === 'config' ? 'active' : '' ?>">
  <!-- Formulario para Añadir un Nuevo Servicio -->
  <div class="box-form">
    <h3 style="margin-top:0; margin-bottom:0.8rem;">+ Añadir Nuevo Servicio al Catálogo</h3>
    <form method="POST" class="grid-form">
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Red Social *</label>
        <select name="red_id" required>
          <?php foreach ($db['config']['redes'] as $r): ?>
            <option value="<?= htmlspecialchars($r['id']) ?>"><?= htmlspecialchars($r['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Nombre del Servicio *</label>
        <input type="text" name="servicio" placeholder="Ej. Seguidores, Comentarios..." required />
      </div>
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Categoría / Garantía *</label>
        <input type="text" name="categoria" placeholder="Ej. Sin Caída (Garantizado)" required />
      </div>
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Costo cada 1,000 (USD) *</label>
        <input type="number" step="0.01" name="usd_1000" placeholder="Ej. 2.50" required />
      </div>
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Service ID LatinoFollower *</label>
        <input type="number" name="service_id" placeholder="Ej. 1425" required />
      </div>
      <div>
        <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Cantidades permitidas *</label>
        <input type="text" name="cantidades" value="100, 200, 300, 500, 1000, 2000, 5000" required />
      </div>
      <div>
        <button type="submit" name="agregar_servicio" class="btn-save" style="width:100%;">Añadir Servicio</button>
      </div>
    </form>
  </div>

  <!-- Configuración de Tipo de Cambio, Margen Fijo o Porcentaje (%) y Edición de Catálogo -->
  <form method="POST">
    <div class="box-form">
      <h3 style="margin-top:0; margin-bottom:0.8rem;">Regla de Tipo de Cambio y Ganancia</h3>
      <div class="grid-form">
        <div>
          <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Tipo de Cambio (1 USD a Bs.)</label>
          <input type="number" step="0.01" name="tipo_cambio_bob" value="<?= htmlspecialchars($db['config']['tipo_cambio_bob']) ?>" required />
        </div>
        <div>
          <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Tipo de Ganancia</label>
          <select name="tipo_margen">
            <option value="fijo" <?= ($db['config']['tipo_margen'] ?? 'fijo') === 'fijo' ? 'selected' : '' ?>>Monto Fijo en Bolivianos (+ Bs.)</option>
            <option value="porcentaje" <?= ($db['config']['tipo_margen'] ?? '') === 'porcentaje' ? 'selected' : '' ?>>Porcentaje de Ganancia (+ %)</option>
          </select>
        </div>
        <div>
          <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">Valor de Ganancia (Bs. o %)</label>
          <input type="number" step="0.01" name="valor_margen" value="<?= htmlspecialchars($db['config']['valor_margen']) ?>" required />
        </div>
        <div>
          <label style="display:block; margin-bottom:0.35rem; font-size:0.85rem;">API Key de LatinoFollower</label>
          <input type="text" name="smm_api_key" value="<?= htmlspecialchars($db['config']['smm_api_key']) ?>" required />
        </div>
      </div>
    </div>

    <h3 style="margin-bottom: 0.6rem;">Catálogo Activo de Servicios</h3>
    <table>
      <thead>
        <tr>
          <th>Red Social</th>
          <th>Servicio</th>
          <th>Categoría</th>
          <th style="width:120px;">USD / 1,000</th>
          <th style="width:120px;">Service ID</th>
          <th>Cantidades (separadas por coma)</th>
          <th style="width:80px;">Eliminar</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($db['config']['catalogo'] as $srv): $id = $srv['id']; ?>
          <tr>
            <td><strong><?= htmlspecialchars($mapaRedes[$srv['red_id']] ?? ucfirst($srv['red_id'])) ?></strong></td>
            <td><input type="text" name="items[<?= $id ?>][servicio]" value="<?= htmlspecialchars($srv['servicio']) ?>" required /></td>
            <td><input type="text" name="items[<?= $id ?>][categoria]" value="<?= htmlspecialchars($srv['categoria']) ?>" required /></td>
            <td><input type="number" step="0.01" name="items[<?= $id ?>][usd_1000]" value="<?= htmlspecialchars($srv['usd_1000']) ?>" required /></td>
            <td><input type="number" name="items[<?= $id ?>][service_id]" value="<?= htmlspecialchars($srv['service_id']) ?>" required /></td>
            <td><input type="text" name="items[<?= $id ?>][cantidades]" value="<?= htmlspecialchars($srv['cantidades']) ?>" required /></td>
            <td style="text-align:center;">
              <input type="checkbox" name="items[<?= $id ?>][eliminar]" value="1" title="Marcar para eliminar este servicio" />
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <button type="submit" name="guardar_config" class="btn-save" style="margin-top: 1.2rem;">Guardar Todos los Cambios</button>
  </form>
</div>

<!-- TAB 4: PAGOS QR -->
<div id="tab-pagos" class="section-panel <?= $tabActiva === 'pagos' ? 'active' : '' ?>">
  <table>
    <thead>
      <tr>
        <th>ID Movimiento Veripagos</th>
        <th>Orden Asociada</th>
        <th>Monto (Bs.)</th>
        <th>Estado</th>
        <th>Remitente Bancario</th>
        <th>Fecha de Pago</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($db['pedidos'] as $p): ?>
        <tr>
          <td><strong>#<?= htmlspecialchars($p['movimiento_id']) ?></strong></td>
          <td>#<?= htmlspecialchars($p['orden_id']) ?></td>
          <td><strong><?= number_format($p['precio_bob'], 2) ?> Bs.</strong></td>
          <td>
            <span class="badge <?= $p['estado_pago'] === 'Pagado' ? 'b-ok' : 'b-pend' ?>">
              <?= htmlspecialchars($p['estado_pago']) ?>
            </span>
          </td>
          <td>
            <?php if (!empty($p['remitente'])): ?>
              <?= htmlspecialchars($p['remitente']['nombre'] ?? '') ?> (<?= htmlspecialchars($p['remitente']['banco'] ?? '') ?>)
            <?php else: ?>
              <span style="color:var(--muted)">Sin confirmar</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($p['fecha_pago'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- TAB 5: USUARIOS REGISTRADOS -->
<div id="tab-usuarios" class="section-panel <?= $tabActiva === 'usuarios' ? 'active' : '' ?>">
  <table>
    <thead>
      <tr>
        <th>ID Usuario</th>
        <th>Nombre / Alias</th>
        <th>Correo Electrónico</th>
        <th>Fecha Registro</th>
        <th>Último Acceso</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($db['usuarios'])): ?>
        <tr><td colspan="5" style="color:var(--muted);">Aún no hay usuarios registrados.</td></tr>
      <?php else: foreach ($db['usuarios'] as $u): ?>
        <tr>
          <td><strong><?= htmlspecialchars($u['id']) ?></strong></td>
          <td><?= htmlspecialchars($u['nombre']) ?></td>
          <td><?= htmlspecialchars($u['correo']) ?></td>
          <td><?= htmlspecialchars($u['fecha_registro']) ?></td>
          <td><?= htmlspecialchars($u['ultimo_acceso']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<script>
function verTab(nombre, btn) {
  document.querySelectorAll('.section-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + nombre).classList.add('active');
  btn.classList.add('active');
}
</script>
</body>
</html>