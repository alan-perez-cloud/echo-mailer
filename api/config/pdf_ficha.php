<?php
// Convierte una ficha en PDF con el Chrome, Brave o Edge del equipo, sin abrir ventana.

const CARPETA_PDF = __DIR__ . '/../fichas/pdf/';

function buscarNavegador() {
    $programas = [
        'Google/Chrome/Application/chrome.exe',
        'BraveSoftware/Brave-Browser/Application/brave.exe',
        'Microsoft/Edge/Application/msedge.exe',
    ];
    $lugares = [$_ENV['CHROME'] ?? ''];
    foreach ($programas as $p) {
        // en Windows se instalan para todos o solo para un usuario
        array_push($lugares, "C:/Program Files/$p", "C:/Program Files (x86)/$p", ...(glob("C:/Users/*/AppData/Local/$p") ?: []));
    }
    array_push($lugares, '/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser');
    foreach ($lugares as $l) {
        if ($l !== '' && @is_file($l)) {
            return $l;
        }
    }
    throw new RuntimeException('No se encontró Chrome, Brave ni Edge para crear el PDF');
}

// El panel solo puede ser el de este mismo equipo, o el que diga URL_PANEL
function direccionPanel() {
    if (!empty($_ENV['URL_PANEL'])) {
        return rtrim(trim(explode(',', $_ENV['URL_PANEL'])[0]), '/');
    }
    $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
    $aqui = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    if (!$aqui || parse_url($origen, PHP_URL_HOST) !== $aqui) {
        throw new RuntimeException('Falta URL_PANEL en el archivo .env');
    }
    return $origen;
}

function borrarCarpeta($carpeta) {
    foreach (@scandir($carpeta) ?: [] as $f) {
        if ($f !== '.' && $f !== '..') {
            is_dir("$carpeta/$f") && !is_link("$carpeta/$f") ? borrarCarpeta("$carpeta/$f") : @unlink("$carpeta/$f");
        }
    }
    @rmdir($carpeta);
}

// Lo mínimo para darle órdenes a Chrome por su canal local (WebSocket)
class Navegador {
    private $canal;
    private $numero = 0;

    public function __construct(string $direccion, private float $limite) {
        $d = parse_url($direccion);
        $this->canal = @stream_socket_client("tcp://{$d['host']}:{$d['port']}", $n, $error, 5) ?: throw new RuntimeException($error);
        $clave = base64_encode(random_bytes(16));
        fwrite($this->canal, "GET {$d['path']} HTTP/1.1\r\nHost: {$d['host']}:{$d['port']}\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: $clave\r\nSec-WebSocket-Version: 13\r\n\r\n");
        while (($linea = fgets($this->canal)) !== false && trim($linea) !== '');
    }

    public function pedir($metodo, $datos = []) {
        $texto = json_encode(['id' => ++$this->numero, 'method' => $metodo, 'params' => (object) $datos]);
        $largo = strlen($texto);
        $mascara = random_bytes(4);
        $cabecera = $largo < 126 ? chr(0x80 | $largo) : chr(0x80 | 126) . pack('n', $largo);
        fwrite($this->canal, "\x81$cabecera$mascara" . ($texto ^ str_pad('', $largo, $mascara)));
        do {
            $r = json_decode($this->mensaje(), true);
        } while (($r['id'] ?? 0) !== $this->numero);
        return $r['result'] ?? throw new RuntimeException($r['error']['message'] ?? $metodo);
    }

    private function mensaje() {
        $texto = '';
        do {
            [$a, $b] = array_values(unpack('C2', $this->leer(2)));
            $largo = $b & 127;
            $largo = $largo === 126 ? unpack('n', $this->leer(2))[1] : ($largo === 127 ? unpack('J', $this->leer(8))[1] : $largo);
            $parte = $largo ? $this->leer($largo) : '';
            if (($a & 15) < 8) {
                $texto .= $parte;
            }
        } while (!($a & 128) || ($a & 15) >= 8);
        return $texto;
    }

    private function leer($largo) {
        $datos = '';
        while (strlen($datos) < $largo) {
            stream_set_timeout($this->canal, max(1, (int) ($this->limite - microtime(true))));
            $parte = fread($this->canal, $largo - strlen($datos));
            if ($parte === false || $parte === '') {
                throw new RuntimeException('Chrome dejó de responder');
            }
            $datos .= $parte;
        }
        return $datos;
    }
}

// Repite hasta tener respuesta o pasarse del tiempo
function esperarA($que, $limite, $fallo) {
    while (!($r = $que())) {
        if (microtime(true) > $limite) {
            throw new RuntimeException($fallo);
        }
        usleep(150000);
    }
    return $r;
}

// Devuelve el nombre del archivo creado
function crearPdf($con, $campana, $idioma, $grupo) {
    // Chrome abre la ficha con una llave propia que dura lo que tarda el PDF
    $llave = abrirSesion($con, usuarioActual($con)['id'], '+3 minutes');
    $url = direccionPanel() . "/ficha-pdf/$campana/$idioma#$llave";
    $archivo = nombreLimpio($grupo, 'Ficha') . "-$idioma-" . bin2hex(random_bytes(5)) . '.pdf';
    // perfil aparte, para no chocar con el navegador que esté abierto
    $perfil = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'echo-pdf-' . bin2hex(random_bytes(5));
    $orden = [
        buscarNavegador(), '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
        '--disable-extensions', "--user-data-dir=$perfil", '--remote-debugging-port=0',
    ];
    if (function_exists('posix_getuid') && posix_getuid() === 0) {
        $orden[] = '--no-sandbox';
    }
    $orden[] = $url;

    set_time_limit(180);
    $limite = microtime(true) + 60;
    $salida = tempnam(sys_get_temp_dir(), 'echo');
    $proceso = proc_open($orden, [['pipe', 'r'], ['file', $salida, 'w'], ['file', $salida, 'a']], $tubos, null, null, ['bypass_shell' => true]);
    $chrome = null;
    try {
        if (!$proceso) {
            throw new RuntimeException('Chrome no abrió');
        }
        $puerto = esperarA(fn() => (int) strtok((string) @file_get_contents("$perfil/DevToolsActivePort"), "\n"), $limite, 'Chrome no abrió');
        $pagina = esperarA(function () use ($puerto) {
            // con curl: Chrome deja abierta la conexión y file_get_contents esperaría un minuto
            $ch = curl_init("http://127.0.0.1:$puerto/json/list");
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_PROXY => '']);
            $paginas = json_decode((string) curl_exec($ch), true) ?: [];
            curl_close($ch);
            return array_values(array_filter($paginas, fn($p) => $p['type'] === 'page' && str_contains($p['url'], '/ficha-pdf/')))[0]['webSocketDebuggerUrl'] ?? null;
        }, $limite, 'Chrome no abrió la ficha');
        $chrome = new Navegador($pagina, $limite + 20);
        esperarA(
            fn() => $chrome->pedir('Runtime.evaluate', ['expression' => 'document.documentElement.dataset.lista'])['result']['value'] ?? null,
            $limite,
            'La ficha no terminó de cargar'
        );
        $pdf = base64_decode($chrome->pedir('Page.printToPDF', [
            'printBackground' => true,
            // A4 en pulgadas, apenas menor que la hoja para que el color llegue al borde
            'paperWidth' => 793 / 96, 'paperHeight' => 1122 / 96,
            'marginTop' => 0, 'marginBottom' => 0, 'marginLeft' => 0, 'marginRight' => 0,
        ])['data'] ?? '');
        if (!str_starts_with($pdf, '%PDF') || file_put_contents(CARPETA_PDF . $archivo, $pdf) === false) {
            throw new RuntimeException('El archivo no se pudo guardar');
        }
    } catch (RuntimeException $e) {
        $detalle = $e->getMessage() . '. ' . substr((string) @file_get_contents($salida), -400);
        throw new RuntimeException('No se pudo crear el PDF. Vuelve a intentarlo', 0, new RuntimeException($detalle));
    } finally {
        try {
            $chrome?->pedir('Browser.close');
        } catch (Throwable) {
            // al cerrarse puede cortar antes de contestar
        }
        for ($i = 0; $proceso && $i < 25 && proc_get_status($proceso)['running']; $i++) {
            usleep(200000);
        }
        if ($proceso) {
            // en Windows hay que cerrar también las ventanas invisibles que abrió
            $estado = proc_get_status($proceso);
            if ($estado['running'] && PHP_OS_FAMILY === 'Windows') {
                exec("taskkill /F /T /PID {$estado['pid']} >NUL 2>&1");
            }
            proc_terminate($proceso);
            proc_close($proceso);
        }
        cerrarSesion($con, $llave);
        @unlink($salida);
        borrarCarpeta($perfil);
    }
    return $archivo;
}
