<?php
/**
 * Polices et feuilles de style communes, à inclure dans le <head>.
 * $extraCss : noms de fichiers de assets/css/ à ajouter (ex. ['app.css']).
 */
$extraCss = $extraCss ?? [];
?>
    <meta name="theme-color" content="#000000">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/nexora.css">
<?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/<?= e($css) ?>">
<?php endforeach; ?>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/motion.css">
    <script>
        // Animations actives seulement si l'utilisateur ne demande pas à les réduire.
        // Filet de sécurité : si motion.js ne se charge pas, le contenu redevient visible.
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var nxRoot = document.documentElement;
            nxRoot.className += ' nx-js';
            setTimeout(function () { if (!window.nxMotion) nxRoot.className = nxRoot.className.replace(' nx-js', ''); }, 2500);
        }
    </script>
    <script src="<?= APP_URL ?>/assets/js/motion.js" defer></script>
