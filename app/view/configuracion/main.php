<?php
if (!isset($baseUrl)) {
    // Carpeta donde vive index.php ('' en la raíz del hosting, '/pirotecnica_fenix' en XAMPP).
    $baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/.');
    $baseUrl = preg_replace('#[^A-Za-z0-9_\-./~%]#', '', $baseUrl);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pirotecnia Fénix</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/estiloInicio.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/fuegos-artificiales.css?v=fullscreen-fireworks-2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">   
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
</head>
<body class="main-body">
    <img src="<?= $baseUrl ?>/assets/imagenes/fondo.jpg" 
         alt="Fondo de Pirotecnia Fénix" 
         class="main-bg-image">
    <div class="main-overlay"></div>
    <div id="tsparticles" class="fireworks-overlay" aria-hidden="true"></div>
    <div class="main-content">
        <div class="main-card">
            <img src="<?= $baseUrl ?>/assets/imagenes/logo.png" 
                 alt="Logo de Pirotecnia Fénix" 
                 class="main-logo">
            <h1 class="main-title"> <span class="highlight">Pirotecnica Fénix</span></h1>
            <p class="main-subtitle">Sistema de gestión integral para control de stock.</p>
            <div class="main-divider"></div>
            <a href="?url=login" class="btn-main">
                <i class="fas fa-sign-in-alt"></i> Inicio de Sesión
            </a>
            <div class="main-version">v1.0.0</div>
        </div>
    </div>
    <script src="<?= $baseUrl ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tsparticles/preset-fireworks@4/tsparticles.preset.fireworks.bundle.min.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/fuegos-artificiales.js?v=fullscreen-fireworks-2" defer></script>
</body>
</html>