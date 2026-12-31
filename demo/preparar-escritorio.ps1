# Deja el escritorio de la máquina de GitHub como un Windows real: 1920 × 1080, fondo propio, barra de tareas
# azul petróleo oscuro, sin íconos ni ventanas sueltas. Solo para grabar el video de demostración.
$ErrorActionPreference = 'Continue'

Add-Type -TypeDefinition @'
using System;
using System.Runtime.InteropServices;
public static class Pantalla {
    [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Ansi)]
    public struct DEVMODE {
        [MarshalAs(UnmanagedType.ByValTStr, SizeConst = 32)] public string dmDeviceName;
        public short dmSpecVersion, dmDriverVersion, dmSize, dmDriverExtra;
        public int dmFields, dmPositionX, dmPositionY, dmDisplayOrientation, dmDisplayFixedOutput;
        public short dmColor, dmDuplex, dmYResolution, dmTTOption, dmCollate;
        [MarshalAs(UnmanagedType.ByValTStr, SizeConst = 32)] public string dmFormName;
        public short dmLogPixels;
        public int dmBitsPerPel, dmPelsWidth, dmPelsHeight, dmDisplayFlags, dmDisplayFrequency;
        public int dmICMMethod, dmICMIntent, dmMediaType, dmDitherType, dmReserved1, dmReserved2, dmPanningWidth, dmPanningHeight;
    }
    [DllImport("user32.dll")] static extern int EnumDisplaySettings(string d, int m, ref DEVMODE dm);
    [DllImport("user32.dll")] static extern int ChangeDisplaySettings(ref DEVMODE dm, int f);
    [DllImport("user32.dll", CharSet = CharSet.Auto)] public static extern int SystemParametersInfo(int a, int p, string v, int f);
    [DllImport("user32.dll")] public static extern bool ShowWindow(IntPtr h, int c);
    public static int Resolucion(int w, int h) {
        DEVMODE dm = new DEVMODE();
        dm.dmSize = (short)Marshal.SizeOf(typeof(DEVMODE));
        EnumDisplaySettings(null, -1, ref dm);
        dm.dmPelsWidth = w; dm.dmPelsHeight = h; dm.dmFields = 0x80000 | 0x100000;
        return ChangeDisplaySettings(ref dm, 1);
    }
}
'@

"Resolución: " + [Pantalla]::Resolucion(1920, 1080)

function Dword([string]$ruta, [string]$nombre, [uint32]$valor) {
    if (-not (Test-Path $ruta)) { New-Item -Path $ruta -Force | Out-Null }
    $v = [BitConverter]::ToInt32([BitConverter]::GetBytes($valor), 0)
    New-ItemProperty -Path $ruta -Name $nombre -Value $v -PropertyType DWord -Force | Out-Null
}

# Color de acento #1B2B30 (en los DWORD va como ABGR) en la barra de tareas, con el tema oscuro del sistema
$abgr = [uint32]0xFF302B1B
$tema = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Themes\Personalize'
Dword $tema 'SystemUsesLightTheme' 0
Dword $tema 'AppsUseLightTheme' 1
Dword $tema 'ColorPrevalence' 1
Dword $tema 'EnableTransparency' 0
$dwm = 'HKCU:\Software\Microsoft\Windows\DWM'
Dword $dwm 'AccentColor' $abgr
Dword $dwm 'ColorizationColor' ([uint32]0xC41B2B30)
Dword $dwm 'ColorPrevalence' 0
$acento = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Explorer\Accent'
if (-not (Test-Path $acento)) { New-Item -Path $acento -Force | Out-Null }
$paleta = [byte[]](1..8 | ForEach-Object { 0x1B, 0x2B, 0x30, 0x00 })
New-ItemProperty -Path $acento -Name 'AccentPalette' -Value $paleta -PropertyType Binary -Force | Out-Null
Dword $acento 'AccentColorMenu' $abgr
Dword $acento 'StartColorMenu' $abgr

# Escritorio limpio: sin íconos, sin buscador ni vista de tareas en la barra
$avanzado = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Explorer\Advanced'
Dword $avanzado 'HideIcons' 1
Dword $avanzado 'ShowTaskViewButton' 0
Dword $avanzado 'TaskbarDa' 0
Dword 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Search' 'SearchboxTaskbarMode' 0

# Hora de Lima y sin el texto de versión de Windows en el escritorio
tzutil /s "SA Pacific Standard Time"
Set-Culture es-PE
Set-ItemProperty 'HKCU:\Control Panel\International' -Name sShortTime -Value 'HH:mm'
Set-ItemProperty 'HKCU:\Control Panel\International' -Name sTimeFormat -Value 'HH:mm:ss'
Set-ItemProperty 'HKCU:\Control Panel\International' -Name sShortDate -Value 'dd/MM/yyyy'
Set-ItemProperty 'HKCU:\Control Panel\Desktop' -Name PaintDesktopVersion -Value 0 -Type DWord

# Fondo de pantalla (rellenar)
$fondo = Join-Path $PSScriptRoot 'fondo.jpg'
$destino = "$env:PUBLIC\Pictures\fondo.jpg"
Copy-Item $fondo $destino -Force
Set-ItemProperty 'HKCU:\Control Panel\Desktop' -Name WallpaperStyle -Value '10'
Set-ItemProperty 'HKCU:\Control Panel\Desktop' -Name TileWallpaper -Value '0'
"Fondo: " + [Pantalla]::SystemParametersInfo(20, 0, $destino, 3)

# Sin Server Manager ni avisos del primer uso de Edge
Get-Process ServerManager -ErrorAction SilentlyContinue | Stop-Process -Force
Disable-ScheduledTask -TaskPath '\Microsoft\Windows\Server Manager\' -TaskName 'ServerManager' -ErrorAction SilentlyContinue | Out-Null
$edge = 'HKLM:\SOFTWARE\Policies\Microsoft\Edge'
Dword $edge 'HideFirstRunExperience' 1
Dword $edge 'DefaultBrowserSettingEnabled' 0
Dword $edge 'PromotionalTabsEnabled' 0
Dword $edge 'ShowRecommendationsEnabled' 0
Dword $edge 'BrowserSignin' 0
Dword $edge 'StartupBoostEnabled' 0
Dword $edge 'RestoreOnStartup' 5
Dword $edge 'HideRestoreDialogEnabled' 1

# Reiniciar el explorador para aplicar la barra y los íconos
Get-Process explorer -ErrorAction SilentlyContinue | Stop-Process -Force
Start-Sleep -Seconds 3
if (-not (Get-Process explorer -ErrorAction SilentlyContinue)) { Start-Process explorer.exe }
Start-Sleep -Seconds 6
# Cerrar ventanas del explorador que se hayan abierto
(New-Object -ComObject Shell.Application).Windows() | ForEach-Object { $_.Quit() }
Start-Sleep -Seconds 2
# La consola del agente de GitHub queda abierta: se oculta (sin cerrarla) para que no salga en el video
Get-Process WindowsTerminal, OpenConsole, conhost, cmd, powershell, pwsh -ErrorAction SilentlyContinue |
    Where-Object { $_.MainWindowHandle -ne 0 } |
    ForEach-Object { "Ocultando: $($_.ProcessName) '$($_.MainWindowTitle)'"; [Pantalla]::ShowWindow($_.MainWindowHandle, 0) | Out-Null }
& (Join-Path $PSScriptRoot 'cerrar-avisos.ps1') -Segundos 10
"Escritorio listo"
