# Levanta Echo en esta máquina, hace el primer inicio fuera del video y graba el recorrido.
$ErrorActionPreference = 'Continue'
New-Item -ItemType Directory -Force salida | Out-Null
$env:Path = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + $env:Path

# MariaDB, la misma que usa el servidor
$bin = Get-ChildItem 'C:\Program Files\MariaDB*\bin' -Directory -ErrorAction SilentlyContinue | Select-Object -Last 1
if ($bin) { $env:Path = "$($bin.FullName);$env:Path" }
Get-Service *maria*, *mysql* -ErrorAction SilentlyContinue | Format-Table Name, Status
Get-Service *maria* -ErrorAction SilentlyContinue | Where-Object Status -ne 'Running' | Start-Service
$env:MYSQL = 'mysql -uroot -h127.0.0.1 --protocol=tcp'

# PHP con solo lo que Echo necesita
$php = Split-Path (Get-Command php).Source
if (-not (Test-Path "$php\ext")) { $php = Split-Path (php -r 'echo PHP_BINARY;') }
New-Item -ItemType Directory -Force trabajo\ini | Out-Null
@("extension_dir=`"$php\ext`"", 'extension=mysqli', 'extension=mbstring', 'extension=openssl', 'extension=fileinfo', 'extension=curl',
  'display_errors=0', 'display_startup_errors=0', 'date.timezone=America/Lima') | Set-Content trabajo\ini\php.ini -Encoding ascii
$env:PHPRC = (Resolve-Path trabajo\ini).Path
php -r 'echo PHP_VERSION, " ", function_exists(\"mysqli_connect\") ? "con" : "SIN", " mysqli\n";'
$env:PYTHONIOENCODING = 'utf-8'

python demo\base.py
if ($LASTEXITCODE) { exit 1 }

$oculta = @{ WindowStyle = 'Hidden'; PassThru = $true }
$servicios = @(
  (Start-Process php -ArgumentList '-S', '127.0.0.1:8080', '-t', 'trabajo' @oculta),
  (Start-Process python -ArgumentList 'demo\correo.py' @oculta),
  (Start-Process node -ArgumentList 'node_modules\vite\bin\vite.js', 'preview', '--port', '5173', '--host', '127.0.0.1' @oculta))
Start-Sleep -Seconds 4

python demo\recorrido.py primero 2>&1 | Tee-Object salida\primero.log
Get-Process msedge -ErrorAction SilentlyContinue | Stop-Process -Force
./demo/cerrar-avisos.ps1 -Segundos 6

$info = New-Object System.Diagnostics.ProcessStartInfo (Get-Command ffmpeg).Source
$info.Arguments = '-loglevel error -y -f gdigrab -framerate 30 -draw_mouse 1 -i desktop -c:v libx264 -preset ultrafast -crf 16 -pix_fmt yuv420p salida/crudo_grande.mp4'
$info.RedirectStandardInput = $true
$info.UseShellExecute = $false
$grabador = [System.Diagnostics.Process]::Start($info)
[DateTimeOffset]::Now.ToUnixTimeMilliseconds() | Set-Content salida\inicio.txt
Start-Sleep -Seconds 2
python demo\recorrido.py grabar 2>&1 | Tee-Object salida\recorrido.log
Start-Sleep -Seconds 1
$grabador.StandardInput.Write('q')
$grabador.WaitForExit(60000) | Out-Null
Get-Process msedge -ErrorAction SilentlyContinue | Stop-Process -Force
$servicios | Stop-Process -Force -ErrorAction SilentlyContinue

# más liviano para guardarlo en la rama (GitHub no acepta archivos de más de 100 MB)
ffmpeg -loglevel error -y -i salida/crudo_grande.mp4 -c:v libx264 -preset medium -crf 17 -pix_fmt yuv420p salida/crudo.mp4
Remove-Item salida\crudo_grande.mp4
Get-ChildItem salida | Format-Table Name, Length
