<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($data['page_tag'] ?? 'Error') ?></title>
  <link rel="stylesheet" type="text/css" href="<?= media(); ?>/css/main.css">
  <style>
    body { background: #f4f6f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; font-family: 'Lato', sans-serif; }
    .error-box { background: #fff; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.1); padding: 40px; text-align: center; max-width: 480px; width: 90%; }
    .error-box h1 { color: #dc3545; font-size: 3rem; margin-bottom: .25rem; }
    .error-box p { color: #6c757d; margin-bottom: 1.5rem; }
    .error-box a { display: inline-block; padding: 10px 24px; background: #009688; color: #fff; border-radius: 4px; text-decoration: none; font-weight: 600; }
    .error-box a:hover { background: #00796b; }
  </style>
</head>
<body>
  <div class="error-box">
    <h1><i class="fas fa-exclamation-triangle"></i> Error</h1>
    <p><?= htmlspecialchars($data['error_msg'] ?? 'Ha ocurrido un error inesperado.', ENT_QUOTES, 'UTF-8') ?></p>
    <a href="<?= base_url(); ?>"><i class="fas fa-home"></i> Volver al inicio</a>
  </div>
</body>
</html>
