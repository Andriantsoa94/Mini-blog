<?php

return [
    'login' => [
        'label' => 'Connexion',
        'view' => 'app/views/login.twig',
        'controller' => 'app/controllers/LoginController.php',
        'value_var' => 'flat',
        'fields' => [
            'nom' => [
                'label' => 'Nom',
                'type' => 'text',
                'required' => true,
                'preserve' => true,
                'messages' => [
                    'required' => 'Le nom est obligatoire.',
                ],
            ],
            'pwd' => [
                'label' => 'Mot de passe',
                'type' => 'password',
                'required' => true,
                'preserve' => false,
                'messages' => [
                    'required' => 'Le mot de passe est obligatoire.',
                ],
            ],
        ],
    ],
    'register' => [
        'label' => 'Inscription',
        'view' => 'app/views/register.twig',
        'controller' => 'app/controllers/LoginController.php',
        'value_var' => 'flat',
        'fields' => [
            'nom' => [
                'label' => 'Nom',
                'type' => 'text',
                'required' => true,
                'maxlength' => 50,
                'preserve' => true,
                'unique_note' => 'unique en base',
                'messages' => [
                    'required' => 'Le nom est obligatoire.',
                    'maxlength' => 'Le nom ne doit pas dépasser 50 caractères.',
                ],
            ],
            'email' => [
                'label' => 'Adresse e-mail',
                'type' => 'email',
                'required' => true,
                'maxlength' => 200,
                'preserve' => true,
                'messages' => [
                    'required' => "L'adresse e-mail est obligatoire.",
                    'email' => "L'adresse e-mail est invalide.",
                    'maxlength' => "L'adresse e-mail ne doit pas dépasser 200 caractères.",
                ],
            ],
            'pwd' => [
                'label' => 'Mot de passe',
                'type' => 'password',
                'required' => true,
                'minlength' => 8,
                'preserve' => false,
                'messages' => [
                    'required' => 'Le mot de passe est obligatoire.',
                    'minlength' => 'Le mot de passe doit contenir au moins 8 caractères.',
                ],
            ],
        ],
    ],
    'mdp_oublie' => [
        'label' => 'Mot de passe oublié',
        'view' => 'app/views/mdp_oublie.twig',
        'controller' => 'app/controllers/PasswordResetController.php',
        'value_var' => 'flat',
        'fields' => [
            'email' => [
                'label' => 'Adresse e-mail',
                'type' => 'email',
                'required' => true,
                'maxlength' => 200,
                'preserve' => true,
                'messages' => [
                    'required' => "L'adresse e-mail est obligatoire.",
                    'email' => "L'adresse e-mail est invalide.",
                    'maxlength' => "L'adresse e-mail ne doit pas dépasser 200 caractères.",
                ],
            ],
        ],
    ],
    'reinit' => [
        'label' => 'Nouveau mot de passe',
        'view' => 'app/views/reinitialiser.twig',
        'controller' => 'app/controllers/PasswordResetController.php',
        'value_var' => 'flat',
        'fields' => [
            'pwd' => [
                'label' => 'Nouveau mot de passe',
                'type' => 'password',
                'required' => true,
                'minlength' => 8,
                'preserve' => false,
                'messages' => [
                    'required' => 'Le nouveau mot de passe est obligatoire.',
                    'minlength' => 'Le mot de passe doit contenir au moins 8 caractères.',
                ],
            ],
            'pwd_confirm' => [
                'label' => 'Confirmation',
                'type' => 'password',
                'required' => true,
                'preserve' => false,
                'messages' => [
                    'required' => 'Confirmez le mot de passe.',
                ],
            ],
        ],
    ],
    'produit_form' => [
        'label' => 'Produit',
        'view' => 'app/views/produit_form.twig',
        'controller' => 'app/controllers/ProductController.php',
        'value_var' => 'valeurs',
        'fields' => [
            'name' => [
                'label' => 'Nom',
                'type' => 'text',
                'required' => true,
                'maxlength' => 255,
                'preserve' => true,
                'messages' => [
                    'required' => 'Le nom du produit est obligatoire.',
                    'maxlength' => 'Le nom ne doit pas dépasser 255 caractères.',
                ],
            ],
            'price' => [
                'label' => 'Prix',
                'type' => 'number',
                'required' => true,
                'min' => 1,
                'step' => 1,
                'integer' => true,
                'preserve' => true,
                'messages' => [
                    'required' => 'Le prix est obligatoire.',
                    'numeric' => 'Le prix doit être un nombre valide.',
                    'min' => 'Le prix doit être supérieur ou égal à 1.',
                ],
            ],
            'stock' => [
                'label' => 'Stock',
                'type' => 'number',
                'required' => true,
                'min' => 0,
                'step' => 1,
                'integer' => true,
                'preserve' => true,
                'messages' => [
                    'required' => 'Le stock est obligatoire.',
                    'numeric' => 'Le stock doit être un nombre entier.',
                    'min' => 'Le stock ne peut pas être négatif.',
                ],
            ],
            'idCategory' => [
                'label' => 'Catégorie',
                'type' => 'select',
                'required' => false,
                'preserve' => true,
            ],
            'image' => [
                'label' => 'Image',
                'type' => 'file',
                'required' => false,
                'required_on_create' => true,
                'preserve' => false,
                'messages' => [
                    'required' => "L'image est obligatoire à la création.",
                ],
            ],
        ],
    ],
    'categorie_form' => [
        'label' => 'Catégorie',
        'view' => 'app/views/categorie_form.twig',
        'controller' => 'app/controllers/CategoryController.php',
        'value_var' => 'valeurs',
        'fields' => [
            'nom' => [
                'label' => 'Nom',
                'type' => 'text',
                'required' => true,
                'maxlength' => 50,
                'preserve' => true,
                'unique_note' => 'unique en base',
                'messages' => [
                    'required' => 'Le nom de la catégorie est obligatoire.',
                    'maxlength' => 'Le nom ne doit pas dépasser 50 caractères.',
                ],
            ],
        ],
    ],
    'client_form' => [
        'label' => 'Client',
        'view' => 'app/views/client_form.twig',
        'controller' => 'app/controllers/ClientController.php',
        'value_var' => 'valeurs',
        'fields' => [
            'nom' => [
                'label' => 'Nom',
                'type' => 'text',
                'required' => true,
                'preserve' => true,
                'unique_note' => 'unique en base',
                'messages' => [
                    'required' => 'Le nom du client est obligatoire.',
                ],
            ],
            'pwd' => [
                'label' => 'Mot de passe',
                'type' => 'password',
                'required' => false,
                'required_on_create' => true,
                'preserve' => false,
                'messages' => [
                    'required' => 'Le mot de passe est obligatoire à la création.',
                ],
            ],
        ],
    ],
    'profil_form' => [
        'label' => 'Profil',
        'view' => 'app/views/profil.twig',
        'controller' => 'app/controllers/ProfilController.php',
        'value_var' => 'valeurs',
        'fields' => [
            'nom' => [
                'label' => 'Nom',
                'type' => 'text',
                'required' => true,
                'maxlength' => 200,
                'preserve' => true,
                'unique_note' => 'unique en base',
                'messages' => [
                    'required' => 'Le nom est obligatoire.',
                    'maxlength' => 'Le nom ne doit pas dépasser 200 caractères.',
                ],
            ],
            'email' => [
                'label' => 'E-mail',
                'type' => 'email',
                'required' => false,
                'maxlength' => 200,
                'preserve' => true,
                'messages' => [
                    'email' => "L'adresse e-mail est invalide.",
                    'maxlength' => "L'e-mail ne doit pas dépasser 200 caractères.",
                ],
            ],
            'ancien_pwd' => [
                'label' => 'Ancien mot de passe',
                'type' => 'password',
                'required' => false,
                'preserve' => false,
            ],
            'nouveau_pwd' => [
                'label' => 'Nouveau mot de passe',
                'type' => 'password',
                'required' => false,
                'minlength' => 8,
                'preserve' => false,
                'messages' => [
                    'minlength' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
                ],
            ],
        ],
    ],
    'preferences_form' => [
        'label' => 'Préférences',
        'view' => 'app/views/preferences.twig',
        'controller' => 'app/controllers/PreferenceController.php',
        'value_var' => 'valeurs',
        'fields' => [
            'langue' => [
                'label' => 'Langue',
                'type' => 'select',
                'required' => true,
                'choices' => ['fr', 'en'], // = clés de PreferenceModel::LANGUES
                'preserve' => true,
                'messages' => [
                    'required' => 'Choisissez une langue.',
                    'choices' => 'Langue inconnue.',
                ],
            ],
            'notifications' => [
                'label' => 'Notifications',
                'type' => 'checkbox',
                'required' => false,
                'choices' => ['1'],
                'preserve' => false,
            ],
        ],
    ],
];
