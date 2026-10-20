# Installe la ligne de commande Tchin dans %USERPROFILE%\.tchin\bin (Node 18+ requis). https://doc.wintg.group/tchin/outils-ia/#cli
$ErrorActionPreference = 'Stop'
if (-not (Get-Command node -ErrorAction SilentlyContinue)) { Write-Host 'Node.js 18+ est requis : https://nodejs.org'; exit 1 }
$bin = Join-Path $env:USERPROFILE '.tchin\bin'
New-Item -ItemType Directory -Force $bin | Out-Null
Invoke-WebRequest -UseBasicParsing https://tchin.tech/outils/tchin.js -OutFile (Join-Path $bin 'tchin.js')
Set-Content -Encoding ascii (Join-Path $bin 'tchin.cmd') '@node "%~dp0tchin.js" %*'
$chemin = [Environment]::GetEnvironmentVariable('Path', 'User')
if ($chemin -notlike "*$bin*") { [Environment]::SetEnvironmentVariable('Path', "$chemin;$bin", 'User'); Write-Host 'Ajoutee au PATH : ouvrez un NOUVEAU terminal.' }
Write-Host "OK - Tchin CLI installee : $bin"
Write-Host 'Ensuite :  tchin configurer --publique tchin_pk_... --secrete tchin_sk_...'
