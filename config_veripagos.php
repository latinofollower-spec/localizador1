<?php
// =========================================================================
// CREDENCIALES BASE Y ARCHIVO DE BASE DE DATOS EN EL SERVIDOR
// =========================================================================
define('VERIPAGOS_USER', '10825a9b-9ba3-49df-bb76-bfd62bf9cdb1');
define('VERIPAGOS_PASS', 'dqcnGn5oD9');
define('VERIPAGOS_SECRET_KEY', '10825a9b-9ba3-49df-bb76-bfd62bf9cdb1');
define('VERIPAGOS_BASE_URL', 'https://veripagos.com/api/bcp');

define('DB_FILE', __DIR__ . '/db_leoservice.json');
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// Usuario y contraseña para entrar a tudominio.com/admin.php
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'LeoService2026*');

if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0755, true);
}

function cargarDB() {
    if (!file_exists(DB_FILE)) {
        $inicial = [
            'config' => [
                'tipo_cambio_bob' => 11.50,
                'tipo_margen'     => 'fijo', // 'fijo' (en Bs.) o 'porcentaje' (%)
                'valor_margen'    => 2.00,   // Ej. 2.00 Bs. si es fijo, o 35 si es porcentaje
                'smm_api_url'     => 'https://latinofollower.com/api/v2',
                'smm_api_key'     => 'sk_d1951c990b3ee1c6dacdf910893397ed45a4143ad01ac403',
                'redes' => [
                    [
                        'id'     => 'tiktok',
                        'nombre' => 'TikTok',
                        'color'  => '#00f2fe',
                        'logo'   => '', // Si está vacío usa ícono automático; al subir logo guarda ruta aquí
                        'icono'  => '♪'
                    ],
                    [
                        'id'     => 'instagram',
                        'nombre' => 'Instagram',
                        'color'  => '#e1306c',
                        'logo'   => '',
                        'icono'  => '◈'
                    ],
                    [
                        'id'     => 'facebook',
                        'nombre' => 'Facebook',
                        'color'  => '#1877f2',
                        'logo'   => '',
                        'icono'  => 'f'
                    ]
                ],
                'catalogo' => [
                    // TikTok
                    ['id' => 'srv_1', 'red_id' => 'tiktok', 'servicio' => 'Seguidores', 'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 2.00,  'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_2', 'red_id' => 'tiktok', 'servicio' => 'Seguidores', 'categoria' => 'Sin Caída (Garantizado)', 'usd_1000' => 19.00, 'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_3', 'red_id' => 'tiktok', 'servicio' => 'Likes',      'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.80,  'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_4', 'red_id' => 'tiktok', 'servicio' => 'Likes',      'categoria' => 'Sin Caída (Garantizado)', 'usd_1000' => 8.00,  'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_5', 'red_id' => 'tiktok', 'servicio' => 'Vistas',     'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.20,  'service_id' => 0, 'cantidades' => '1000, 2000, 3000, 5000, 7500, 10000'],
                    ['id' => 'srv_6', 'red_id' => 'tiktok', 'servicio' => 'Vistas',     'categoria' => 'Sin Caída (Garantizado)', 'usd_1000' => 1.00,  'service_id' => 0, 'cantidades' => '1000, 2000, 3000, 5000, 7500, 10000'],
                    // Instagram
                    ['id' => 'srv_7',  'red_id' => 'instagram', 'servicio' => 'Seguidores', 'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.80,  'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_8',  'red_id' => 'instagram', 'servicio' => 'Seguidores', 'categoria' => 'Sin Caída (Garantizado)', 'usd_1000' => 16.00, 'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_9',  'red_id' => 'instagram', 'servicio' => 'Likes',      'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.50,  'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_10', 'red_id' => 'instagram', 'servicio' => 'Likes',      'categoria' => 'Sin Caída (Garantizado)', 'usd_1000' => 6.00,  'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_11', 'red_id' => 'instagram', 'servicio' => 'Vistas',     'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.20,  'service_id' => 0, 'cantidades' => '1000, 2000, 3000, 5000, 7500, 10000'],
                    ['id' => 'srv_12', 'red_id' => 'instagram', 'servicio' => 'Vistas',     'categoria' => 'Sin Caída (Garantizado)', 'usd_1000' => 0.50,  'service_id' => 0, 'cantidades' => '1000, 2000, 3000, 5000, 7500, 10000'],
                    // Facebook
                    ['id' => 'srv_13', 'red_id' => 'facebook', 'servicio' => 'Seguidores', 'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.50, 'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_14', 'red_id' => 'facebook', 'servicio' => 'Likes',      'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.60, 'service_id' => 0, 'cantidades' => '100, 200, 300, 500, 1000, 2000, 3000, 4000, 5000'],
                    ['id' => 'srv_15', 'red_id' => 'facebook', 'servicio' => 'Vistas',     'categoria' => 'Sin Refill (Estándar)', 'usd_1000' => 0.40, 'service_id' => 0, 'cantidades' => '1000, 2000, 3000, 5000, 7500, 10000']
                ]
            ],
            'usuarios' => [],
            'pedidos'  => []
        ];
        guardarDB($inicial);
        return $inicial;
    }

    $data = json_decode(file_get_contents(DB_FILE), true);
    return is_array($data) ?$data : [];
}

function guardarDB($data) {
    file_put_contents(DB_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

// Función para calcular el precio final según el modo de margen (Fijo en Bs. o Porcentaje %)
function calcularPrecioVenta($usd1000, $cantidad,$config) {
    $tc         = floatval($config['tipo_cambio_bob'] ?? 11.50);
    $tipoMargen =$config['tipo_margen'] ?? 'fijo';
    $valMargen  = floatval($config['valor_margen'] ?? 0);

    $costoUsd = round((floatval($usd1000) / 1000) * intval($cantidad), 4);$costoBob = round($costoUsd * $tc, 2);

    if ($tipoMargen === 'porcentaje') {
        $precioFinal = round($costoBob * (1 + ($valMargen / 100)), 2); } else {$precioFinal = round($costoBob +$valMargen, 2);
    }

    $gananciaBob = round($precioFinal -$costoBob, 2);

    return [
        'costo_usd'    => $costoUsd,
        'costo_bob'    => $costoBob,
        'precio_bob'   => $precioFinal,
        'ganancia_bob' => $gananciaBob
    ];
}

// =========================================================================
// CONEXIÓN A VERIPAGOS (QR BOLIVIA)
// =========================================================================
function llamarVeripagos($endpoint,$payload) {
    $url = VERIPAGOS_BASE_URL .$endpoint;
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_USERPWD, VERIPAGOS_USER . ':' . VERIPAGOS_PASS);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['Codigo' => 1, 'Data' => null, 'Mensaje' => 'Error de conexión: ' . $curlError];
    }

    $decoded = json_decode($response, true);
    if (!$decoded) {
        return ['Codigo' => 1, 'Data' => null, 'Mensaje' => 'Respuesta inválida del servidor QR (HTTP ' . $httpCode . ')'];
    }

    return $decoded;
}

// =========================================================================
// CONEXIÓN AUTOMÁTICA A LATINOFOLLOWER API V2
// =========================================================================
function enviarOrdenLatinoFollower($serviceId,$link, $quantity) {$db = cargarDB();
    $apiUrl =$db['config']['smm_api_url'] ?? 'https://latinofollower.com/api/v2';
    $apiKey =$db['config']['smm_api_key'] ?? '';

    if (empty($apiKey) \vert{}\vert{} intval($serviceId) <= 0) {
        return [
            'ok' => false,
            'error' => 'Falta configurar el Service ID en admin.php (está en 0)'
        ];
    }

    $postFields = http_build_query([
        'key'      => $apiKey,
        'action'   => 'add',
        'service'  => intval($serviceId),
        'link'     => $link,
        'quantity' => intval($quantity)
    ]);

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS,$postFields);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['ok' => false, 'error' => 'Error cURL SMM: ' . $curlError];
    }

    $res = json_decode($response, true);
    if (isset($res['order'])) {
        return ['ok' => true, 'order_id' => $res['order'], 'raw' =>$res];
    }

    return [
        'ok' => false,
        'error' => $res['error'] ?? ('Respuesta inesperada SMM: ' .$response)
    ];
}