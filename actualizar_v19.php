<?php
/**
 * Actualizador V19 - Triage Obstétrico / ERIO
 * Convierte únicamente el formato individual ERIO en un documento de dos hojas.
 * Triage continúa imprimiéndose en una sola hoja.
 */
declare(strict_types=1);

const V19_MARK = 'ERIO_V19_DOS_HOJAS';

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function candidateFiles(string $root): array {
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $item) {
        if (!$item->isFile()) continue;
        $path = $item->getPathname();
        $name = $item->getFilename();
        if ($name === basename(__FILE__) || str_contains($name, '.v18_backup_')) continue;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($ext, ['js', 'php', 'html', 'htm'], true)) $files[] = $path;
    }
    return $files;
}

function insertBeforeAfterAnchor(string $text, string $anchor, array $needles, string $insert): ?string {
    $anchorPos = strpos($text, $anchor);
    if ($anchorPos === false) return null;
    foreach ($needles as $needle) {
        $pos = strpos($text, $needle, $anchorPos);
        if ($pos !== false) return substr($text, 0, $pos) . $insert . substr($text, $pos);
    }
    return null;
}

function patchPrintSource(string $content): ?string {
    if (str_contains($content, V19_MARK)) return $content;
    if (!str_contains($content, 'body.erio-print')) return null;
    if (!str_contains($content, 'print-header-unified') || !str_contains($content, 'signature-row')) return null;

    $css = <<<'CSS'

/* ERIO_V19_DOS_HOJAS: ERIO usa dos hojas; Triage conserva su formato actual. */
body.erio-print{
  width:215.5mm!important;
  height:auto!important;
  min-height:558mm!important;
  overflow:visible!important;
}
body.erio-print .print-page{
  width:215.5mm!important;
  height:auto!important;
  min-height:558mm!important;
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
  margin:5mm 4mm 0!important;
}
body.erio-print .sheet{
  width:100%!important;
  max-width:none!important;
  transform:none!important;
  transform-origin:top left!important;
  position:static!important;
  top:0!important;
}
body.erio-print .erio-v19-page-break{
  display:block!important;
  height:auto!important;
  margin:0 0 5mm!important;
  padding-top:5mm!important;
  break-before:page!important;
  page-break-before:always!important;
  break-inside:avoid!important;
}
body.erio-print .erio-v19-repeat-header{
  margin:0 0 5mm!important;
  break-inside:avoid!important;
}
body.erio-print .signature-row{
  margin-top:18mm!important;
  gap:18mm!important;
  align-items:end!important;
  break-inside:avoid!important;
  page-break-inside:avoid!important;
}
body.erio-print .sign-box:before{
  height:38mm!important;
  margin-bottom:7mm!important;
  border-bottom:1.6px solid #5f7687!important;
}
body.erio-print .sign-box span{font-size:7.2px!important}
body.erio-print .sign-box strong{font-size:8.4px!important;margin-top:3mm!important}
@media print{
  body.erio-print{
    width:215.5mm!important;
    height:auto!important;
    min-height:558mm!important;
    overflow:visible!important;
  }
  body.erio-print .print-page{
    width:215.5mm!important;
    height:auto!important;
    min-height:558mm!important;
    overflow:visible!important;
  }
  body.erio-print .print-area{
    position:static!important;
    left:auto!important;
    top:auto!important;
    width:auto!important;
    height:auto!important;
    overflow:visible!important;
    margin:5mm 4mm 0!important;
  }
  body.erio-print .erio-v19-page-break{
    display:block!important;
    break-before:page!important;
    page-break-before:always!important;
  }
}
CSS;

    $patched = insertBeforeAfterAnchor($content, 'body.erio-print', ['</style>'], $css);
    if ($patched === null) return null;

    $js = <<<'JS'
<script>
/* ERIO_V19_DOS_HOJAS */
(function(){
  if(!document.body || !document.body.classList.contains('erio-print')) return;
  window.onload=function(){
    setTimeout(function(){
      var body=document.body;
      var page=document.querySelector('.print-page');
      var area=document.querySelector('.print-area');
      var sheet=document.querySelector('.sheet');
      body.style.setProperty('height','auto','important');
      body.style.setProperty('overflow','visible','important');
      if(page){
        page.style.setProperty('height','auto','important');
        page.style.setProperty('min-height','558mm','important');
        page.style.setProperty('overflow','visible','important');
      }
      if(area){
        area.style.setProperty('position','static','important');
        area.style.setProperty('height','auto','important');
        area.style.setProperty('overflow','visible','important');
      }
      if(sheet){
        sheet.style.setProperty('width','100%','important');
        sheet.style.setProperty('transform','none','important');
        sheet.style.setProperty('top','0','important');
        sheet.style.setProperty('position','static','important');
      }

      var bands=Array.prototype.slice.call(document.querySelectorAll('.section-band'));
      var eighth=bands.find(function(el){
        return /^VIII\./i.test((el.textContent||'').trim());
      });
      if(eighth && !document.querySelector('.erio-v19-page-break')){
        var marker=document.createElement('div');
        marker.className='erio-v19-page-break';
        var originalHeader=document.querySelector('.print-header-unified');
        if(originalHeader){
          var repeatedHeader=originalHeader.cloneNode(true);
          repeatedHeader.classList.add('erio-v19-repeat-header');
          var right=repeatedHeader.querySelector('.head-right');
          if(right){
            var pageLabel=document.createElement('span');
            pageLabel.style.display='block';
            pageLabel.style.marginTop='2px';
            pageLabel.textContent='Página 2 de 2';
            right.appendChild(pageLabel);
          }
          marker.appendChild(repeatedHeader);
        }
        eighth.parentNode.insertBefore(marker,eighth);
      }
      setTimeout(function(){ window.print(); },120);
    },120);
  };
})();
<\/script>
JS;

    $patchedWithJs = insertBeforeAfterAnchor(
        $patched,
        'body.erio-print',
        ['</body></html>', '<\\/body><\\/html>'],
        $js
    );
    return $patchedWithJs ?? $patched;
}

function bumpCacheVersion(string $content, string $filename): string {
    $updated = preg_replace('/([?&]v=)(?:1[0-9]|[0-9])\b/', '${1}19', $content) ?? $content;
    if (strtolower($filename) === 'sw.js' && !str_contains($updated, 'ERIO_V19_CACHE')) {
        $updated .= "\n// ERIO_V19_CACHE - fuerza la actualización del Service Worker\n";
        $updated = preg_replace(
            '/(CACHE(?:_NAME|_VERSION)?\s*=\s*[\'\"])([^\'\"]+)([\'\"])/i',
            '${1}triage-obstetrico-v19${3}',
            $updated,
            1
        ) ?? $updated;
    }
    return $updated;
}

$root = __DIR__;
$messages = [];
$errors = [];
$patchedFiles = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stamp = date('Ymd_His');
    foreach (candidateFiles($root) as $path) {
        $original = @file_get_contents($path);
        if ($original === false) continue;
        $new = patchPrintSource($original);
        if ($new !== null && $new !== $original) {
            $backup = $path . '.v18_backup_' . $stamp;
            if (!@copy($path, $backup)) {
                $errors[] = 'No fue posible crear respaldo de: ' . $path;
                continue;
            }
            $new = bumpCacheVersion($new, basename($path));
            if (@file_put_contents($path, $new, LOCK_EX) === false) {
                $errors[] = 'No fue posible escribir: ' . $path;
                continue;
            }
            $patchedFiles[] = $path;
        }
    }

    foreach (candidateFiles($root) as $path) {
        $name = basename($path);
        if (!in_array(strtolower($name), ['index.php', 'index.html', 'sw.js'], true)) continue;
        $text = @file_get_contents($path);
        if ($text === false) continue;
        $updated = bumpCacheVersion($text, $name);
        if ($updated !== $text) @file_put_contents($path, $updated, LOCK_EX);
    }

    if ($patchedFiles) {
        $messages[] = 'Actualización V19 aplicada correctamente.';
        $messages[] = 'ERIO se imprimirá en dos hojas: la segunda comienza en “VIII. Personal que acude al llamado”.';
        $messages[] = 'La segunda hoja incluye el cierre y un área amplia para las dos firmas.';
        $messages[] = 'Triage permanece en una sola hoja.';
    } elseif (!$errors) {
        $errors[] = 'No encontré la plantilla de impresión compatible. Coloca este archivo dentro de la carpeta principal de Triage_Obstetrico y vuelve a ejecutarlo.';
    }
}
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Actualizar Triage a V19</title>
<style>
body{margin:0;background:#eef5f9;font-family:Arial,sans-serif;color:#183d57}.box{max-width:760px;margin:48px auto;background:#fff;border:1px solid #cfdee7;border-radius:18px;padding:28px;box-shadow:0 14px 34px rgba(6,58,92,.12)}h1{margin:0 0 10px;color:#063a5c}.note{background:#edf7fc;border-left:4px solid #0b6ca8;padding:13px 15px;border-radius:8px;margin:18px 0;line-height:1.5}.ok{background:#ebf8f1;border-left-color:#16815a}.error{background:#fff0f2;border-left-color:#c6283d}.btn{border:0;border-radius:11px;background:#0757a4;color:#fff;font-weight:700;padding:12px 18px;font-size:15px;cursor:pointer}.files{font-size:12px;word-break:break-all;color:#526c7c}li{margin:8px 0}</style>
</head>
<body><main class="box">
<h1>Actualización V19 · ERIO en dos hojas</h1>
<p>Ejecuta este actualizador dentro de la carpeta actual de <strong>Triage_Obstetrico</strong>.</p>
<div class="note"><strong>Distribución:</strong><br>Hoja 1: activación, identificación, condición clínica, manejo y estudios.<br>Hoja 2: personal que acude, cierre del evento y espacio amplio para firmas.</div>
<?php foreach ($messages as $message): ?><div class="note ok"><?=h($message)?></div><?php endforeach; ?>
<?php foreach ($errors as $error): ?><div class="note error"><?=h($error)?></div><?php endforeach; ?>
<?php if ($patchedFiles): ?><div class="files"><strong>Archivos modificados:</strong><ul><?php foreach ($patchedFiles as $file): ?><li><?=h(str_replace($root, '.', $file))?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$patchedFiles): ?>
<form method="post"><button class="btn" type="submit">Aplicar actualización V19</button></form>
<?php else: ?>
<div class="note"><strong>Siguiente paso:</strong> cierra las pestañas antiguas y abre el tablero usando <code>?v=19</code>. Después prueba la impresión de una activación ERIO.</div>
<?php endif; ?>
</main></body></html>
