<?php
/**
 * Polices et feuilles de style communes, à inclure dans le <head>.
 * $extraCss : noms de fichiers de assets/css/ à ajouter (ex. ['app.css']).
 */
$extraCss = $extraCss ?? [];
?>
    <meta name="theme-color" content="#4f46e5">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/nexora.css">
<?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/<?= e($css) ?>">
<?php endforeach; ?>
