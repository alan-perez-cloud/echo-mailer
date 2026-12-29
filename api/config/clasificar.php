<?php
// Clasifica los mensajes sin revisar de una campaña. Lo usan el botón de la bandeja y el cron.
require_once __DIR__ . '/groq.php';

// si Groq lo retira: https://console.groq.com/docs/deprecations
const MODELO_GROQ = 'openai/gpt-oss-20b';

const PROMPT_IA = "Eres un analizador de respuestas a campañas de mailing de música. Debes responder solo con 4 números separados por comas: estado,audio,video,ficha.
Reglas:
- estado = 0 → el mensaje solicita explícitamente al menos uno de audio, video o ficha (archivos de difusión).  
- estado = 2 → el mensaje NO solicita archivos de difusión, o solicita contratos, permisos, revisión manual, formularios u otras gestiones administrativas; entonces audio=0, video=0, ficha=0.  
- audio = 1 → solicita específicamente audio para difusión; 0 = no.  
- video = 1 → solicita específicamente video para difusión; 0 = no.  
- ficha = 1 → solicita específicamente historia de la banda, ficha técnica, press kit o biografía; 0 = no.  
**Importante:** si estado=0 **nunca deben ir mas de 2 archivos en 0**. 
**Importante:** el resultado final nunca debe ser 0,0,0,0 **.
*Importante:** si estado=2 **los 3 archivos deben estar en 0**. 
***Importante:** si mencionan algun formato de video o 4k, mov, avi, mp4 entonces estan pidiendo video → 0,0,1,0 **. 
Ignora opiniones neutrales y negativas, insultos, comentarios generales negativos o solicitudes de contratos/permisos.  
Ejemplos:
- \"Quiero la biografía del grupo\" → 0,0,0,1  
- \"Envíen audio y video\" → 0,1,1,0  
- \"Gracias, para transmitir necesitamos que firmen unos contratos\" → 2,0,0,0  
- \"Necesitamos que nos autoricen a difundir su música\" → 2,0,0,0  
- \"Mete al orto tu música\" → 2,0,0,0 
  - \"Аха-ха, какие же мы дурачки\" → 2,0,0,0
- \"Hola, no comprendí, hablas rumano?\" → 2,0,0,0";

// Devuelve [estado, audio, video, ficha]. Si Groq no contesta lanza una excepción: aquí nunca se adivina.
function analizarMensaje($mensaje) {
    $texto = llamarGroq(MODELO_GROQ, ['TOKENS_GROQ_1', 'TOKENS_GROQ_2'], PROMPT_IA, mb_substr($mensaje, 0, 6000), [
        'max_completion_tokens' => 1024,
    ]);
    if (!preg_match('/^([02]),([01]),([01]),([01])$/', str_replace(' ', '', $texto), $m)) {
        return [2, 0, 0, 0];
    }
    [, $estado, $audio, $video, $ficha] = array_map('intval', $m);
    // responder sin saber qué pidió no sirve: que lo mire una persona
    if ($estado === 2 || !($audio || $video || $ficha)) {
        return [2, 0, 0, 0];
    }
    return [0, $audio, $video, $ficha];
}

// Devuelve cuántos clasificó, cuántos quedan y por qué se detuvo, si se detuvo
function clasificarCampana($con, $id_campana) {
    $stmt = $con->prepare("SELECT id, id_contacto, mensaje FROM bandejas_campaña WHERE id_campaña = ? AND estado IS NULL ORDER BY id");
    $stmt->execute([$id_campana]);
    $mensajes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // solo si sigue sin revisar: alguien pudo resolverlo a mano mientras tanto
    $guardar = $con->prepare("UPDATE bandejas_campaña SET estado = ?, inc_audio = ?, inc_video = ?, inc_ficha = ? WHERE id = ? AND estado IS NULL");
    $listos = 0;
    $fallo = null;
    foreach ($mensajes as $m) {
        try {
            [$estado, $audio, $video, $ficha] = analizarMensaje((string) $m['mensaje']);
        } catch (RuntimeException $e) {
            // los que faltan siguen en Pendiente y se intentan en la próxima pasada
            $fallo = $e->getMessage();
            $quedan = count($mensajes) - $listos;
            registrarLog($con, 'clasificacion', 'error', $id_campana, $m['id_contacto'],
                "$fallo. Quedan $quedan mensajes en Pendiente" . ($e->getPrevious() ? '. ' . $e->getPrevious()->getMessage() : ''));
            break;
        }
        $guardar->execute([$estado, $audio, $video, $ficha, $m['id']]);
        $listos++;
        registrarLog($con, 'clasificacion', 'ok', $id_campana, $m['id_contacto'], "estado=$estado audio=$audio video=$video ficha=$ficha");
    }
    return ['listos' => $listos, 'quedan' => count($mensajes) - $listos, 'fallo' => $fallo];
}
