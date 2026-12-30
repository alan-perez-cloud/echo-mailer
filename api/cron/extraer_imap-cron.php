<?php
require_once __DIR__ . '/../config/entrada.php';
require_once __DIR__ . '/../config/cifrado.php';

header('Content-Type: application/json; charset=UTF-8');

ob_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
set_time_limit(300); 
ini_set('default_socket_timeout', 60); 
header("Content-Type: application/json; charset=UTF-8");

require __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../config/conexion.php';
require_once __DIR__.'/../config/logs.php';
require __DIR__.'/../config/modo_prueba.php';
require __DIR__.'/../config/mensaje.php';
require_once __DIR__.'/../config/probar_cuenta.php';

$con = conectar();
$con->set_charset("utf8mb4");

// obtener cuentas con campañas activas
$sqlCuentas = "
    SELECT ea.* 
    FROM email_accounts ea
    WHERE ea.id IN (
        SELECT DISTINCT id_email_account 
        FROM `campañas`
        WHERE activa IN (1, 3)
    )
";
$resCuentas = $con->query($sqlCuentas);

if (!$resCuentas || $resCuentas->num_rows === 0) {
    echo json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$resultado = [];
$campanasEscaneadas = [];
$correo = columnaCorreo();

while ($cuenta = $resCuentas->fetch_assoc()) {

    $imap_user       = $cuenta['email'];
    $imap_password   = descifrar($cuenta['password']);
    $mailbox         = direccionBuzon($cuenta);

    // Solo los medios a los que la campaña ya les escribió, y solo lo que llegó desde su primer envío.
    // La fecha de creación no sirve: una campaña puede esperar días antes de lanzarse.
    $stmtContactos = $con->prepare("
        SELECT DISTINCT 
            mc.$correo AS email,
            mc.id,
            mc.name,
            mc.secondary_language,
            c.id AS id_campana,
            c.nombre_lanzamiento AS nombre_campana,
            primero.desde
        FROM enviados e
        JOIN media_contacts mc ON e.id_contacto = mc.id
        JOIN `campañas` c ON e.campaña_id = c.id
        JOIN (SELECT campaña_id, MIN(fecha_envio) AS desde FROM enviados WHERE estado = 1 GROUP BY campaña_id) primero
            ON primero.campaña_id = c.id
        WHERE c.id_email_account = ? AND c.activa IN (1, 3) AND e.estado = 1
        ORDER BY primero.desde DESC
    ");
    $stmtContactos->bind_param("i", $cuenta['id']);
    $stmtContactos->execute();
    $resContactos = $stmtContactos->get_result();

    // crear mapa de contactos por email para busqueda rapida
    $contactosMap = [];
    $campanasUnicas = [];
    
    while ($row = $resContactos->fetch_assoc()) {
        $email = strtolower(trim((string) $row['email']));
        if (!isset($contactosMap[$email])) {
            $contactosMap[$email] = [];
        }
        $contactosMap[$email][] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'idioma' => $row['secondary_language'],
            'id_campana' => $row['id_campana'],
            'nombre_campana' => $row['nombre_campana'],
            'desde' => $row['desde']
        ];
        
        // guardar info de campañas que se van a escanear
        if (!isset($campanasUnicas[$row['id_campana']])) {
            $campanasUnicas[$row['id_campana']] = [
                'id_campana' => $row['id_campana'],
                'nombre_campana' => $row['nombre_campana'],
                'id_email_account' => $cuenta['id'],
                'emails_buscados' => 0,
                'nuevos_encontrados' => 0
            ];
        }
    }

    // la campaña todavía no le escribió a nadie: no hay respuestas que buscar
    if (!$contactosMap) {
        continue;
    }

    // SINCE compara días en la zona horaria del buzón: se pide uno más y abajo se filtra por la hora exacta
    $desde = min(array_map(fn($c) => strtotime($c[0]['desde']), $contactosMap));
    $fechaIMAP = date('j-M-Y', $desde - 86400);

    // conectar imap
    imap_timeout(IMAP_OPENTIMEOUT, 20);
    $inbox = @imap_open($mailbox, $imap_user, $imap_password);
    if (!$inbox) {
        $errorImap = imap_last_error();
        error_log("Error IMAP cuenta {$cuenta['id']}: " . $errorImap);
        registrarLog($con, 'imap', 'error', null, null, "Cuenta {$cuenta['id']}: " . $errorImap);
        continue;
    }

    // buscar emails desde fecha
    $emails = imap_search($inbox, 'SINCE "' . $fechaIMAP . '"');
    if (!$emails) {
        registrarLog($con, 'imap', 'ignorado', null, null, "Cuenta {$cuenta['id']}: sin correos desde $fechaIMAP");
        imap_close($inbox);
        // guardar campañas procesadas aunque no haya emails
        foreach ($campanasUnicas as $campana) {
            $campanasEscaneadas[] = $campana;
        }
        continue;
    }

    // leer solo las cabeceras, en bloques, del mas antiguo al mas reciente
    sort($emails);
    $cabeceras = [];
    foreach (array_chunk($emails, 200) as $bloque) {
        $cabeceras = array_merge($cabeceras, imap_fetch_overview($inbox, implode(',', $bloque), 0) ?: []);
    }

    // maximo 15 correos NUEVOS por pasada, los ya extraidos no cuentan
    $limiteNuevos = 15;
    $nuevosCuenta = 0;

    foreach ($cabeceras as $cabecera) {
        if ($nuevosCuenta >= $limiteNuevos) {
            break;
        }
        $overview = [$cabecera];
        $email_number = $cabecera->msgno;

        // extraer remitente
        $remitente = isset($overview[0]->from) ? $overview[0]->from : '';
        $emailRemitente = $remitente;
        if (preg_match('/<(.+)>/', $remitente, $matches)) {
            $emailRemitente = $matches[1];
        }
        $emailRemitente = strtolower(trim($emailRemitente));

        // verificar si esta en el mapa
        if (!isset($contactosMap[$emailRemitente])) {
            continue;
        }

        // extraer fecha ANTES de procesar el mensaje
        $fecha_email = isset($overview[0]->date) ? $overview[0]->date : '';
        $fechaEmailFull = date('Y-m-d H:i:s', strtotime($fecha_email));

        // buscar campaña correcta para este contacto
        $campanasContacto = $contactosMap[$emailRemitente];
        $idCampanaAsignada = null;
        $contactoData = null;

        foreach ($campanasContacto as $camp) {
            if (strtotime($camp['desde']) <= strtotime($fechaEmailFull)) {
                $idCampanaAsignada = $camp['id_campana'];
                $contactoData = $camp;
                break;
            }
        }

        if ($idCampanaAsignada === null) {
            continue;
        }

        // contar email procesado
        if (isset($campanasUnicas[$idCampanaAsignada])) {
            $campanasUnicas[$idCampanaAsignada]['emails_buscados']++;
        }

        // VERIFICAR DUPLICADO ANTES DE PROCESAR EL MENSAJE COMPLETO
        $stmtCheck = $con->prepare("
            SELECT id 
            FROM bandejas_campaña 
            WHERE id_campaña = ? AND id_contacto = ? AND fecha = ?
            LIMIT 1
        ");
        $stmtCheck->bind_param("iis", $idCampanaAsignada, $contactoData['id'], $fechaEmailFull);
        $stmtCheck->execute();
        $exists = $stmtCheck->get_result()->fetch_assoc();

        if ($exists) {
            continue;
        }

        // SOLO SI ES NUEVO, procesar el mensaje completo
        $message = leerMensaje($inbox, $email_number);
        $asunto = decodificarAsunto($overview[0]->subject ?? '');

        // contar emails existentes para calcular replica
        $stmtCount = $con->prepare("
            SELECT COUNT(*) as total 
            FROM bandejas_campaña 
            WHERE id_campaña = ? AND id_contacto = ?
        ");
        $stmtCount->bind_param("ii", $idCampanaAsignada, $contactoData['id']);
        $stmtCount->execute();
        $countResult = $stmtCount->get_result()->fetch_assoc();
        $replicaValue = $countResult['total'];
        $estadoValue = ($replicaValue > 0) ? 2 : NULL;

        // insertar nuevo registro
        $stmtInsert = $con->prepare("
            INSERT INTO bandejas_campaña 
            (id_campaña, id_contacto, nombre, asunto, idioma, fecha, mensaje, replica, estado, inc_audio, inc_video, inc_ficha) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0)
        ");
        $stmtInsert->bind_param(
            "iisssssis",
            $idCampanaAsignada,
            $contactoData['id'],
            $contactoData['name'],
            $asunto,
            $contactoData['idioma'],
            $fechaEmailFull,
            $message,
            $replicaValue,
            $estadoValue
        );
        $stmtInsert->execute();
        registrarLog($con, 'imap', 'ok', $idCampanaAsignada, $contactoData['id'], 'Respuesta nueva: ' . $asunto);

        // sumar al contador de nuevos
        $nuevosCuenta++;
        if (isset($campanasUnicas[$idCampanaAsignada])) {
            $campanasUnicas[$idCampanaAsignada]['nuevos_encontrados']++;
        }

        // agregar a resultado SOLO lo nuevo que se insertó
        $resultado[] = [
            'nombre'      => $contactoData['name'],
            'asunto'      => $asunto,
            'idioma'      => $contactoData['idioma'],
            'fecha'       => $fechaEmailFull,
            'mensaje'     => $message,
            'id_contacto' => $contactoData['id'],
            'id_campana'  => $idCampanaAsignada
        ];
    }
    
    imap_close($inbox, CL_EXPUNGE);
    imap_errors();
    imap_alerts();

    foreach ($campanasUnicas as $camp) {
    $stmtUpdate = $con->prepare("
        UPDATE `campañas`
        SET ultima_actualizacion_imap = NOW()
        WHERE id = ?
    ");
    $stmtUpdate->bind_param("i", $camp['id_campana']);
    $stmtUpdate->execute();
}


    
    // agregar campañas procesadas de esta cuenta
    foreach ($campanasUnicas as $campana) {
        $campanasEscaneadas[] = $campana;
    }
}

// armar respuesta según lo que se encontró
if (empty($resultado)) {
    $respuesta = [
        'emails_nuevos' => [],
        'campanas_escaneadas' => $campanasEscaneadas,
        'total_cuentas_procesadas' => $resCuentas->num_rows,
        'mensaje' => 'No se encontraron emails nuevos'
    ];
    echo json_encode($respuesta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

@imap_errors();
@imap_alerts();

exit;
