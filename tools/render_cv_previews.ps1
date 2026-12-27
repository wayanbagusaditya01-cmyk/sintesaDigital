param([string]$ProjectRoot = (Get-Location).Path, [string]$Slug = '')

$ErrorActionPreference = 'Stop'
$documentDir = Join-Path $ProjectRoot 'resources/documents/cv-templates'
$previewDir = Join-Path $ProjectRoot 'public/images/cv-templates'
$renderDir = Join-Path $ProjectRoot '.cv-render-pdf'
$rasterizer = (Get-Command pdftoppm -ErrorAction Stop).Source
New-Item -ItemType Directory -Path $renderDir -Force | Out-Null
if (-not $Slug) {
    foreach ($file in Get-ChildItem -LiteralPath $documentDir -Filter 'template-cv-*.docx' -File) {
        $fileSlug = $file.BaseName.Substring('template-cv-'.Length)
        & (Get-Process -Id $PID).Path -NoProfile -File $PSCommandPath -ProjectRoot $ProjectRoot -Slug $fileSlug
        if ($LASTEXITCODE -ne 0) { throw "Render gagal untuk $fileSlug" }
    }
    return
}
$wordRenderer = New-Object -ComObject Word.Application
$wordRenderer.Visible = $false
$wordRenderer.DisplayAlerts = 0
try {
    foreach ($file in Get-Item -LiteralPath (Join-Path $documentDir ('template-cv-' + $Slug + '.docx'))) {
        $slug = $Slug
        $pdfPath = Join-Path $renderDir ($slug + '.pdf')
        $document = $wordRenderer.Documents.Open($file.FullName, $false, $true, $false)
        try {
            $document.ExportAsFixedFormat($pdfPath, 17)
        } finally {
            $document.Close(0)
            [void][Runtime.InteropServices.Marshal]::ReleaseComObject($document)
        }
        & $rasterizer -png -r 140 -f 1 -l 1 -singlefile $pdfPath (Join-Path $previewDir $slug)
        if ($LASTEXITCODE -ne 0) { throw "Rasterisasi gagal untuk $slug" }
        Write-Output "Rendered $slug"
    }
} finally {
    try { $wordRenderer.Quit(0) } catch { Write-Warning $_.Exception.Message }
    [void][Runtime.InteropServices.Marshal]::ReleaseComObject($wordRenderer)
}
