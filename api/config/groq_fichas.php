<?php
// Traducción y ortografía de las fichas con Groq.

Dotenv\Dotenv::createImmutable(__DIR__ . '/../bandeja')->safeLoad();

// otro modelo que el de la bandeja: en Groq cada uno tiene su propio cupo diario
const MODELO_FICHAS = 'openai/gpt-oss-120b';

const IDIOMAS_FICHA = [
    'esp' => 'español', 'fr' => 'francés', 'en' => 'inglés', 'ru' => 'ruso',
    'uk' => 'ucraniano', 'ko' => 'coreano', 'jp' => 'japonés',
];

// Groq pide esperar cuando se pasa el cupo por minuto
class EsperaGroq extends RuntimeException {
    public function __construct(public int $segundos) {
        parent::__construct("Groq pide esperar $segundos s");
    }
}

// Si un token llega a su tope, sigue el siguiente. Solo se espera cuando todos llegaron.
// Los de la bandeja sirven de relevo sin quitarle cupo, porque ella usa otro modelo.
function pedirGroq($instrucciones, $datos, $segundos) {
    $tokens = array_unique(array_filter([
        $_ENV['TOKENS_GROQ_FICHAS'] ?? '',
        $_ENV['TOKENS_GROQ_1'] ?? '',
        $_ENV['TOKENS_GROQ_2'] ?? '',
    ]));
    if (!$tokens) {
        throw new RuntimeException('Falta TOKENS_GROQ_FICHAS en el archivo .env');
    }
    $esperas = [];
    foreach ($tokens as $token) {
        try {
            return pedirConToken($token, $instrucciones, $datos, $segundos);
        } catch (EsperaGroq $e) {
            $esperas[] = $e->segundos;
        }
    }
    throw new EsperaGroq(min($esperas));
}

function pedirConToken($token, $instrucciones, $datos, $segundos) {
    $espera = 20;
    $ch = curl_init($_ENV['GROQ_URL'] ?? 'https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => $segundos,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', "Authorization: Bearer $token"],
        CURLOPT_HEADERFUNCTION => function ($ch, $linea) use (&$espera) {
            if (preg_match('/^retry-after:\s*([\d.]+)/i', $linea, $m)) {
                $espera = (int) ceil($m[1]);
            }
            return strlen($linea);
        },
        CURLOPT_POSTFIELDS => json_encode([
            'model' => MODELO_FICHAS,
            'messages' => [
                ['role' => 'system', 'content' => $instrucciones],
                ['role' => 'user', 'content' => json_encode($datos, JSON_UNESCAPED_UNICODE)],
            ],
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.2,
            'reasoning_effort' => 'low',
            'include_reasoning' => false,
            'max_completion_tokens' => 4000,
        ]),
    ]);
    $cuerpo = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $fallo = curl_error($ch);
    curl_close($ch);

    if ($codigo === 429) {
        throw new EsperaGroq($espera);
    }
    $r = json_decode((string) $cuerpo, true);
    if ($codigo !== 200) {
        $detalle = new RuntimeException($fallo ?: ($r['error']['message'] ?? '') ?: "error $codigo");
        throw new RuntimeException(match (true) {
            $fallo !== '' => 'No se pudo conectar con Groq',
            $codigo === 401 => 'Groq no acepta el token de las fichas',
            default => 'Groq no pudo hacerlo ahora. Vuelve a intentarlo',
        }, 0, $detalle);
    }
    $contenido = json_decode($r['choices'][0]['message']['content'] ?? '', true);
    if (!is_array($contenido)) {
        throw new RuntimeException('Groq devolvió una respuesta que no se entiende');
    }
    return $contenido;
}

// $textos es una lista. Devuelve la lista traducida, en el mismo orden.
function traducirTextos($textos, $de, $a, $nombres) {
    $numerados = [];
    foreach ($textos as $i => $t) {
        $numerados['t' . ($i + 1)] = $t;
    }
    $r = pedirGroq(
        'Traduces la ficha de un grupo de música para radios y prensa. Del ' . IDIOMAS_FICHA[$de] . ' al ' . IDIOMAS_FICHA[$a] . '.
Recibes un JSON y devuelves solo un JSON con las mismas claves y cada texto traducido.
Tono natural y profesional, como lo escribiría un periodista musical nativo. No agregues ni quites información.
Deja escritos igual, con sus mismas letras, los nombres de personas, grupos, discos, canciones, festivales, salas, medios e instrumentos de marca. Las ciudades y países sí se traducen.
Aunque el idioma use otro alfabeto, esos nombres van con letras latinas dentro de la frase. Ejemplo en coreano: "productor de Hilda Matilda" → "Hilda Matilda 프로듀서". Ejemplo en ruso: "ex Los Palmas" → "экс-участник Los Palmas".
Nombres que no se tocan: ' . implode('; ', $nombres) . '.
Conserva los saltos de línea y los números.',
        $numerados,
        90
    );
    $listos = [];
    foreach (array_keys($numerados) as $clave) {
        $t = trim(is_string($r[$clave] ?? null) ? $r[$clave] : '');
        if ($t === '') {
            throw new RuntimeException('La traducción llegó incompleta');
        }
        $listos[] = $t;
    }
    return $listos;
}

// Groq solo señala las faltas. El cambio se hace aquí, para que nunca reescriba un texto.
function corregirTexto($texto, $idioma, $nombres) {
    $r = pedirGroq(
        'Revisas la ortografía de un texto en ' . IDIOMAS_FICHA[$idioma] . '. Señala solo faltas de ortografía, tildes y letras cambiadas.
No cambies el estilo, ni las palabras, ni la puntuación. No señales nombres propios, marcas ni palabras de otro idioma.
Devuelve solo un JSON: {"faltas":[{"mal":"palabra tal como está","bien":"palabra corregida"}]}. Sin faltas: {"faltas":[]}.',
        ['texto' => $texto],
        20
    );
    $intocables = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(implode(' ', $nombres)), -1, PREG_SPLIT_NO_EMPTY);
    $cambios = [];
    foreach (is_array($r['faltas'] ?? null) ? $r['faltas'] : [] as $f) {
        $mal = is_string($f['mal'] ?? null) ? trim($f['mal']) : '';
        $bien = is_string($f['bien'] ?? null) ? trim($f['bien']) : '';
        if ($mal === '' || $bien === '' || $mal === $bien || in_array(mb_strtolower($mal), $intocables, true)) {
            continue;
        }
        // una mayúscula en medio de la frase es un nombre
        $palabra = '(?<![\p{L}\p{N}])' . preg_quote($mal, '/') . '(?![\p{L}\p{N}])';
        if (preg_match('/^\p{Lu}/u', $mal) && preg_match("/[\p{L}\p{N},;:]\s+$palabra/u", $texto)) {
            continue;
        }
        $nuevo = preg_replace_callback("/$palabra/u", fn() => $bien, $texto, -1, $veces);
        if ($veces) {
            $texto = $nuevo;
            $cambios[] = ['mal' => $mal, 'bien' => $bien];
        }
    }
    return ['texto' => $texto, 'cambios' => $cambios];
}
