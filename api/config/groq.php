<?php
// Llamadas a Groq. Si un token no sirve o llegó a su tope, sigue el siguiente.

Dotenv\Dotenv::createImmutable(__DIR__ . '/../bandeja')->safeLoad();

// Todos los tokens llegaron a su tope: hay que esperar
class EsperaGroq extends RuntimeException {
    public function __construct(public int $segundos) {
        parent::__construct("Groq pide esperar $segundos s");
    }
}

// Los de $primero van antes. Cada modelo tiene su propio cupo, así que un token sirve para la bandeja y para las fichas.
function tokensGroq($primero) {
    $nombres = array_unique([...$primero, 'TOKENS_GROQ_1', 'TOKENS_GROQ_2', 'TOKENS_GROQ_FICHAS']);
    return array_values(array_unique(array_filter(array_map(fn($n) => trim($_ENV[$n] ?? ''), $nombres))));
}

// Devuelve el texto que contestó el modelo
function llamarGroq($modelo, $primero, $instrucciones, $mensaje, $opciones = [], $segundos = 20) {
    $tokens = tokensGroq($primero);
    if (!$tokens) {
        throw new RuntimeException('Faltan los tokens de Groq en el archivo .env');
    }
    $esperas = [];
    $fallo = null;
    foreach ($tokens as $token) {
        try {
            return llamarConToken($token, $modelo, $instrucciones, $mensaje, $opciones, $segundos);
        } catch (EsperaGroq $e) {
            $esperas[] = $e->segundos;
        } catch (RuntimeException $e) {
            $fallo = $e;
        }
    }
    throw $esperas ? new EsperaGroq(min($esperas)) : $fallo;
}

function llamarConToken($token, $modelo, $instrucciones, $mensaje, $opciones, $segundos) {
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
        CURLOPT_POSTFIELDS => json_encode($opciones + [
            'model' => $modelo,
            'messages' => [
                ['role' => 'system', 'content' => $instrucciones],
                ['role' => 'user', 'content' => $mensaje],
            ],
            'temperature' => 0.1,
            // este modelo razona antes de responder y eso también gasta tokens
            'reasoning_effort' => 'low',
            'include_reasoning' => false,
        ], JSON_INVALID_UTF8_SUBSTITUTE),
    ]);
    $cuerpo = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $corte = curl_error($ch);
    curl_close($ch);

    if ($codigo === 429) {
        throw new EsperaGroq($espera);
    }
    $r = json_decode((string) $cuerpo, true);
    $texto = $r['choices'][0]['message']['content'] ?? null;
    if ($codigo !== 200 || !is_string($texto)) {
        $detalle = new RuntimeException($corte ?: ($r['error']['message'] ?? '') ?: "error $codigo");
        throw new RuntimeException(match (true) {
            $corte !== '' => 'No se pudo conectar con Groq',
            $codigo === 401 => 'Groq no acepta los tokens',
            default => 'Groq no pudo hacerlo ahora. Vuelve a intentarlo',
        }, 0, $detalle);
    }
    return trim($texto);
}
