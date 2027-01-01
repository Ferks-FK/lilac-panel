<?php

// Only the rules that the panel uses, the others show in English.
return [
    'email' => 'Digite um e-mail válido.',
    'max' => ['string' => 'O campo :attribute aceita no máximo :max caracteres.'],
    'min' => ['string' => 'O campo :attribute precisa de pelo menos :min caracteres.'],
    'required' => 'Preencha o campo :attribute.',
    'string' => 'O campo :attribute precisa ser um texto.',
    'unique' => 'Este :attribute já está em uso.',

    'attributes' => [
        'email' => 'e-mail',
        'name' => 'nome',
        'password' => 'senha',
        'steam_id' => 'SteamID',
    ],
];
