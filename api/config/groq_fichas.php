<?php
// Traducción y ortografía de las fichas con Groq.

require_once __DIR__ . '/groq.php';

// otro modelo que el de la bandeja: en Groq cada uno tiene su propio cupo diario
const MODELO_FICHAS = 'openai/gpt-oss-120b';

const IDIOMAS_FICHA = [
    'esp' => 'español', 'fr' => 'francés', 'en' => 'inglés', 'ru' => 'ruso',
    'uk' => 'ucraniano', 'ko' => 'coreano', 'jp' => 'japonés',
];

function pedirGroq($instrucciones, $datos, $segundos) {
    $texto = llamarGroq(MODELO_FICHAS, ['TOKENS_GROQ_FICHAS'], $instrucciones, json_encode($datos, JSON_UNESCAPED_UNICODE), [
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0.2,
        'max_completion_tokens' => 4000,
    ], $segundos);
    $contenido = json_decode($texto, true);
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
