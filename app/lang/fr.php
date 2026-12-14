<?php
// Textes en français (langue par défaut). Une clé = un texte ; même clé dans en.php.
//
// Deux sortes de clés :
//  - les clés « zone.element » ci-dessous (page Préférences), qui doivent exister ici ;
//  - pour le reste du site, la clé est le texte français lui-même : t('Commandes').
//    Elle n'a pas besoin d'être recopiée ici, car t() affiche la clé quand aucune traduction n'existe.
//    Seul en.php donne la traduction anglaise.
return [
    'menu.preferences' => 'Préférences',

    'preferences.titre' => 'Mes préférences',
    'preferences.langue' => 'Langue',
    'preferences.langue_aide' => "Langue des menus, des boutons et des messages.",
    'preferences.notifications' => 'Afficher les messages de confirmation',
    'preferences.notifications_aide' => "Exemple : « Produit ajouté ». Les messages d'erreur restent toujours affichés.",
    'preferences.enregistrer' => 'Enregistrer',
    'preferences.enregistrees' => 'Préférences enregistrées.',
    'preferences.erreur_langue' => 'Langue inconnue.',
    'preferences.erreur_notifications' => 'Valeur non autorisée pour les notifications.',
    'preferences.jeton' => 'Session expirée ou double envoi détecté. Réessayez.',
    'preferences.echec' => 'Enregistrement impossible. Réessayez.',
    'preferences.memorisees' => 'Enregistrées sur votre compte : vous les retrouvez sur tout appareil après connexion.',

    'commun.accueil' => 'Accueil',
];
