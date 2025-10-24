<?php
// ===== Autoload Composer =====
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!file_exists($autoload)) {
  http_response_code(500);
  exit('<h3 style="font-family:system-ui">Falta vendor/autoload.php. Ejecutá: <code>composer require chillerlan/php-qrcode</code></h3>');
}
require_once $autoload;

// ===== DB (usa tu clase con namespace) =====
require_once dirname(__DIR__) . '/modelo/conector/BaseDatos.php';
use Modelo\Conector\BaseDatos;            // <— IMPORTANTE

$pdo = new BaseDatos();                   // tu clase extiende PDO, así que sirve como PDO
if (!$pdo->Iniciar()) {                   // opcional: chequeo rápido
  http_response_code(500);
  exit('No se pudo conectar a la base de datos.');
}

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

// ===== Entrada =====
$texto     = trim($_POST['texto']     ?? '');
$nombre    = trim($_POST['nombre']    ?? '');
$etiquetas = trim($_POST['etiquetas'] ?? '');

if ($texto === '') {
  header('Location: ../vista/index.php'); // desde /control hacia /vista
  exit;
}
if (strlen($texto) > 2000) {
  http_response_code(400);
  exit('El texto es demasiado largo (máx 2000 caracteres).');
}

// ===== Config QR =====
$ecc     = 'L';
$version = 10;

$options = new QROptions([
  'version'      => $version,
  'eccLevel'     => constant(QRCode::class.'::ECC_'.$ecc),
  'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
  'imageBase64'  => false,
  'scale'        => 8,
  'margin'       => 2,
  'addQuietzone' => true,
]);

// ===== Carpeta /img =====
// en disco (FS):
$imgDirFs  = dirname(__DIR__) . '/img';
// para navegador (URL relativa desde /control):
$imgDirUrl = '../img';

if (!is_dir($imgDirFs)) { @mkdir($imgDirFs, 0775, true); }
if (!is_dir($imgDirFs) || !is_writable($imgDirFs)) {
  http_response_code(500);
  exit('<h3 style="font-family:system-ui">La carpeta <code>/img</code> no existe o no tiene permisos de escritura.</h3>');
}


// volver al formulario si falta texto (desde /control a /vista)
if ($texto === '') {
  header('Location: ../vista/index.php');
  exit;
}

// rutas para la imagen (en disco y en la web)
$imgDirFs  = dirname(__DIR__) . '/img';   // filesystem
$imgDirUrl = '../img';                    // URL relativa desde /control


// ===== Cache por hash =====
$hash = sha1($texto);
$stmt = $pdo->prepare('SELECT * FROM qrs WHERE hash = ? LIMIT 1');
$stmt->execute([$hash]);
$existente = $stmt->fetch();

$fileUrl  = null; // URL para <img>
$fileName = null; // nombre de archivo (ej: qr_2025...png)

// Si existe en DB y el archivo está en disco ⇒ reutilizo
if ($existente && isset($existente['ruta']) && is_file(dirname(__DIR__) . '/' . $existente['ruta'])) {
  $fileUrl  = '../' . ltrim($existente['ruta'], '/'); // ej: ../img/qr_...png
  $fileName = $existente['filename'] ?? basename($existente['ruta']);

  // Actualizo nombre/etiquetas si vinieron nuevos valores
  if ($nombre !== '' || $etiquetas !== '') {
    if (array_key_exists('etiquetas', $existente)) {
      $upd = $pdo->prepare('UPDATE qrs SET nombre = ?, etiquetas = ? WHERE id = ?');
      $upd->execute([
        $nombre    !== '' ? $nombre    : ($existente['nombre']    ?? ''),
        $etiquetas !== '' ? $etiquetas : ($existente['etiquetas'] ?? ''),
        $existente['id']
      ]);
    } else {
      // esquema mínimo (sin 'etiquetas')
      $upd = $pdo->prepare('UPDATE qrs SET nombre = ? WHERE id = ?');
      $upd->execute([$nombre !== '' ? $nombre : ($existente['nombre'] ?? ''), $existente['id']]);
    }
  }
} else {
  // Genero PNG nuevo
  try {
    $png      = (new QRCode($options))->render($texto);
    $fileName = 'qr_' . date('Ymd_His') . '_' . substr($hash, 0, 8) . '.png';
    $pathAbs  = $imgDirFs . '/' . $fileName;       // FS
    $rutaDb   = 'img/' . $fileName;                // ruta pública guardada en DB
    $fileUrl  = $imgDirUrl . '/' . $fileName;      // URL (../img/... desde /control)

    if (file_put_contents($pathAbs, $png) === false) {
      throw new RuntimeException('No se pudo guardar el PNG en /img');
    }

    $bytes = (int)(filesize($pathAbs) ?: 0);

    // ====== VARIANTE A: tabla "completa" ======
    // Descomentar SOLO si tu tabla tiene estas columnas:
    // hash, texto, nombre, etiquetas, filename, ruta, bytes, ecc, version
    /*
    $ins = $pdo->prepare(
      'INSERT INTO qrs (hash, texto, nombre, etiquetas, filename, ruta, bytes, ecc, version)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE filename=VALUES(filename), ruta=VALUES(ruta), bytes=VALUES(bytes),
                               nombre=VALUES(nombre), etiquetas=VALUES(etiquetas), ecc=VALUES(ecc), version=VALUES(version)'
    );
    $ins->execute([$hash, $texto, $nombre, $etiquetas, $fileName, $rutaDb, $bytes, $ecc, $version]);
    */

    // ====== VARIANTE B: tabla "mínima" (id, hash, nombre, bytes) ======
    // Deja esto si tu tabla solo tiene esas 4 columnas.
    // (Si ya existe el hash por UNIQUE, actualiza nombre/bytes)
    $ins = $pdo->prepare(
      'INSERT INTO qrs (hash, nombre, bytes)
       VALUES (?, ?, ?)
       ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), bytes=VALUES(bytes)'
    );
    $ins->execute([$hash, $nombre, $bytes]);

  } catch (Throwable $e) {
    http_response_code(500);
    exit('<h3 style="font-family:system-ui">Error generando el QR: '
      . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</h3>');
  }
}

// ===== Vista =====
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>QR generado</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="card shadow p-4 mx-auto" style="max-width:720px">
    <h2 class="text-center mb-3">QR generado<?= $existente ? ' (reutilizado)' : '' ?></h2>

    <div class="row g-3">
      <div class="col-md-6">
        <p class="mb-1"><b>Nombre:</b> <?= htmlspecialchars($nombre) ?></p>
        <?php if (isset($etiquetas) && $etiquetas !== ''): ?>
          <p class="mb-1"><b>Etiquetas:</b> <?= htmlspecialchars($etiquetas) ?></p>
        <?php endif; ?>
        <p class="mb-1"><b>Archivo:</b> <code><?= htmlspecialchars(basename($fileUrl)) ?></code></p>
        <p class="mb-1"><b>Guardado en:</b> <code>/img</code></p>
      </div>
      <div class="col-md-6 text-center">
        <img src="<?= htmlspecialchars($fileUrl) ?>" alt="QR" class="img-fluid" style="max-width:320px">
      </div>
    </div>

    <div class="d-flex justify-content-center gap-2 mt-3">
      <a class="btn btn-success" href="<?= htmlspecialchars($fileUrl) ?>" download>Descargar PNG</a>
      <a class="btn btn-outline-secondary" href="../vista/index.php">Volver</a>
    </div>
  </div>
</div>
</body>
</html>
