param([string]$DocumentPath,[string]$PdfPath)
$ErrorActionPreference='Stop'
$wordApp=$null
$wordDoc=$null
try {
    $wordApp=New-Object -ComObject Word.Application
    $wordApp.Visible=$false
    $wordApp.DisplayAlerts=0
    $wordDoc=$wordApp.Documents.Open($DocumentPath,$false,$true)
    $wordDoc.Repaginate()
    $wordDoc.ExportAsFixedFormat($PdfPath,17)
    'Word PDF export completed'
} finally {
    if($null -ne $wordDoc){$wordDoc.Close(0); [void][System.Runtime.InteropServices.Marshal]::ReleaseComObject($wordDoc)}
    if($null -ne $wordApp){$wordApp.Quit(); [void][System.Runtime.InteropServices.Marshal]::ReleaseComObject($wordApp)}
}
