<?php
require_once __DIR__ . '/../config/entrada.php';
require_once __DIR__ . '/../config/cifrado.php';
require __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../config/conexion.php';
require_once __DIR__.'/../config/logs.php';
require __DIR__.'/../config/lanzar.php';
require __DIR__.'/../config/modo_prueba.php';
require __DIR__.'/../config/ritmo.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

set_time_limit(900); // un lote con sus pausas dura hasta 6 minutos

header('Content-Type: application/json');

$connec = conectar();

// si la pasada anterior sigue enviando, no empezar otra
if (!$connec->query("SELECT GET_LOCK('echo_envio', 0)")->fetch_row()[0]) {
    echo json_encode(['mensaje' => 'Ya hay un envío en curso']);
    exit;
}

lanzarProgramadas($connec);

// ============================================
// buscar la primera campaña activa = 3
// ============================================
$sqlCampana = "SELECT id, tipo_de_lanzamiento, enlace, activa, id_email_account 
               FROM campañas 
               WHERE activa = 3
               LIMIT 1";
$campanaResult = $connec->query($sqlCampana);
$campana = $campanaResult->fetch_assoc();

if (!$campana) {
    echo json_encode(['mensaje' => 'No hay campañas con estado 3']);
    exit;
}

$idCampana = $campana['id'];

// todavía no toca: cada lote espera un tiempo distinto
if (!tocaLote($connec, $campana['id_email_account'])) {
    echo json_encode(['mensaje' => 'Todavía no toca el siguiente lote']);
    exit;
}
$quedanHoy = quedanHoy($connec, $campana['id_email_account']);
if (!$quedanHoy) {
    avisarTope($connec, $idCampana);
    echo json_encode(['mensaje' => 'La cuenta llegó a su tope de hoy']);
    exit;
}

// antes de cada lote se comprueba la cuenta: si falla, la campaña se pausa y no sale nada
if (!cuentaLista($connec, $idCampana)) {
    echo json_encode(['mensaje' => 'La cuenta de envío falla, la campaña quedó en pausa']);
    exit;
}

// ============================================
// traer credenciales smtp
// ============================================
$sqlCred = "SELECT * FROM email_accounts WHERE id = ?";
$stmtCred = $connec->prepare($sqlCred);
$stmtCred->bind_param("i", $campana['id_email_account']);
$stmtCred->execute();
$credenciales = $stmtCred->get_result()->fetch_assoc();
$stmtCred->close();

if (!$credenciales) {
    registrarLog($connec, 'envio', 'error', $idCampana, null, 'Credenciales de email no encontradas');
    http_response_code(404);
    echo json_encode(['error' => 'Credenciales de email no encontradas']);
    exit;
}

// ============================================
// conseguir contactos pendientes con estado = 0
// ============================================
$correo = columnaCorreo();
$tamañoLote = min($quedanHoy, random_int(LOTE_MIN, LOTE_MAX));
// los que ya fallaron van al final, después de los que faltan por primera vez
$sql = "SELECT e.id, e.id_contacto, e.estado, e.intentos,
               c.secondary_language, c.media_type, c.$correo AS email, c.name
        FROM enviados e
        INNER JOIN media_contacts c ON e.id_contacto = c.id
        WHERE e.campaña_id = ? AND e.estado = 0
        ORDER BY e.intentos, e.id
        LIMIT $tamañoLote";

$stmt = $connec->prepare($sql);
$stmt->bind_param("i", $idCampana);
$stmt->execute();
$result = $stmt->get_result();

$contactos = [];
while ($row = $result->fetch_assoc()) {
    $contactos[] = $row;
}
$stmt->close();

if (empty($contactos)) {
    registrarLog($connec, 'envio', 'ignorado', $idCampana, null, 'Sin contactos pendientes');
    echo json_encode([
        'mensaje' => 'No hay contactos pendientes para enviar',
        'total' => 0
    ]);
    exit;
}

// ============================================
// traducciones para los idiomas
// ============================================
$asuntos = [
    'Album' => ['French'=>"Nouveau lancement d'album",'English'=>'New album release','Russian'=>'Новый релиз альбома','Ukrainian'=>'Новий реліз альбому','Korean'=>'앨범의 새 출시','Japanese'=>'アルバムの新リリース','Spanish'=>'Nuevo lanzamiento de álbum'],
    'Ep' => ['French'=>"Nouveau lancement d'EP",'English'=>'New EP release','Russian'=>'Новый релиз EP','Ukrainian'=>'Новий реліз EP','Korean'=>'EP의 새 출시','Japanese'=>'EPの新リリース','Spanish'=>'Nuevo lanzamiento de EP'],
    'Single' => ['French'=>'Nouveau lancement de single','English'=>'New single release','Russian'=>'Новый релиз сингла','Ukrainian'=>'Новий реліз синглу','Korean'=>'싱글의 새 출시','Japanese'=>'シングルの新リリース','Spanish'=>'Nuevo lanzamiento de sencillo']
];
// el medio va con su posesivo o partícula, porque cambian según la palabra
$programa = ['French'=>'votre programme','English'=>'your program','Russian'=>'вашей программе','Ukrainian'=>'вашу програму і вона','Korean'=>'프로그램을','Japanese'=>'番組を','Spanish'=>'su programa'];
$traduccionesMedia = [
    'Radio'=>$programa,
    'TV'=>$programa,
    'Magazine'=>['French'=>'votre magazine','English'=>'your magazine','Russian'=>'вашем журнале','Ukrainian'=>'ваш журнал і він','Korean'=>'잡지를','Japanese'=>'雑誌を','Spanish'=>'su revista']
];
function obtenerMensaje($idioma, $mediaTraducido, $enlace){
    $mensajes = [
        'French'=>"<p>Bonjour, il y a quelque temps, j'ai découvert {$mediaTraducido} et j'aime beaucoup.<br> Je vous informe que j'ai un projet et j'aimerais savoir si je pourrais avoir une opportunité.</p><p><a href=\"{$enlace}\">{$enlace}</a></p><p>Merci pour votre temps.</p>",
        'English'=>"<p>Hello, some time ago I discovered {$mediaTraducido} and I like it a lot.<br> I want to tell you I have a project and would like to know if I could have an opportunity.</p><p><a href=\"{$enlace}\">{$enlace}</a></p><p>Thank you for your time.</p>",
        'Russian'=>"<p>Здравствуйте, некоторое время назад я узнал о {$mediaTraducido} и мне очень понравилось.<br> Хочу сообщить, что у меня есть проект, и я хотел бы узнать, есть ли возможность.</p><p><a href=\"{$enlace}\">{$enlace}</a></p><p>Спасибо за ваше время.</p>",
        'Ukrainian'=>"<p>Привіт, деякий час тому я дізнався про {$mediaTraducido} мені дуже подобається.<br> Хочу повідомити, що у мене є проєкт, і я хотів би дізнатись, чи можу я мати можливість.</p><p><a href=\"{$enlace}\">{$enlace}</a></p><p>Дякую за ваш час.</p>",
        'Korean'=>"<p>안녕하세요, 얼마 전에 귀하의 {$mediaTraducido} 알게 되었고 매우 좋아합니다.<br> 프로젝트가 있어 기회가 있을지 알고 싶습니다.</p><p><a href=\"{$enlace}\">{$enlace}</a></p><p>시간 내주셔서 감사합니다.</p>",
        'Japanese'=>"<p>こんにちは、しばらく前にあなたの{$mediaTraducido}知り、とても気に入っています。<br>プロジェクトがあり、チャンスがあるかどうか知りたいです。</p><p><a href=\"{$enlace}\">{$enlace}</a></p><p>お時間をいただきありがとうございます。</p>",
        'Spanish'=>"<p>Hola, hace un tiempo conocí {$mediaTraducido} y me gusta mucho.<br> Le comento que tengo un proyecto y me gustaría saber si podría tener alguna oportunidad.<br></p><p><a href=\"{$enlace}\">{$enlace}</a></p><p>Gracias por su tiempo.</p>"
    ];
    return $mensajes[$idioma] ?? $mensajes['English'];
}

// ============================================
// armamos los mensajes para cada contacto
// ============================================
$mensajesParaEnviar = [];
foreach($contactos as $contacto){
    $idioma = $contacto['secondary_language'];
    $mediaType = $contacto['media_type'];
    if (!isset($programa[$idioma])) {
        $idioma = 'English';
    }
    $lanzamiento = ucfirst(strtolower($campana['tipo_de_lanzamiento']));
    $asunto = ($asuntos[$lanzamiento] ?? $asuntos['Single'])[$idioma];
    $mediaTraducido = ($traduccionesMedia[$mediaType] ?? $programa)[$idioma];
    $mensaje = obtenerMensaje($idioma,$mediaTraducido,$campana['enlace']);
    $mensajesParaEnviar[] = [
        'id_enviado'=>$contacto['id'],
        'id_contacto'=>$contacto['id_contacto'],
        'intentos'=>(int) $contacto['intentos'],
        'destinatario'=>(string) $contacto['email'],
        'nombre'=>$contacto['name'],
        'asunto'=>$asunto,
        'mensaje'=>$mensaje
    ];
}

// ============================================
// configurar phpmailer y empezar a enviar
// ============================================
$mail = new PHPMailer(true);
// un correo que falla 3 veces queda como fallido (2) y la campaña sigue
const MAX_INTENTOS = 3;
// tantos rechazos seguidos ya no son cosa de los contactos: se pausa la campaña
const MAX_SEGUIDOS = 3;

function conectaSmtp($mail) {
    try {
        return $mail->smtpConnect();
    } catch (Exception $e) {
        return false;
    }
}

$enviados = [];
$errores = [];
$seguidos = rechazosPrevios($connec, $idCampana);
$isGmail = strpos($credenciales['smtp_host'],'gmail.com')!==false;

try{
    $mail->isSMTP();
    $mail->Host = $credenciales['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $credenciales['email'];
    $mail->Password = descifrar($credenciales['password']);
    $mail->SMTPSecure = $credenciales['encryption'];
    $mail->Port = $credenciales['smtp_port'];
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->setFrom($credenciales['email'],$credenciales['sender_name']);
    $mail->isHTML(true);
    if($isGmail){
        $mail->SMTPOptions = ['ssl'=>['verify_peer'=>false,'verify_peer_name'=>false,'allow_self_signed'=>true]];
    }

    foreach($mensajesParaEnviar as $index=>$item){
        try{
            $mail->clearAddresses();
            $mail->addAddress($item['destinatario']);
            $mail->Subject = $item['asunto'];
            $mail->Body = $item['mensaje'];
            $horaEnvio = date('Y-m-d H:i:s');
            if($mail->send()){
                $seguidos = 0;
                $enviados[] = ['email'=>$item['destinatario'],'nombre'=>$item['nombre']];
                // actualizar estado a enviado
                $sqlUpdate = "UPDATE enviados SET estado=1, fecha_envio=? WHERE id=?";
                $stmtUpdate = $connec->prepare($sqlUpdate);
                $stmtUpdate->bind_param("si",$horaEnvio,$item['id_enviado']);
                $stmtUpdate->execute();
                $stmtUpdate->close();
                registrarLog($connec, 'envio', 'ok', $idCampana, $item['id_contacto'], $item['destinatario']);
                error_log("Email enviado a: ".$item['destinatario']);
            }
        }catch(Exception $e){
            $errores[]=['email'=>$item['destinatario'],'error'=>$e->getMessage()];
            registrarLog($connec, 'envio', 'error', $idCampana, $item['id_contacto'], $item['destinatario'].': '.$e->getMessage());

            // sin conexión el fallo no es del contacto: se pausa y el resto sigue pendiente
            if (!conectaSmtp($mail)) {
                $motivo = motivoDeFallo($mail->ErrorInfo, $credenciales['smtp_host'], $credenciales['smtp_port']);
                pausarPorFallo($connec, $idCampana, "Se cortó el envío: $motivo");
                break;
            }
            // un reintento que vuelve a fallar es cosa de ese correo, no de la cuenta
            if ($item['intentos'] === 0 && ++$seguidos >= MAX_SEGUIDOS) {
                $detalle = mb_substr($e->getMessage(), 0, 200);
                pausarPorFallo($connec, $idCampana, "$seguidos correos seguidos rechazados. $detalle");
                break;
            }
            $stmtFallo = $connec->prepare("UPDATE enviados SET intentos = intentos + 1, estado = IF(intentos >= ?, 2, 0) WHERE id = ?");
            $maxIntentos = MAX_INTENTOS;
            $stmtFallo->bind_param("ii", $maxIntentos, $item['id_enviado']);
            $stmtFallo->execute();
            error_log("Error enviando a {$item['destinatario']}: ".$e->getMessage());
        }
        // pausas entre envios
        if($index+1<count($mensajesParaEnviar)){
            // con pausas tan largas el servidor puede cortar: se vuelve a entrar en cada correo
            $mail->smtpClose();
            if(!pausaHumana($connec, $idCampana)){ break; }
        }
    }
}catch(Exception $e){
    pausarPorFallo($connec, $idCampana, 'SMTP: '.$mail->ErrorInfo);
    error_log("Error SMTP general: ".$mail->ErrorInfo);
    $errores[]=['error'=>$mail->ErrorInfo];
}

$connec->close();

// ============================================
// devolver respuesta json
// ============================================
echo json_encode([
    'success'=>true,
    'modo_prueba'=>modoPrueba(),
    'campana_id'=>$idCampana,
    'total_procesados'=>count($mensajesParaEnviar),
    'total_enviados'=>count($enviados),
    'enviados'=>$enviados,
    'errores'=>$errores
],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);

?>