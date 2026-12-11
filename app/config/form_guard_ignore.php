<?php

/**
 * Vues contenant des <form method="post"> gérés hors FormGuard (ex. suppressions / commandes du collègue).
 * Elles bénéficient tout de même de la protection JS anti-double-clic (/js/form-guard.js).
 */
return [
    'app/views/base.twig'                => 'Déconnexion (POST + CSRF, sans saisie utilisateur)',
    'app/views/categorie_supprimer.twig' => 'Confirmation de suppression (JS anti-double-clic actif)',
    'app/views/client_supprimer.twig'    => 'Confirmation de suppression (JS anti-double-clic actif)',
    'app/views/mes_produits.twig'        => 'Suppression rapide produit (JS anti-double-clic actif)',
    'app/views/produit.twig'             => 'Suppression fiche produit (JS anti-double-clic actif)',
    'app/views/commande.twig'            => 'Gestion commande par le collègue (JS anti-double-clic actif)',
    'app/views/commandes_liste.twig'     => 'Création commande par le collègue (JS anti-double-clic actif)',
    'app/views/admin_corbeille.twig'     => 'Corbeille admin : restaurer / supprimer définitivement (JS anti-double-clic actif)',
    'app/views/admin_utilisateurs.twig'  => 'Changement de rôle (sans effet si renvoyé : « a déjà ce rôle ») (JS anti-double-clic actif)',
];
