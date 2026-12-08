<?php
declare(strict_types=1);

/**
 * Audit Étape 8 (Navigation et retours à l'utilisateur) :
 * - Fil d'Ariane (ariane) sur les écrans de détail et de formulaire
 * - État « liste vide » ({% else %}) sur les écrans de liste
 * - Aucune trace technique (getMessage, var_dump, print_r) dans les contrôleurs/vues
 * - Alertes flash avec texte/icône (pas seulement la couleur) et indicateur de chargement
 */

$root = dirname(__DIR__);
$issues = 0;

echo "=== UI-GUARD AUDIT (ÉTAPE 8) ===\n\n";

// 1. Fil d'Ariane sur les vues détail / formulaire / suppression
$needAriane = [
    'app/views/produit.twig',
    'app/views/produit_form.twig',
    'app/views/categorie_form.twig',
    'app/views/categorie_supprimer.twig',
    'app/views/client_fiche.twig',
    'app/views/client_form.twig',
    'app/views/client_supprimer.twig',
    'app/views/commande.twig',
    'app/views/profil.twig',
    'app/views/dashboard.twig',
    'app/views/admin_corbeille.twig',
];

echo "[FIL D'ARIANE]\n";
foreach ($needAriane as $rel) {
    $c = file_get_contents($root . '/' . $rel);
    $ok = str_contains($c, 'set ariane');
    echo ($ok ? "  [OK]" : "  [MANQUANT]") . " $rel\n";
    if (!$ok) $issues++;
}

// 2. État « liste vide » ({% else %}) sur les listes
$listViews = [
    'app/views/liste.twig',
    'app/views/mes_produits.twig',
    'app/views/categories_liste.twig',
    'app/views/clients_liste.twig',
    'app/views/commandes_liste.twig',
    'app/views/admin_utilisateurs.twig',
];

echo "\n[ÉTAT LISTE VIDE]\n";
foreach ($listViews as $rel) {
    $c = file_get_contents($root . '/' . $rel);
    $ok = str_contains($c, '{% else %}');
    echo ($ok ? "  [OK]" : "  [MANQUANT]") . " $rel\n";
    if (!$ok) $issues++;
}

// 3. Traces techniques dans vues & contrôleurs
echo "\n[ABSENCE DE TRACES TECHNIQUES]\n";
foreach (glob($root . '/app/{controllers,views}/*.{php,twig}', GLOB_BRACE) ?: [] as $abs) {
    $rel = ltrim(str_replace($root, '', $abs), '/');
    $c = file_get_contents($abs);
    // Ignorer error_log(... $e->getMessage()) qui logue côté serveur uniquement
    $stripped = preg_replace('/error_log\([^;]+\);/', '', $c);
    if (preg_match('/(->getMessage\(\)|var_dump\(|print_r\()/i', $stripped, $m)) {
        echo "  [ATTENTION] $rel : {$m[1]} détecté\n";
        $issues++;
    }
}
echo "  [OK] Vérification traces terminée\n";

// 4. Alertes avec icône/préfixe + indicateur de chargement dans base.twig / form-guard.js
$base = file_get_contents($root . '/app/views/base.twig');
$js = file_get_contents($root . '/public/js/form-guard.js');
$hasIcon = str_contains($base, 'aria-hidden="true"') || str_contains($base, 'Succès') || str_contains($base, 'Erreur');
$hasSpinner = str_contains($js, 'spinner-border') || str_contains($js, 'Envoi');
echo "\n[RETOURS VISUELS]\n";
echo ($hasIcon ? "  [OK]" : "  [MANQUANT]") . " base.twig : alertes avec texte/icône (pas seulement la couleur)\n";
echo ($hasSpinner ? "  [OK]" : "  [MANQUANT]") . " form-guard.js : indicateur de chargement au clic submit\n";
if (!$hasIcon) $issues++;
if (!$hasSpinner) $issues++;

echo "\nTotal points Étape 8 à corriger : $issues\n";
exit($issues === 0 ? 0 : 1);
