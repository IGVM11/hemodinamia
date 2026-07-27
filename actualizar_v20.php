<?php
declare(strict_types=1);

/**
 * Actualizador V20 para Triage Obstétrico XAMPP.
 *
 * Objetivo:
 * - Mantener Triage en una hoja.
 * - Imprimir Código Mater / ERIO en exactamente dos bloques de página:
 *   página 1: secciones I a VII;
 *   página 2: sección VIII, cierre y firmas.
 * - Aumentar tipografía, altura de celdas y espacio de firmas para aprovechar
 *   ambas hojas sin comprimir el documento a media página.
 *
 * Coloque este archivo en la raíz del proyecto Triage_Obstetrico y ábralo
 * desde Apache. El script crea una copia de seguridad antes de modificar.
 */

header('Content-Type: text/html; charset=UTF-8');

const V20_MARKER = 'V20_ERIO_TWO_PAGES_LARGE_TYPE';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function projectFiles(string $root): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        $path = $fileInfo->getPathname();
        $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));

        if (
            str_starts_with($relative, 'backup_v20_') ||
            str_starts_with($relative, 'vendor/') ||
            str_starts_with($relative, '.git/') ||
            basename($path) === basename(__FILE__)
        ) {
            continue;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($extension, ['php', 'js', 'html', 'htm'], true)) {
            $files[] = $path;
        }
    }

    sort($files);
    return $files;
}

function backupFile(string $root, string $backupRoot, string $path): void
{
    $relative = substr($path, strlen($root) + 1);
    $destination = $backupRoot . DIRECTORY_SEPARATOR . $relative;
    $directory = dirname($destination);

    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('No fue posible crear el directorio de respaldo: ' . $directory);
    }

    if (!copy($path, $destination)) {
        throw new RuntimeException('No fue posible respaldar: ' . $relative);
    }
}

function insertBeforeLast(string $content, string $needle, string $addition): array
{
    $position = strrpos($content, $needle);
    if ($position === false) {
        return [$content, false];
    }

    return [substr($content, 0, $position) . $addition . substr($content, $position), true];
}

function patchPrintSource(string $content): array
{
    $changes = [];

    if (str_contains($content, V20_MARKER)) {
        return [$content, ['La actualización V20 ya estaba aplicada.']];
    }

    $pageBreakPattern = '~(<div\s+class=["\']section-band["\']>\s*VIII\.\s*Personal\s+que\s+acude\s+al\s+llamado\s*</div>)~iu';
    if (preg_match($pageBreakPattern, $content)) {
        $content = preg_replace(
            $pageBreakPattern,
            '<div class="page-break erio-page-break" aria-hidden="true"></div>$1',
            $content,
            1
        );
        $changes[] = 'Se agregó el salto controlado antes de la sección VIII.';
    }

    $css = <<<'CSS'

/* V20_ERIO_TWO_PAGES_LARGE_TYPE */
/* ERIO se imprime en dos hojas carta, sin la reducción automática de una sola hoja. */
body.erio-print{
  width:auto!important;
  height:auto!important;
  overflow:visible!important;
  background:#fff!important;
  font-size:10.8px!important;
  line-height:1.24!important;
}
body.erio-print .print-page{
  width:auto!important;
  height:auto!important;
  min-height:0!important;
  overflow:visible!important;
  page-break-after:auto!important;
  break-after:auto!important;
}
body.erio-print .print-area{
  position:static!important;
  left:auto!important;
  top:auto!important;
  width:auto!important;
  height:auto!important;
  overflow:visible!important;
  margin:0!important;
  padding:0!important;
}
body.erio-print .sheet{
  width:100%!important;
  max-width:none!important;
  transform:none!important;
  position:static!important;
  top:auto!important;
  margin:0!important;
}
body.erio-print .print-header-unified{
  grid-template-columns:118px minmax(0,1fr) 175px!important;
  gap:9px!important;
  padding:7px 10px!important;
  margin:0 0 7px!important;
}
body.erio-print .head-logo-wrap{min-height:43px!important}
body.erio-print .head-logo{width:101px!important;max-height:42px!important}
body.erio-print .head-right{font-size:7.7px!important;line-height:1.18!important}
body.erio-print .head-right strong{font-size:9px!important}
body.erio-print .doc-subtitle{font-size:7.4px!important;letter-spacing:.10em!important}
body.erio-print .doc-title-box h2{font-size:12.2px!important;line-height:1.10!important;margin:2px 0!important}
body.erio-print .doc-meta{font-size:7.4px!important}
body.erio-print .section-band{
  margin-top:7px!important;
  padding:5px 7px!important;
  font-size:9.5px!important;
  line-height:1.18!important;
  letter-spacing:.035em!important;
}
body.erio-print .p-grid{gap:5px!important;margin-top:5px!important}
body.erio-print .p-cell{
  min-height:34px!important;
  padding:5px 6px!important;
}
body.erio-print .p-cell small{
  font-size:7.4px!important;
  line-height:1.15!important;
  margin-bottom:2px!important;
  letter-spacing:.025em!important;
}
body.erio-print .p-cell b{
  font-size:10.2px!important;
  line-height:1.24!important;
}
body.erio-print .mini-title{
  margin-top:6px!important;
  font-size:8.4px!important;
  line-height:1.15!important;
}
body.erio-print .check-print{gap:4px!important;margin-top:5px!important}
body.erio-print .check-print-item{
  min-height:24px!important;
  padding:4px 6px!important;
  font-size:8.7px!important;
  line-height:1.18!important;
  display:flex!important;
  align-items:center!important;
}
body.erio-print .check-print[style*="repeat(5"]{
  grid-template-columns:repeat(5,minmax(0,1fr))!important;
}
body.erio-print .print-table{
  margin-top:5px!important;
  font-size:9.2px!important;
  line-height:1.20!important;
}
body.erio-print .print-table th{
  padding:4.5px 6px!important;
  font-size:9px!important;
}
body.erio-print .print-table td{
  padding:4.2px 6px!important;
  font-size:9.2px!important;
}
body.erio-print .note-box{
  padding:5px 7px!important;
  margin-top:5px!important;
}
body.erio-print .note-box small{font-size:7.4px!important;margin-bottom:2px!important}
body.erio-print .note-box p{font-size:9.2px!important;line-height:1.28!important}

/* Salto físico a la segunda hoja. */
body.erio-print .erio-page-break{
  display:block!important;
  visibility:hidden!important;
  height:0!important;
  margin:0!important;
  padding:0!important;
  border:0!important;
  break-before:page!important;
  page-break-before:always!important;
}

/* Segunda hoja: letra mayor, filas más altas y una zona real para firmas. */
body.erio-print .erio-page-break ~ .section-band{
  margin-top:8px!important;
  padding:7px 9px!important;
  font-size:11.2px!important;
}
body.erio-print .erio-page-break ~ .print-table{
  margin-top:7px!important;
  font-size:10.8px!important;
  line-height:1.28!important;
}
body.erio-print .erio-page-break ~ .print-table th{
  padding:7px 8px!important;
  font-size:10.5px!important;
}
body.erio-print .erio-page-break ~ .print-table td{
  padding:7px 8px!important;
  font-size:10.8px!important;
  height:25px!important;
}
body.erio-print .erio-page-break ~ .p-grid{
  gap:8px!important;
  margin-top:8px!important;
}
body.erio-print .erio-page-break ~ .p-grid .p-cell{
  min-height:48px!important;
  padding:8px 9px!important;
}
body.erio-print .erio-page-break ~ .p-grid .p-cell small{
  font-size:8.8px!important;
  margin-bottom:4px!important;
}
body.erio-print .erio-page-break ~ .p-grid .p-cell b{
  font-size:12px!important;
  line-height:1.3!important;
}
body.erio-print .erio-page-break ~ .signature-row{
  gap:28px!important;
  margin-top:22mm!important;
  padding:0 5mm 9mm!important;
  align-items:end!important;
}
body.erio-print .erio-page-break ~ .signature-row .sign-box:before{
  height:52mm!important;
  margin-bottom:10px!important;
  border-bottom:1.8px solid #5f7483!important;
}
body.erio-print .erio-page-break ~ .signature-row .sign-box span{
  font-size:9px!important;
  line-height:1.2!important;
}
body.erio-print .erio-page-break ~ .signature-row .sign-box strong{
  min-height:18px!important;
  margin-top:6px!important;
  font-size:11.5px!important;
}

@media print{
  @page{size:Letter portrait;margin:7mm 7mm 8mm}
  body.erio-print,
  body.erio-print .print-page{
    width:auto!important;
    height:auto!important;
    overflow:visible!important;
  }
  body.erio-print .print-area{
    position:static!important;
    left:auto!important;
    top:auto!important;
    width:auto!important;
    height:auto!important;
    overflow:visible!important;
  }
  body.erio-print .sheet{
    width:100%!important;
    transform:none!important;
    position:static!important;
    top:auto!important;
  }
  body.erio-print .erio-page-break{
    display:block!important;
    break-before:page!important;
    page-break-before:always!important;
  }
}
CSS;

    [$content, $insertedCss] = insertBeforeLast($content, '</style>', $css . "\n");
    if ($insertedCss) {
        $changes[] = 'Se agregó el diseño de dos hojas y tipografía ampliada.';
    }

    $resetScript = <<<'HTML'
<script>
/* V20: neutraliza el escalado de una hoja exclusivamente para ERIO. */
window.addEventListener('load', function () {
  if (!document.body.classList.contains('erio-print')) return;
  setTimeout(function () {
    var area = document.querySelector('.print-area');
    var page = document.querySelector('.print-page');
    var sheet = document.querySelector('.sheet');
    document.body.style.width = 'auto';
    document.body.style.height = 'auto';
    document.body.style.overflow = 'visible';
    if (page) {
      page.style.width = 'auto';
      page.style.height = 'auto';
      page.style.overflow = 'visible';
    }
    if (area) {
      area.style.position = 'static';
      area.style.width = 'auto';
      area.style.height = 'auto';
      area.style.overflow = 'visible';
    }
    if (sheet) {
      sheet.style.transform = 'none';
      sheet.style.width = '100%';
      sheet.style.position = 'static';
      sheet.style.top = 'auto';
    }
    document.body.dataset.printScale = '1.00000';
  }, 350);
});
</script>
HTML;

    [$content, $insertedScript] = insertBeforeLast($content, '</body>', "\n" . $resetScript . "\n");
    if ($insertedScript) {
        $changes[] = 'Se desactivó el escalado automático de una hoja para ERIO.';
    }

    return [$content, $changes];
}

$root = realpath(__DIR__) ?: __DIR__;
$message = '';
$error = '';
$results = [];
$backupRoot = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $timestamp = date('Ymd_His');
        $backupRoot = $root . DIRECTORY_SEPARATOR . 'backup_v20_' . $timestamp;
        $modified = 0;

        foreach (projectFiles($root) as $path) {
            $content = file_get_contents($path);
            if ($content === false) {
                continue;
            }

            $isPrintCandidate =
                str_contains($content, 'body.erio-print') &&
                str_contains($content, 'REGISTRO DE ACTIVIDADES DEL EQUIPO DE RESPUESTA INMEDIATA');

            if (!$isPrintCandidate) {
                continue;
            }

            [$patched, $changes] = patchPrintSource($content);
            $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));

            if ($patched !== $content) {
                backupFile($root, $backupRoot, $path);
                if (file_put_contents($path, $patched, LOCK_EX) === false) {
                    throw new RuntimeException('No fue posible escribir: ' . $relative);
                }
                $modified++;
                $results[] = ['file' => $relative, 'status' => 'modificado', 'changes' => $changes];
            } else {
                $results[] = ['file' => $relative, 'status' => 'sin cambios', 'changes' => $changes];
            }
        }

        /* Renueva nombres de caché comunes del service worker. */
        foreach (projectFiles($root) as $path) {
            if (strtolower(basename($path)) !== 'sw.js') {
                continue;
            }
            $content = file_get_contents($path);
            if ($content === false || str_contains($content, 'v20-erio-two-pages')) {
                continue;
            }
            $patched = preg_replace(
                '~(["\'])([^"\']*(?:cache|triage)[^"\']*)(["\'])~i',
                '$1$2-v20-erio-two-pages$3',
                $content,
                1
            );
            if (is_string($patched) && $patched !== $content) {
                backupFile($root, $backupRoot, $path);
                file_put_contents($path, $patched, LOCK_EX);
                $results[] = ['file' => 'sw.js', 'status' => 'modificado', 'changes' => ['Se renovó la caché del service worker.']];
            }
        }

        if ($modified === 0) {
            $message = 'No se encontró un archivo de impresión compatible o la actualización ya estaba aplicada.';
        } else {
            $message = 'Actualización V20 aplicada correctamente. ERIO quedó preparado para dos hojas con tipografía y firmas amplias.';
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Actualizar Triage Obstétrico V20</title>
<style>
:root{font-family:Inter,Arial,sans-serif;color:#15364d;background:#edf4f8}
body{margin:0;padding:28px}.card{max-width:900px;margin:auto;background:#fff;border:1px solid #c9dbe5;border-radius:18px;box-shadow:0 18px 45px rgba(13,59,89,.12);overflow:hidden}
header{padding:24px 28px;background:linear-gradient(135deg,#073f70,#078bc2);color:#fff}h1{margin:0 0 8px;font-size:25px}header p{margin:0;opacity:.9}
main{padding:26px 28px}.notice{padding:14px 16px;border-radius:12px;margin-bottom:18px}.ok{background:#eaf8f0;border:1px solid #9fd5b5;color:#145b37}.bad{background:#fff0f1;border:1px solid #efadb4;color:#8c1f2a}
ul{line-height:1.65}.button{appearance:none;border:0;border-radius:11px;background:#075ba6;color:white;font-weight:700;font-size:16px;padding:13px 20px;cursor:pointer}.button:hover{background:#064b89}
.result{border:1px solid #d5e3ea;border-radius:12px;padding:12px 15px;margin-top:12px}.result strong{color:#07558b}.small{font-size:13px;color:#607a8b}code{background:#eef5f8;padding:2px 6px;border-radius:5px}
</style>
</head>
<body>
<div class="card">
<header><h1>Actualización V20 · ERIO en dos hojas</h1><p>Tipografía más grande, filas más legibles y espacio suficiente para firmas.</p></header>
<main>
<?php if ($message !== ''): ?><div class="notice ok"><?= h($message) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="notice bad"><?= h($error) ?></div><?php endif; ?>
<ul>
<li>La primera hoja contiene las secciones I a VII.</li>
<li>La segunda hoja inicia en “VIII. Personal que acude al llamado”.</li>
<li>Se aumentan letra, celdas y separación para aprovechar las dos hojas.</li>
<li>Las firmas reciben un espacio físico amplio y visible.</li>
<li>Triage permanece en una sola hoja.</li>
</ul>
<form method="post"><button class="button" type="submit">Aplicar actualización V20</button></form>
<?php foreach ($results as $result): ?>
<div class="result"><strong><?= h($result['file']) ?></strong> · <?= h($result['status']) ?>
<?php if (!empty($result['changes'])): ?><div class="small"><?= h(implode(' ', $result['changes'])) ?></div><?php endif; ?></div>
<?php endforeach; ?>
<?php if ($backupRoot !== ''): ?><p class="small">Respaldo creado en <code><?= h(basename($backupRoot)) ?></code>.</p><?php endif; ?>
<p class="small">Después de aplicar, cierre las pestañas antiguas y abra el tablero con <code>?v=20</code>.</p>
</main>
</div>
</body>
</html>
