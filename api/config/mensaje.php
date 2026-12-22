<?php
// Lee el texto de un correo y lo devuelve en UTF-8, sin el mensaje citado

function leerMensaje($inbox, $numero) {
    $estructura = imap_fetchstructure($inbox, $numero);
    $parte = buscarParteTexto($estructura, 'PLAIN') ?? buscarParteTexto($estructura, 'HTML');
    if ($parte === null) {
        return '';
    }
    [$seccion, $info] = $parte;

    $texto = imap_fetchbody($inbox, $numero, $seccion);
    if ($info->encoding == ENCBASE64) {
        $texto = base64_decode($texto);
    } elseif ($info->encoding == ENCQUOTEDPRINTABLE) {
        $texto = quoted_printable_decode($texto);
    }

    $charset = 'UTF-8';
    foreach ($info->ifparameters ? $info->parameters : [] as $p) {
        if (strtolower($p->attribute) === 'charset') {
            $charset = $p->value;
        }
    }
    $texto = aUtf8($texto, $charset);

    if (strtoupper($info->subtype) === 'HTML') {
        $texto = preg_replace('#<(style|script|blockquote)\b.*?</\1>#is', '', $texto);
        $texto = preg_replace('#<br\s*/?>|</(p|div|tr)>#i', "\n", $texto);
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES, 'UTF-8');
    }

    return limpiarMensaje($texto);
}

function buscarParteTexto($parte, $subtipo, $seccion = '') {
    if ($parte->type == TYPEMULTIPART) {
        foreach ($parte->parts as $i => $hija) {
            $encontrada = buscarParteTexto($hija, $subtipo, ($seccion === '' ? '' : "$seccion.") . ($i + 1));
            if ($encontrada) {
                return $encontrada;
            }
        }
        return null;
    }
    $adjunto = $parte->ifdisposition && strtoupper($parte->disposition) === 'ATTACHMENT';
    if ($parte->type == TYPETEXT && !$adjunto && strtoupper($parte->subtype) === $subtipo) {
        return [$seccion === '' ? '1' : $seccion, $parte];
    }
    return null;
}

function aUtf8($texto, $charset) {
    $charset = strtoupper($charset);
    if ($charset === 'KS_C_5601-1987') {
        $charset = 'CP949';
    }
    if (!in_array($charset, ['UTF-8', 'US-ASCII', 'DEFAULT'])) {
        $convertido = @iconv($charset, 'UTF-8//IGNORE', $texto);
        if ($convertido !== false) {
            return $convertido;
        }
    }
    return mb_scrub($texto, 'UTF-8');
}

function decodificarAsunto($asunto) {
    $decodificado = @iconv_mime_decode($asunto, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
    return mb_substr(mb_scrub($decodificado === false ? $asunto : $decodificado, 'UTF-8'), 0, 255);
}

function limpiarMensaje($texto) {
    $texto = str_replace(["\r\n", "\r", "\u{00A0}", "\u{202F}"], ["\n", "\n", ' ', ' '], $texto);
    $texto = preg_replace('/^(Enviado desde|Sent from|Envoyé (depuis|de)) .*$/mu', '', $texto);

    // donde empieza el correo citado, en cualquiera de los idiomas
    $citas = [
        // fecha, hora y <correo>: (Gmail, Proton, Apple Mail)
        '/^[^\n]*\b(19|20)\d{2}[^\n]*\d{1,2}[:.]\d{2}[^\n]*(\n[^\n]*)?<[^>\n]+@[^>\n]+>[^\n]{0,30}[:\x{FF1A}]\s*$/mu',
        '/^[^\n]*(19|20)\d{2}\s*[年년][^\n]*\d{1,2}:\d{2}[^\n]*(\n[^\n]*)?<[^>\n]+@[^>\n]+>[^\n]{0,30}[:\x{FF1A}]\s*$/mu',
        '/^(On|El|Le) [^\n]*\d[^\n]*(\n[^\n]*)?(wrote|escribió|a écrit) ?:\s*$/mu',
        // cabeceras de Outlook
        '/^(From|De|От|Від|보낸 사람|差出人) ?[:\x{FF1A}] ?[^\n]*@[^\n]*$/mu',
        '/^-{2,} ?(Original Message|Mensaje original|Message d\'origine) ?-{2,}\s*$/miu',
        '/^_{10,}\s*$/m',
        '/^>/m',
        // firma
        '/^-- ?$/m',
    ];
    $corte = strlen($texto);
    foreach ($citas as $cita) {
        if (preg_match($cita, $texto, $m, PREG_OFFSET_CAPTURE)) {
            $corte = min($corte, $m[0][1]);
        }
    }
    $limpio = trim(substr($texto, 0, $corte));

    // si respondió debajo de la cita, quitar solo las líneas citadas
    if ($limpio === '') {
        $limpio = trim(preg_replace('/^>.*$/m', '', $texto));
    }
    return trim(preg_replace('/\n\s*\n/', "\n", $limpio));
}
