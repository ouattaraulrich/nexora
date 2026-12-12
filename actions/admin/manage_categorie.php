<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/guards.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();
requirePost('/pages/admin/categories.php');
verifyCsrf();

$db     = getDB();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'add') {
        $nom   = trim($_POST['nom_categorie'] ?? '');
        $icone = trim($_POST['icone_categorie'] ?? '');
        // Nom de classe Bootstrap Icons uniquement (ex. bi-house)
        if (!preg_match('/^bi-[a-z0-9-]{1,40}$/', $icone)) $icone = 'bi-tag';

        if ($nom === '' || mb_strlen($nom) > 100) {
            setFlash('error', 'Nom de catégorie invalide.');
        } else {
            $db->prepare("INSERT INTO Categorie (nom_categorie, icone_categorie) VALUES (?, ?)")->execute([$nom, $icone]);
            setFlash('success', 'Catégorie ajoutée.');
        }

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id_categorie'] ?? 0);
        $n  = $db->prepare("SELECT COUNT(*) FROM Service WHERE id_categorie = ?");
        $n->execute([$id]);
        if ($n->fetchColumn() > 0) {
            setFlash('warning', 'Supprimez d\'abord les services de cette catégorie.');
        } else {
            $db->prepare("DELETE FROM Categorie WHERE id_categorie = ?")->execute([$id]);
            setFlash('success', 'Catégorie supprimée.');
        }

    } elseif ($action === 'add_service') {
        $nom   = trim($_POST['nom_service'] ?? '');
        $catId = (int)($_POST['id_categorie'] ?? 0);
        if ($nom === '' || mb_strlen($nom) > 100 || !$catId) {
            setFlash('error', 'Nom de service ou catégorie invalide.');
        } else {
            $db->prepare("INSERT INTO Service (nom_service, id_categorie) VALUES (?, ?)")->execute([$nom, $catId]);
            setFlash('success', 'Service ajouté.');
        }

    } elseif ($action === 'delete_service') {
        $id = (int)($_POST['id_service'] ?? 0);
        $n  = $db->prepare("SELECT COUNT(*) FROM Prestation WHERE id_service = ?");
        $n->execute([$id]);
        if ($n->fetchColumn() > 0) {
            setFlash('warning', 'Impossible : des prestations utilisent ce service.');
        } else {
            $db->prepare("DELETE FROM Service WHERE id_service = ?")->execute([$id]);
            setFlash('success', 'Service supprimé.');
        }
    }
} catch (PDOException $e) {
    error_log('[Nexora] manage_categorie : ' . $e->getMessage());
    setFlash('error', 'Opération impossible : des données sont liées à cet élément.');
}

redirect('/pages/admin/categories.php');
