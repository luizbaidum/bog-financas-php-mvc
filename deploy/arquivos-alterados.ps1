# Separa os arquivos alterados desde o ultimo deploy, mantendo a estrutura de pastas,
# para voce arrastar no FileZilla para /htdocs.
#
# Uso (na raiz do repositorio):
#   powershell -ExecutionPolicy Bypass -File deploy\arquivos-alterados.ps1            # gera deploy\saida
#   powershell -ExecutionPolicy Bypass -File deploy\arquivos-alterados.ps1 -Marcar    # idem + marca HEAD como "ultimo-deploy"
#   powershell -ExecutionPolicy Bypass -File deploy\arquivos-alterados.ps1 -Desde v4.7.12b
#
# Fluxo: rode sem -Marcar, suba os arquivos, e so depois rode com -Marcar
# (ou use -Marcar -SoMarcar para apenas marcar sem gerar nada).

param(
    [string]$Desde = 'ultimo-deploy',
    [switch]$Marcar,
    [switch]$SoMarcar
)

$ErrorActionPreference = 'Stop'
$raiz = (git rev-parse --show-toplevel).Trim()
Set-Location $raiz
$saida = Join-Path $raiz 'deploy\saida'

if ($SoMarcar) {
    git tag -f ultimo-deploy HEAD | Out-Null
    Write-Host "Tag 'ultimo-deploy' agora aponta para $(git rev-parse --short HEAD)." -ForegroundColor Green
    exit 0
}

git rev-parse --verify --quiet "$Desde^{commit}" | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Host "Referencia '$Desde' nao existe." -ForegroundColor Red
    Write-Host "Primeira vez? Informe a partir de onde comparar, ex.: -Desde v4.7.12b (ou um hash de commit)."
    Write-Host "Tags existentes:"; git tag | Select-Object -Last 10
    exit 1
}

# Nunca enviar (credenciais, ambiente local, docs)
$ignorar = @(
    '(^|/)ConfigConnection\.php$',
    '(^|/)index\.php$',
    '(^|/)Diretorio\.php$',
    '(^|/)Conexao\.php$',
    'ProtectedInfos',
    '(^|/)if0_[^/]*\.txt$',
    '^\.claude/', '^CLAUDE\.md$', '^README\.md$', '^DEPLOY\.md$', '^\.gitignore$', '^\.env$',
    '^deploy/',
    '^conn/migrations/'   # migrations sao rodadas a mao no phpMyAdmin (listadas abaixo)
)
function Ignorado($p) { foreach ($r in $ignorar) { if ($p -match $r) { return $true } }; return $false }

# Alterados (commitados ou nao) em relacao a referencia
$enviar = New-Object System.Collections.Generic.List[string]
$remover = New-Object System.Collections.Generic.List[string]
$migrations = New-Object System.Collections.Generic.List[string]

$linhas = git -c core.quotepath=false diff --name-status --no-renames $Desde
foreach ($l in $linhas) {
    if (-not $l) { continue }
    $st, $arq = $l -split "`t", 2
    if ($arq -like 'conn/migrations/*') { if ($st -ne 'D') { $migrations.Add($arq) }; continue }
    if (Ignorado $arq) { continue }
    if ($st -eq 'D') { $remover.Add($arq) } else { $enviar.Add($arq) }
}
# Arquivos novos ainda nao versionados
foreach ($arq in (git -c core.quotepath=false ls-files --others --exclude-standard)) {
    if (-not $arq) { continue }
    if ($arq -like 'conn/migrations/*') { $migrations.Add($arq); continue }
    if (-not (Ignorado $arq)) { $enviar.Add($arq) }
}

if (Test-Path $saida) { Remove-Item $saida -Recurse -Force }
New-Item -ItemType Directory -Path $saida | Out-Null

foreach ($arq in ($enviar | Sort-Object -Unique)) {
    $destino = Join-Path $saida $arq
    New-Item -ItemType Directory -Path (Split-Path $destino) -Force | Out-Null
    Copy-Item -LiteralPath (Join-Path $raiz $arq) -Destination $destino
}

Write-Host ""
Write-Host "Comparando com: $Desde  ->  working tree" -ForegroundColor Cyan
Write-Host ""
Write-Host "ARQUIVOS PARA SUBIR ($($enviar.Count)) - em deploy\saida:" -ForegroundColor Green
$enviar | Sort-Object -Unique | ForEach-Object { Write-Host "  $_" }

if ($remover.Count -gt 0) {
    $remover | Sort-Object -Unique | Set-Content -Path (Join-Path $saida 'remover.txt') -Encoding UTF8
    Write-Host ""
    Write-Host "APAGAR NO SERVIDOR ($($remover.Count)) - lista em deploy\saida\remover.txt:" -ForegroundColor Yellow
    $remover | Sort-Object -Unique | ForEach-Object { Write-Host "  $_" }
}

if ($migrations.Count -gt 0) {
    Write-Host ""
    Write-Host "MIGRATIONS alteradas/novas - rodar no phpMyAdmin (nao vao na pasta):" -ForegroundColor Magenta
    $migrations | Sort-Object -Unique | ForEach-Object { Write-Host "  $_" }
}

if ($enviar.Count -eq 0 -and $remover.Count -eq 0) { Write-Host "Nada para subir." }

if ($Marcar) {
    git tag -f ultimo-deploy HEAD | Out-Null
    Write-Host ""
    Write-Host "Tag 'ultimo-deploy' marcada em $(git rev-parse --short HEAD)." -ForegroundColor Green
    Write-Host "Aviso: arquivos ainda nao commitados continuarao aparecendo na proxima execucao." -ForegroundColor DarkYellow
}

Write-Host ""
Write-Host "Proximo passo: no FileZilla, arraste o CONTEUDO de deploy\saida para /htdocs (sobrescrever)."