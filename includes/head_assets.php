<?php
/**
 * Polices et feuille de style communes, à inclure dans le <head>.
 * Toute l'interface suit la maquette Claude Design : assets/css/maquette.css.
 */
require_once __DIR__ . '/ui.php';
?>
    <meta name="theme-color" content="#000000">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/maquette.css?v=2">
    <script>if(!matchMedia('(prefers-reduced-motion: reduce)').matches)document.documentElement.classList.add('mq-anim');</script>
    <script src="<?= APP_URL ?>/assets/js/mq.js?v=1" defer></script>
