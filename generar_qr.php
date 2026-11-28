<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config_veripagos.php';

$accion = $_GET['accion'] ?? '';
$db = cargarDB();

function consultarEstadoLatinoFollower($apiUrl, $apiKey, $smmOrderId) {
    if (empty($apiKey) || empty($smmOrderId)) return null;

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'key'    => $apiKey,
        'action' => 'status',
        'order'  => intval($smmOrderId)
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $response = curl_exec($ch);
    curl_close($ch);

    $res = json_decode($response, true);
    return isset($res['status']) ? $res : null;
}

if ($accion === 'config') {
    // Limpiar service_id antes de enviarlo al cliente público
    $catalogoPublico = array_map(function($item) {
        return [
            'id'         => $item['id'],
            'red_id'     => $item['red_id'],
            'servicio'   => $item['servicio'],
            'categoria'  => $item['categoria'],
            'usd_1000'   => floatval($item['usd_1000']),
            'cantidades' => $item['cantidades']
        ];
    }, $db['config']['catalogo'] ?? []);

    echo json_encode([
        'ok'              => true,
        'tipo_cambio_bob' => floatval($db['config']['tipo_cambio_bob']),
        'tipo_margen'     => $db['config']['tipo_margen'] ?? 'fijo',
        'valor_margen'    => floatval($db['config']['valor_margen'] ?? 0),
        'redes'           => $db['config']['redes'] ?? [],
        'catalogo'        => $catalogoPublico
    ]);
    exit;
}

if ($accion === 'registrar_usuario') {
    $input = json_decode(file_get_contents('php://input'), true);
    $nombre = trim($input['nombre'] ?? '');
    $correo = trim($input['correo'] ?? '');
    $telefono = trim($input['telefono'] ?? '');

    if ($nombre === '' || $correo === '') {
        echo json_encode(['ok' => false, 'mensaje' => 'Nombre y correo son obligatorios']);
        exit;
    }

    foreach ($db['usuarios'] as &$u) {
        if (strtolower($u['correo']) === strtolower($correo)) {
            $u['nombre'] = $nombre;
            if ($telefono !== '') $u['telefono'] = $telefono;
            $u['ultimo_acceso'] = date('Y-m-d H:i:s');
            guardarDB($db);
            echo json_encode(['ok' => true, 'usuario' => $u]);
            exit;
        }
    }

    $nuevoUsuario = [
        'id'             => 'USR-' . rand(1000, 9999),
        'nombre'         => $nombre,
        'correo'         => $correo,
        'telefono'       => $telefono,
        'fecha_registro' => date('Y-m-d H:i:s'),
        'ultimo_acceso'  => date('Y-m-d H:i:s')
    ];

    array_unshift($db['usuarios'], $nuevoUsuario);
    guardarDB($db);

    echo json_encode(['ok' => true, 'usuario' => $nuevoUsuario]);
    exit;
}

if ($accion === 'consultar_orden') {
    $codigo = strtoupper(trim($_GET['codigo'] ?? ''));
    $codigo = ltrim($codigo, '#');

    if ($codigo === '') {
        echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un código de orden válido']);
        exit;
    }

    $huboCambios = false;
    $ordenEncontrada = null;

    foreach ($db['pedidos'] as &$ped) {
        if (strtoupper($ped['orden_id']) === $codigo) {
            if (!empty($ped['smm_order_id']) && ($ped['smm_status_live'] ?? '') !== 'Completed') {
                $statusLive = consultarEstadoLatinoFollower($db['config']['smm_api_url'],
                    $db['config']['smm_api_key'],$ped['smm_order_id']
                );
                if ($statusLive) {$ped['smm_status_live'] = $statusLive['status'];$ped['smm_remains']     = $statusLive['remains'] ?? '0';$huboCambios = true;
                }
            }

            $ordenEncontrada = [
                'orden_id'        => $ped['orden_id'],
                'red'             => $ped['red'],
                'servicio'        => $ped['servicio'],
                'calidad'         => $ped['calidad'],
                'cantidad'        => $ped['cantidad'],
                'enlace'          => $ped['enlace'],
                'precio_bob'      => $ped['precio_bob'],
                'estado_pago'     => $ped['estado_pago'],
                'estado_smm'      => $ped['estado_smm'],
                'smm_status_live' => $ped['smm_status_live'] ?? null,
                'smm_remains'     => $ped['smm_remains'] ?? null,
                'fecha_creacion'  => $ped['fecha_creacion']
            ];
            break;
        }
    }

    if ($huboCambios) guardarDB($db);

    if ($ordenEncontrada) {
        echo json_encode(['ok' => true, 'orden' => $ordenEncontrada]);
    } else {
        echo json_encode(['ok' => false, 'mensaje' => 'No se encontró ninguna orden con el código #' . $codigo]);
    }
    exit;
}

if ($accion === 'mis_ordenes') {$input = json_decode(file_get_contents('php://input'), true);
    $codigos =$input['codigos'] ?? [];
    $correo  = strtolower(trim($input['correo'] ?? ''));

    $codigosLimpios = array_map(function($c) {
        return strtoupper(ltrim(trim($c), '#'));
    }, is_array($codigos) ?$codigos : []);

    $resultados = [];$huboCambios = false;

    foreach ($db['pedidos'] as &$ped) {
        $coincideCodigo = in_array(strtoupper($ped['orden_id']), $codigosLimpios, true);$coincideCorreo = ($correo !== '' &&$correo !== 'invitado' && strtolower($ped['cliente_correo'] ?? '') ===$correo);

        if ($coincideCodigo ||$coincideCorreo) {
            if (!empty($ped['smm_order_id']) && ($ped['smm_status_live'] ?? '') !== 'Completed') {
                $statusLive = consultarEstadoLatinoFollower($db['config']['smm_api_url'],
                    $db['config']['smm_api_key'],$ped['smm_order_id']
                );
                if ($statusLive) {$ped['smm_status_live'] = $statusLive['status'];$ped['smm_remains']     = $statusLive['remains'] ?? '0';$huboCambios = true;
                }
            }

            $resultados[] = [
                'orden_id'        => $ped['orden_id'],
                'red'             => $ped['red'],
                'servicio'        => $ped['servicio'],
                'calidad'         => $ped['calidad'],
                'cantidad'        => $ped['cantidad'],
                'enlace'          => $ped['enlace'],
                'precio_bob'      => $ped['precio_bob'],
                'estado_pago'     => $ped['estado_pago'],
                'estado_smm'      => $ped['estado_smm'],
                'smm_status_live' => $ped['smm_status_live'] ?? null,
                'smm_remains'     => $ped['smm_remains'] ?? null,
                'fecha_creacion'  => $ped['fecha_creacion']
            ];
        }
    }

    if ($huboCambios) guardarDB($db);

    echo json_encode(['ok' => true, 'ordenes' => $resultados]);
    exit;
}

echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);