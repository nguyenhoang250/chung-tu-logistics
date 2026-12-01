# Sao lưu cơ sở dữ liệu và thư mục file chứng từ.
# Chạy: powershell -ExecutionPolicy Bypass -File .\sao-luu.ps1
param([string]$MysqlDump = '')

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

function Doc-Env([string]$ten) {
    $dong = Select-String -Path .env -Pattern "^$ten=(.*)$" | Select-Object -First 1
    if (-not $dong) { return '' }
    return $dong.Matches[0].Groups[1].Value.Trim().Trim('"').Trim("'")
}

if ((Doc-Env 'DB_CONNECTION') -ne 'mysql') { throw 'DB_CONNECTION trong .env phải là mysql.' }

$maychu = Doc-Env 'DB_HOST'; if (-not $maychu) { $maychu = '127.0.0.1' }
$cong = Doc-Env 'DB_PORT'; if (-not $cong) { $cong = '3306' }
$csdl = Doc-Env 'DB_DATABASE'
$nguoidung = Doc-Env 'DB_USERNAME'
$matkhau = Doc-Env 'DB_PASSWORD'

if (-not $MysqlDump) {
    $tim = Get-ChildItem 'C:\wamp64\bin\mysql\*\bin\mysqldump.exe' -ErrorAction SilentlyContinue |
        Sort-Object FullName -Descending | Select-Object -First 1
    if ($tim) { $MysqlDump = $tim.FullName }
    elseif (Get-Command mysqldump -ErrorAction SilentlyContinue) { $MysqlDump = (Get-Command mysqldump).Source }
    else { throw 'Không tìm thấy mysqldump. Chạy lại với -MysqlDump "đường dẫn đầy đủ".' }
}

$thuMuc = Join-Path $PSScriptRoot ('sao-luu\' + (Get-Date -Format 'yyyy-MM-dd_HHmm'))
New-Item -ItemType Directory -Force $thuMuc | Out-Null

# 1. Cơ sở dữ liệu. Dùng --result-file để file giữ đúng UTF-8 (dấu > của PowerShell 5 ghi UTF-16).
$env:MYSQL_PWD = $matkhau
try {
    & $MysqlDump --host=$maychu --port=$cong --user=$nguoidung --default-character-set=utf8mb4 `
        --single-transaction --routines "--result-file=$thuMuc\csdl.sql" $csdl
    if ($LASTEXITCODE -ne 0) { throw "mysqldump báo lỗi (mã $LASTEXITCODE)." }
} finally {
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
}

if (-not (Select-String -Path "$thuMuc\csdl.sql" -Pattern 'Dump completed' -Quiet)) {
    throw 'File csdl.sql không đầy đủ (thiếu dòng "Dump completed").'
}

# 2. Thư mục file chứng từ
$thuMucTep = Join-Path $PSScriptRoot 'storage\app\private'
$coTep = (Test-Path $thuMucTep) -and (Get-ChildItem $thuMucTep -Recurse -File | Select-Object -First 1)
if ($coTep) {
    Compress-Archive -Path "$thuMucTep\*" -DestinationPath "$thuMuc\tep.zip"
} else {
    Write-Host 'Chưa có file chứng từ nào, bỏ qua tep.zip.'
}

Write-Host ''
Write-Host "Đã sao lưu vào: $thuMuc"
Get-ChildItem $thuMuc | ForEach-Object { '{0}  {1:N0} KB' -f $_.Name, ($_.Length / 1KB) }