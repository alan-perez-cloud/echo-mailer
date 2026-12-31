# Cierra los avisos de Windows que aparecen solos en la máquina de GitHub (p. ej. "System Properties" por el archivo
# de paginación). Busca las ventanas por su título y les envía "cerrar"; repite unos segundos por si aparecen tarde.
param([int]$Segundos = 8)

Add-Type -TypeDefinition @'
using System;
using System.Text;
using System.Collections.Generic;
using System.Runtime.InteropServices;
public static class Avisos {
    delegate bool EnumProc(IntPtr h, IntPtr p);
    [DllImport("user32.dll")] static extern bool EnumWindows(EnumProc f, IntPtr p);
    [DllImport("user32.dll", CharSet = CharSet.Unicode)] static extern int GetWindowText(IntPtr h, StringBuilder s, int n);
    [DllImport("user32.dll")] static extern bool IsWindowVisible(IntPtr h);
    [DllImport("user32.dll")] static extern bool PostMessage(IntPtr h, uint m, IntPtr w, IntPtr l);
    public static List<string> Cerrar(string[] titulos) {
        var cerradas = new List<string>();
        EnumWindows((h, p) => {
            if (!IsWindowVisible(h)) return true;
            var sb = new StringBuilder(256);
            GetWindowText(h, sb, 256);
            string t = sb.ToString();
            foreach (var x in titulos) {
                if (t.IndexOf(x, StringComparison.OrdinalIgnoreCase) >= 0) {
                    PostMessage(h, 0x0010, IntPtr.Zero, IntPtr.Zero); // WM_CLOSE
                    cerradas.Add(t);
                }
            }
            return true;
        }, IntPtr.Zero);
        return cerradas;
    }
}
'@ -ErrorAction SilentlyContinue

$titulos = @('System Properties', 'Propiedades del sistema', 'Performance Options', 'Opciones de rendimiento', 'Virtual Memory', 'Memoria virtual', 'Server Manager')
$fin = (Get-Date).AddSeconds($Segundos)
while ((Get-Date) -lt $fin) {
    [Avisos]::Cerrar($titulos) | ForEach-Object { "Aviso cerrado: $_" }
    Start-Sleep -Milliseconds 500
}
