# =========================================================
#  serve.ps1 - tiny static web server for this project
#  No dependencies. Works with Windows PowerShell 5.1
#
#  Usage:
#     powershell -ExecutionPolicy Bypass -File serve.ps1 -Port 8000
#     powershell -ExecutionPolicy Bypass -File serve.ps1 -Port 8000 -NoBrowser
#     powershell -ExecutionPolicy Bypass -File serve.ps1 -Port 8000 -Lan
# =========================================================
[CmdletBinding()]
param(
    [int]$Port = 8000,
    [string]$Root = "",
    [switch]$NoBrowser,
    [switch]$Lan
)

$ErrorActionPreference = "Stop"

# ---------- root folder ----------
if ([string]::IsNullOrWhiteSpace($Root)) {
    if ($PSScriptRoot) { $Root = $PSScriptRoot } else { $Root = (Get-Location).Path }
}
if (-not (Test-Path -LiteralPath $Root -PathType Container)) {
    Write-Host "[x] Folder not found: $Root" -ForegroundColor Red
    exit 1
}
$Root = (Resolve-Path -LiteralPath $Root).Path.TrimEnd('\')

if (-not (Test-Path -LiteralPath (Join-Path $Root "index.html"))) {
    Write-Host "[!] Warning: index.html was not found in $Root" -ForegroundColor Yellow
}

# ---------- mime types ----------
$MimeTypes = @{
    ".html"  = "text/html; charset=utf-8"
    ".htm"   = "text/html; charset=utf-8"
    ".css"   = "text/css; charset=utf-8"
    ".js"    = "application/javascript; charset=utf-8"
    ".mjs"   = "application/javascript; charset=utf-8"
    ".json"  = "application/json; charset=utf-8"
    ".md"    = "text/markdown; charset=utf-8"
    ".txt"   = "text/plain; charset=utf-8"
    ".xml"   = "application/xml; charset=utf-8"
    ".svg"   = "image/svg+xml"
    ".jpg"   = "image/jpeg"
    ".jpeg"  = "image/jpeg"
    ".png"   = "image/png"
    ".gif"   = "image/gif"
    ".webp"  = "image/webp"
    ".ico"   = "image/x-icon"
    ".bmp"   = "image/bmp"
    ".woff"  = "font/woff"
    ".woff2" = "font/woff2"
    ".ttf"   = "font/ttf"
    ".otf"   = "font/otf"
    ".eot"   = "application/vnd.ms-fontobject"
    ".mp4"   = "video/mp4"
    ".webm"  = "video/webm"
    ".mp3"   = "audio/mpeg"
    ".wav"   = "audio/wav"
    ".pdf"   = "application/pdf"
    ".zip"   = "application/zip"
}

# ---------- helpers ----------
function Write-Response {
    param(
        [System.IO.Stream]$Stream,
        [int]$StatusCode,
        [string]$StatusText,
        [string]$ContentType,
        [byte[]]$Body,
        [string]$Method
    )

    if ($null -eq $Body) { $Body = [byte[]]@() }

    $head = "HTTP/1.1 $StatusCode $StatusText`r`n" +
            "Content-Type: $ContentType`r`n" +
            "Content-Length: $($Body.Length)`r`n" +
            "Cache-Control: no-store, must-revalidate`r`n" +
            "Connection: close`r`n" +
            "`r`n"

    $headBytes = [System.Text.Encoding]::ASCII.GetBytes($head)
    $Stream.Write($headBytes, 0, $headBytes.Length)

    if ($Method -ne "HEAD" -and $Body.Length -gt 0) {
        $Stream.Write($Body, 0, $Body.Length)
    }
    $Stream.Flush()
}

function Send-Error {
    param(
        [System.IO.Stream]$Stream,
        [int]$Code,
        [string]$Text,
        [string]$Method
    )

    $html = "<!DOCTYPE html><html lang='fa' dir='rtl'><head><meta charset='utf-8'>" +
            "<title>$Code $Text</title>" +
            "<style>body{background:#23282c;color:#e6e6e6;font:16px Tahoma,sans-serif;" +
            "display:flex;align-items:center;justify-content:center;height:100vh;margin:0;text-align:center;direction:rtl}" +
            "h1{font-size:64px;color:#f1c40f;margin:0}a{color:#f1c40f}</style></head>" +
            "<body><div><h1>$Code</h1><p>$Text</p><p><a href='/'>بازگشت به صفحه اصلی</a></p></div></body></html>"

    $body = [System.Text.Encoding]::UTF8.GetBytes($html)
    Write-Response -Stream $Stream -StatusCode $Code -StatusText $Text `
        -ContentType "text/html; charset=utf-8" -Body $body -Method $Method
}

# ---------- pick a free port ----------
$endpoint = if ($Lan) { [System.Net.IPAddress]::Any } else { [System.Net.IPAddress]::Loopback }
$requestedPort = $Port
$listener = $null

for ($p = $Port; $p -lt ($Port + 20); $p++) {
    try {
        $probe = New-Object System.Net.Sockets.TcpListener($endpoint, $p)
        $probe.Start()
        $probe.Stop()
        $Port = $p
        $listener = New-Object System.Net.Sockets.TcpListener($endpoint, $p)
        $listener.Start()
        break
    }
    catch {
        continue
    }
}

if ($null -eq $listener) {
    Write-Host "[x] No free port found between $requestedPort and $($requestedPort + 19)." -ForegroundColor Red
    Write-Host "    Try another port, for example:  run.bat 3000" -ForegroundColor Yellow
    exit 1
}

$url = "http://localhost:$Port/"

Write-Host ""
Write-Host "============================================" -ForegroundColor DarkGray
Write-Host "  Server is running" -ForegroundColor Green
Write-Host "  Address : $url" -ForegroundColor Cyan
Write-Host "  Folder  : $Root" -ForegroundColor DarkGray
if ($Port -ne $requestedPort) {
    Write-Host "  Note    : port $requestedPort was busy, using $Port" -ForegroundColor Yellow
}
if ($Lan) {
    Write-Host "  Mode    : LAN (other devices can connect)" -ForegroundColor Yellow
}
Write-Host "  Stop    : press Ctrl + C" -ForegroundColor DarkGray
Write-Host "============================================" -ForegroundColor DarkGray
Write-Host ""

if (-not $NoBrowser) {
    try { Start-Process $url | Out-Null } catch { }
}

# ---------- request loop ----------
try {
    while ($true) {
        $client = $listener.AcceptTcpClient()
        $stream = $client.GetStream()
        $method = "GET"
        $rawPath = "/"

        try {
            # read headers (max 16 KB)
            $buffer = New-Object byte[] 16384
            $read = 0
            $received = 0
            $headerEnd = -1

            while ($received -lt $buffer.Length) {
                $read = $stream.Read($buffer, $received, $buffer.Length - $received)
                if ($read -le 0) { break }
                $received += $read
                $text = [System.Text.Encoding]::ASCII.GetString($buffer, 0, $received)
                $headerEnd = $text.IndexOf("`r`n`r`n")
                if ($headerEnd -ge 0) { break }
            }

            if ($received -eq 0) {
                $client.Close()
                continue
            }

            $requestText = [System.Text.Encoding]::ASCII.GetString($buffer, 0, $received)
            $firstLine = ($requestText -split "`r`n")[0]
            $parts = $firstLine -split " "

            if ($parts.Count -ge 2) {
                $method = $parts[0].ToUpperInvariant()
                $rawPath = $parts[1]
            }

            if ($method -ne "GET" -and $method -ne "HEAD") {
                Send-Error -Stream $stream -Code 405 -Text "Method Not Allowed" -Method $method
                Write-Host ("  {0,-6} {1}  ->  405" -f $method, $rawPath) -ForegroundColor Yellow
                continue
            }

            # strip query string / fragment, decode %20 etc.
            $pathOnly = $rawPath
            $q = $pathOnly.IndexOf("?")
            if ($q -ge 0) { $pathOnly = $pathOnly.Substring(0, $q) }
            $h = $pathOnly.IndexOf("#")
            if ($h -ge 0) { $pathOnly = $pathOnly.Substring(0, $h) }

            try {
                $pathOnly = [System.Uri]::UnescapeDataString($pathOnly)
            } catch { }

            $pathOnly = $pathOnly -replace "/", "\"
            if ($pathOnly.StartsWith("\")) { $pathOnly = $pathOnly.Substring(1) }

            $target = Join-Path $Root $pathOnly

            # folder -> index.html ; block path traversal
            if (Test-Path -LiteralPath $target -PathType Container) {
                $target = Join-Path $target "index.html"
            }

            $fullTarget = $null
            try {
                $fullTarget = [System.IO.Path]::GetFullPath($target)
            } catch { }

            if ($null -eq $fullTarget -or -not $fullTarget.StartsWith($Root, [System.StringComparison]::OrdinalIgnoreCase)) {
                Send-Error -Stream $stream -Code 403 -Text "Forbidden" -Method $method
                Write-Host ("  {0,-6} {1}  ->  403" -f $method, $rawPath) -ForegroundColor Yellow
                continue
            }

            if (-not (Test-Path -LiteralPath $fullTarget -PathType Leaf)) {
                Send-Error -Stream $stream -Code 404 -Text "File Not Found" -Method $method
                Write-Host ("  {0,-6} {1}  ->  404" -f $method, $rawPath) -ForegroundColor DarkYellow
                continue
            }

            $ext = [System.IO.Path]::GetExtension($fullTarget).ToLowerInvariant()
            $contentType = $MimeTypes[$ext]
            if ([string]::IsNullOrEmpty($contentType)) {
                $contentType = "application/octet-stream"
            }

            $body = [System.IO.File]::ReadAllBytes($fullTarget)
            Write-Response -Stream $stream -StatusCode 200 -StatusText "OK" `
                -ContentType $contentType -Body $body -Method $method

            Write-Host ("  {0,-6} {1}  ->  200" -f $method, $rawPath) -ForegroundColor DarkGreen
        }
        catch {
            try {
                Send-Error -Stream $stream -Code 500 -Text "Internal Server Error" -Method $method
            } catch { }
            Write-Host ("  {0,-6} {1}  ->  500  ({2})" -f $method, $rawPath, $_.Exception.Message) -ForegroundColor Red
        }
        finally {
            try { $stream.Dispose() } catch { }
            try { $client.Close() } catch { }
        }
    }
}
finally {
    try { $listener.Stop() } catch { }
    Write-Host ""
    Write-Host "Server stopped." -ForegroundColor DarkGray
}
