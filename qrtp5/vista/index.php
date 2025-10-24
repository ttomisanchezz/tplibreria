<?php // index.php ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Repositorio de QRs</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="card shadow p-4 mx-auto" style="max-width:720px">
    <h2 class="text-center mb-3">Repositorio de QRs reutilizables</h2>

    <form action="../control/generar.php" method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input type="text" name="nombre" class="form-control" placeholder="Menú, Mesa 12, Instagram">
      </div>

      <div class="col-12">
        <label class="form-label">Texto / URL a codificar</label>
        <input type="text" name="texto" class="form-control" required placeholder="https://tusitio.com/menu">
        <div class="form-text">Podés pegar cualquier texto o una URL.</div>
      </div>

      <div class="col-12 d-grid">
        <button class="btn btn-primary btn-lg">Generar / Reutilizar QR</button>
      </div>
    </form>

    <div class="text-center mt-3">
      <a class="btn btn-outline-secondary btn-sm" href="historial.php">Ver historial</a>
    </div>
  </div>
</div>
</body>
</html>