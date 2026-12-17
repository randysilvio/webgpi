# Bangun aplikasi SIM GPI Papua (Android .apk + Windows .exe) dari satu sumber versi: aplikasi/versi.json
#
# Cara membuat versi baru:
#   1. Ubah "versi" (mis. 1.0.1) dan naikkan "kode" (mis. 2) di aplikasi/versi.json, isi "catatan".
#   2. Jalankan:  powershell -ExecutionPolicy Bypass -File aplikasi\bangun.ps1
#   3. Commit public/unduh/ dan aplikasi/versi.json, lalu deploy. Pengguna lama mendapat pemberitahuan versi baru.
#
# Syarat: JDK 17 + Android SDK (untuk APK), .NET SDK (untuk EXE),
#         kunci tanda tangan di aplikasi/android/kunci.properties (JANGAN hilang: APK berikutnya wajib pakai kunci yang sama).
# Pilihan: -HanyaAndroid / -HanyaWindows

param([switch]$HanyaAndroid, [switch]$HanyaWindows)
$ErrorActionPreference = 'Stop'
$akar = Split-Path -Parent $PSScriptRoot
$info = Get-Content (Join-Path $PSScriptRoot 'versi.json') -Raw | ConvertFrom-Json
$versi = $info.versi
$unduh = Join-Path $akar 'public\unduh'
New-Item -ItemType Directory -Force $unduh | Out-Null
Write-Host "SIM GPI Papua v$versi" -ForegroundColor Cyan

if (-not $HanyaWindows) {
    Write-Host '== Android (.apk) =='
    Push-Location (Join-Path $PSScriptRoot 'android')
    try {
        & .\gradlew.bat --no-daemon clean assembleRelease
        if ($LASTEXITCODE -ne 0) { throw 'Build APK gagal' }
    } finally { Pop-Location }
    Get-ChildItem $unduh -Filter 'SIM-GPI-Papua-*.apk' | Remove-Item -Confirm:$false
    Copy-Item (Join-Path $PSScriptRoot 'android\app\build\outputs\apk\release\app-release.apk') (Join-Path $unduh "SIM-GPI-Papua-$versi.apk")
}

if (-not $HanyaAndroid) {
    Write-Host '== Windows (.exe) =='
    Push-Location (Join-Path $PSScriptRoot 'windows')
    try {
        & dotnet build -c Release "-p:Version=$versi" "-p:AppUrl=$($info.url)" -nologo
        if ($LASTEXITCODE -ne 0) { throw 'Build EXE gagal' }
    } finally { Pop-Location }
    Get-ChildItem $unduh -Filter 'SIM-GPI-Papua-*.exe' | Remove-Item -Confirm:$false
    Copy-Item (Join-Path $PSScriptRoot 'windows\bin\Release\net48\SIM-GPI-Papua.exe') (Join-Path $unduh "SIM-GPI-Papua-$versi.exe")
}

Get-ChildItem $unduh | ForEach-Object { '{0}  {1:N1} MB' -f $_.Name, ($_.Length / 1MB) }
Write-Host 'Selesai. Commit public/unduh dan aplikasi/versi.json lalu deploy.' -ForegroundColor Green
