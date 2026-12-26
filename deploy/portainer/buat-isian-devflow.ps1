<#
.SYNOPSIS
  (LAPTOP, Windows) Membuat "isian" (daftar pengaturan) untuk stack DevFlow di Portainer, lalu menyalinnya ke clipboard.

.DESCRIPTION
  Isian ditempel di Portainer > Add stack > Environment variables > Advanced mode.
  Yang diisi hanya rahasia; alamat, port, dan proxy sudah bawaan di docker-compose.git.yml.
  - APP_KEY dan kata sandi database dibuat BARU, tetapi DIPAKAI ULANG dari isian sebelumnya (berkas -OutFile) bila ada:
    volume database hanya menerima kata sandi yang dipakai saat pertama kali dibuat. -Baru mengabaikan isian lama.
  - Rahasia SSO diminta saat skrip jalan (tidak tampil di layar): Portal > Modul > DevFlow > Integrasi.
  - Hasil disalin ke clipboard dan disimpan di folder pengguna (BUKAN di repo).

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File deploy\portainer\buat-isian-devflow.ps1
#>
param(
  [string]$KodeModul = 'devflow',
  [string]$SsoSecret,
  [string]$MailToken,
  [switch]$Baru,
  [string]$OutFile = (Join-Path $env:USERPROFILE 'akp-devflow-isian.txt'),
  [switch]$NoClipboard
)
$ErrorActionPreference = 'Stop'
function Fail($t) { Write-Host "`n  [GAGAL] $t`n" -ForegroundColor Red; exit 1 }
function New-RandomBytes($n) { $b = New-Object byte[] $n; [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b); return , $b }
function Read-Secret($prompt) { $s = Read-Host $prompt -AsSecureString; return [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($s)) }

Write-Host "`n  ISIAN STACK DEVFLOW`n  -------------------" -ForegroundColor Cyan

$prev = @{}
if (-not $Baru -and (Test-Path $OutFile)) { Get-Content $OutFile | ForEach-Object { if ($_ -match '^([A-Z0-9_]+)=(.*)$') { $prev[$matches[1]] = $matches[2] } } }

$sso = $SsoSecret
if (-not $sso) { $sso = Read-Secret '  Rahasia SSO modul DevFlow (Portal > Modul > Integrasi)' }
if (-not $sso -or $sso -match '\s') { Fail 'Rahasia SSO kosong atau memuat spasi.' }

$mail = $MailToken
if (-not $mail) { $mail = Read-Secret '  Token AKP Mail (kosongkan bila belum ada; email notifikasi nonaktif)' }
if ($mail -match '\s') { Fail 'Token AKP Mail memuat spasi.' }

$reuse = $prev['DB_PASSWORD'] -and $prev['APP_KEY']
$dbpw = if ($reuse) { $prev['DB_PASSWORD'] } else { ((New-RandomBytes 18) | ForEach-Object { $_.ToString('x2') }) -join '' }
$appKey = if ($reuse) { $prev['APP_KEY'] } else { 'base64:' + [Convert]::ToBase64String((New-RandomBytes 32)) }
Write-Host ('  [OK] Kata sandi database dan APP_KEY ' + $(if ($reuse) { 'DIPAKAI ULANG' } else { 'dibuat baru' })) -ForegroundColor Green

$lines = @("DB_PASSWORD=$dbpw", "APP_KEY=$appKey", "PORTAL_SSO_SECRET=$sso")
if ($mail) { $lines += "MAILSVC_TOKEN=$mail" } else { $lines += 'MAIL_MAILER=log' }
if ($KodeModul -ne 'devflow') { $lines += "PORTAL_APP_CODE=$KodeModul" }
$text = ($lines -join "`r`n") + "`r`n"
[IO.File]::WriteAllText($OutFile, $text, (New-Object Text.UTF8Encoding $false))
if (-not $NoClipboard) { Set-Clipboard -Value $text; Write-Host '  [OK] Isian disalin ke CLIPBOARD' -ForegroundColor Green }
Write-Host "  [OK] Salinan: $OutFile"

Write-Host @"

  LANGKAH BERIKUTNYA
    1. Portainer > Stacks > Add stack > nama: devflow > pilih "Repository".
    2. URL: https://github.com/eddyadhasaputra/DevFlow-AKP  (sesuaikan pemilik repo), branch main, Compose path: deploy/portainer/docker-compose.git.yml
    3. Environment variables > Advanced mode > Ctrl+V (jangan menyalin hal lain dulu) > Deploy the stack.
  SETELAH SELESAI: simpan kata sandi database di pengelola kata sandi, lalu hapus salinan:  Remove-Item "$OutFile"
"@
