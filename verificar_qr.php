<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config_veripagos.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['movimiento_id'])) {
    echo json_encode(['Codigo' => 1, 'Data' => null, 'Mensaje' => 'Falta movimiento_id']);
    exit;
}

$movId = (string) $input['movimiento_id'];

$payload = [
    'secret_key'    => VERIPAGOS_SECRET_KEY,
    'movimiento_id' => $movId
];

$resultado = llamarVeripagos('/verificar-estado-qr', $payload);

if (isset($resultado['Codigo']) && $resultado['Codigo'] === 0 && isset($resultado['Data']['estado']) && $resultado['Data']['estado'] === 'Completado') {
    $db = cargarDB();
    foreach ($db['pedidos'] as &$pedido) {
        if ((string)$pedido['movimiento_id'] === $movId) {
            if ($pedido['estado_pago'] !== 'Pagado') {
                $pedido['estado_pago'] = 'Pagado';
                $pedido['fecha_pago']  = date('Y-m-d H:i:s');
                $pedido['remitente']   = $resultado['Data']['remitente'] ?? null;

                $smmResp = enviarOrdenLatinoFollower($pedido['service_id'], $pedido['enlace'], $pedido['cantidad']);
                if ($smmResp['ok']) {
                    $pedido['estado_smm']   = 'Enviado a LatinoFollower';
                    $pedido['smm_order_id'] = $smmResp['order_id'];
                } else {
                    $pedido['estado_smm'] = 'Error al enviar SMM';
                    $pedido['smm_error']  = $smmResp['error'];
                }
                guardarDB($db);
            }
            $resultado['PedidoActualizado'] = $pedido;
            break;
        }
    }
}

echo json_encode($resultado);