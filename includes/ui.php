<?php
/**
 * Petits éléments d'interface partagés, repris de la maquette Claude Design.
 * Icônes : tracés SVG au trait, identiques à ceux de la maquette.
 */

const MQ_ICONS = [
    'grid'     => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
    'list'     => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
    'plus'     => 'M12 5v14M5 12h14',
    'star'     => 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z',
    'user'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
    'search'   => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-5-5',
    'wallet'   => 'M3 7h18v12H3zM3 7l3-3h12l3 3M16 13h2',
    'receipt'  => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6',
    'users'    => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-5-6.7',
    'tag'      => 'M3 12V3h9l9 9-9 9zM7.5 7.5h.01',
    'whatsapp' => 'M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z',
    'close'    => 'M6 6l12 12M18 6L6 18',
];

function mqIcon(string $name, int $size = 20, float $stroke = 2): string {
    $d = MQ_ICONS[$name] ?? '';
    return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round"><path d="' . $d . '"/></svg>';
}

/** Libellés des notes, identiques partout (notation, avis, profil). */
const MQ_NOTES = [5 => 'Excellent', 4 => 'Très bien', 3 => 'Satisfaisant', 2 => 'Décevant', 1 => 'À éviter'];

/** « Awa K. » à partir d'un prénom et d'un nom. */
function shortName(?string $prenom, ?string $nom): string {
    $p = trim((string)$prenom);
    $n = trim((string)$nom);
    return $n === '' ? $p : $p . ' ' . mb_strtoupper(mb_substr($n, 0, 1)) . '.';
}

/** Panneau noir des pages de connexion et d'inscription (maquette Login / MLogin). */
function mqAuthAside(string $title, ?string $lead = null, bool $steps = true): string {
    $h  = '<aside class="mq-auth-brand">';
    $h .= '<div class="mq-auth-floor" aria-hidden="true"></div>';
    $h .= '<span class="mq-coin mq-auth-coin" aria-hidden="true">F</span>';
    $h .= '<a href="' . e(APP_URL . '/pages/index.php') . '" class="mq-logo"><span class="mq-mark">N</span>' . e(APP_NAME) . '</a>';
    $h .= '<div class="mq-auth-pitch"><h2>' . e($title) . '</h2>';
    if ($lead) { $h .= '<p>' . e($lead) . '</p>'; }
    if ($steps) {
        $h .= '<ol>'
            . '<li><span>1</span><div><strong>Vous envoyez votre demande</strong>au prestataire de votre choix</div></li>'
            . '<li><span class="is-ring">2</span><div><strong>Votre paiement est bloqué</strong>personne n\'y touche pendant la mission</div></li>'
            . '<li><span class="is-green">3</span><div><strong>Travail fini, le pro est payé</strong>et vous pouvez laisser un avis</div></li>'
            . '</ol>';
    }
    $h .= '</div><p class="mq-auth-place">Abidjan, Côte d\'Ivoire</p></aside>';
    return $h;
}

