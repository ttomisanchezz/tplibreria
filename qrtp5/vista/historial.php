<?php
// historial.php — listado filtrado por NOMBRE

// (opcional) autoload de Composer si lo usás
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($autoload)) { require_once $autoload; }

// DB con tu clase con namespace
require_once dirname(__DIR__) . '/modelo/conector/BaseDatos.php';
use Modelo\Conector\BaseDatos;

$pdo = new BaseDatos();
if (!$pdo->Iniciar()) {
  http_response_code(500);
  exit('No se pudo conectar a la base de datos.');
}

// --------- Filtro por nombre ----------
$nombre = trim($_GET['nombre'] ?? '');

if ($nombre !== '') {
  $st = $pdo->prepare('SELECT id, hash, nombre, bytes FROM qrs WHERE nombre LIKE ? ORDER BY id DESC LIMIT 200');
  $st->execute(['%'.$nombre.'%']);
} else {
  $st = $pdo->query('SELECT id, hash, nombre, bytes FROM qrs ORDER BY id DESC LIMIT 200');
}
$rows = $st ? $st->fetchAll() : [];

// --------- Rutas a /img ----------
$BASE_FS = dirname(__DIR__);   // raíz del proyecto
$IMG_FS  = $BASE_FS . '/img';
$IMG_URL = '../img';           // URL desde /control o /vista

function qr_path_url_by_hash(string $hash, string $imgFs, string $imgUrl): array{
  // 1) img/{hash}.png
  $file1 = $hash . '.png';
  $abs1  = $imgFs . '/' . $file1;
  if (is_file($abs1)) return [$abs1, $imgUrl.'/'.$file1];

  // 2) qr_*_{hash8}.png
  $short = substr($hash, 0, 8);
  $matches = glob($imgFs . '/qr_*_' . $short . '.png');
  if ($matches && is_file($matches[0])) {
    $base = basename($matches[0]);
    return [$matches[0], $imgUrl.'/'.$base];
  }
  return ['', ''];
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Historial de QRs (filtrar por nombre)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .thumb{width:80px;height:80px;object-fit:contain;background:#fff;border:1px solid #e5e5e5}
    td.text-truncate{max-width:280px}
  </style>
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="card shadow p-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h3 class="m-0">Historial de QRs</h3>
    </div>

    <form class="row g-2 mb-3" method="get">
      <div class="col-sm-8 col-md-6">
        <input class="form-control" name="nombre" placeholder="Filtrar por nombre" value="<?= htmlspecialchars($nombre) ?>">
      </div>
      <div class="col-sm-4 col-md-3 d-grid">
        <button class="btn btn-primary">Buscar</button>
      </div>
      <?php if($nombre!==''): ?>
      <div class="col-md-3 d-grid">
        <a class="btn btn-outline-secondary" href="historial.php">Limpiar</a>
      </div>
      <?php endif; ?>
    </form>

    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Preview</th>
            <th>Hash</th>
            <th>Nombre</th>
            <th>Bytes</th>
            <th>Descargar</th>
          </tr>
        </thead>
        <tbody>
        <?php if($rows): foreach($rows as $r):
          [$abs, $url] = qr_path_url_by_hash($r['hash'], $IMG_FS, $IMG_URL);
          $exists = ($abs !== '' && is_file($abs));
        ?>
          <tr>
            <td><?= (int)$r['id'] ?></td>
            <td>
              <?php if($exists): ?>
                <img class="thumb" src="<?= htmlspecialchars($url) ?>" alt="QR">
              <?php else: ?>
                <span class="badge bg-danger-subtle text-danger">PNG no encontrado</span>
              <?php endif; ?>
            </td>
            <td class="text-truncate"><code><?= htmlspecialchars($r['hash']) ?></code></td>
            <td class="text-truncate"><?= htmlspecialchars($r['nombre']) ?></td>
            <td><?= number_format((int)$r['bytes']) ?></td>
            <td>
              <?php if($exists): ?>
                <a class="btn btn-sm btn-success" href="<?= htmlspecialchars($url) ?>" download>PNG</a>
              <?php else: ?>
                <button class="btn btn-sm btn-outline-secondary" disabled>N/A</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Sin registros</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="text-end">
      <a class="btn btn-outline-secondary btn-sm" href="../vista/index.php">Volver al inicio</a>
    </div>
  </div>
</div>
</body>
</html>
