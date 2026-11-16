<?php

/**
 * French messages for the rules the application uses; other rules fall back to English.
 */
return [
    'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale au :date.',
    'before_or_equal' => 'Le champ :attribute doit être une date antérieure ou égale à :date.',
    'between' => [
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
    ],
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'date' => 'Le champ :attribute n\'est pas une date valide.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'enum' => 'La valeur choisie pour :attribute n\'est pas valide.',
    'exists' => 'La valeur choisie pour :attribute est introuvable.',
    'extensions' => 'Le fichier :attribute doit avoir l\'extension : :values.',
    'file' => 'Le champ :attribute doit être un fichier.',
    'image' => 'Le fichier :attribute doit être une image.',
    'in' => 'La valeur choisie pour :attribute n\'est pas valide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'file' => 'Le fichier :attribute ne doit pas dépasser :max Ko.',
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'mimes' => 'Le fichier :attribute doit être de type : :values.',
    'min' => [
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :min.',
    ],
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'La valeur du champ :attribute est déjà utilisée.',
    'uploaded' => 'Le fichier :attribute n\'a pas pu être envoyé.',

    'custom' => [
        'acquired_on' => [
            'before_or_equal' => 'La date d\'acquisition ne peut pas être dans le futur.',
        ],
        'inventory_code' => [
            'unique' => 'Ce code d\'inventaire est déjà utilisé par un autre matériel.',
        ],
    ],

    'attributes' => [
        'email' => 'adresse e-mail',
        'password' => 'mot de passe',
    ],
];
