<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config_veripagos.php';

$pass = $_SERVER['PHP_AUTH_PW'] ?? '';
if ($pass !== VERIPAGOS_PASS) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$raw = file_get_contents('php://input');
$evento = json_decode($raw, true);

if ($evento && isset($evento['estado']) && $evento['estado'] === 'Completado' && isset($evento['movimiento_id'])) {
    $movId = (string) $evento['movimiento_id'];
    $db = cargarDB();

    foreach ($db['pedidos'] as &$pedido) {
        if ((string)$pedido['movimiento_id'] === $movId && $pedido['estado_pago'] !== 'Pagado') {
            $pedido['estado_pago'] = 'Pagado';
            $pedido['fecha_pago']  = date('Y-m-d H:i:s');
            $pedido['remitente']   = $evento['remitente'] ?? null;

            $smmResp = enviarOrdenLatinoFollower($pedido['service_id'], $pedido['enlace'], $pedido['cantidad']);
            if ($smmResp['ok']) {
                $pedido['estado_smm']   = 'Enviado a LatinoFollower';
                $pedido['smm_order_id'] = $smmResp['order_id'];
            } else {
                $pedido['estado_smm'] = 'Error al enviar SMM';
                $pedido['smm_error']  = $smmResp['error'];
            }
            guardarDB($db);
            break;
        }
    }
}

echo json_encode(['status' => 'ok']);