<?php

return [
    'accepted' => 'Pole :attribute musi zostać zaakceptowane.',
    'after' => 'Pole :attribute musi zawierać późniejszą datę.',
    'after_or_equal' => 'Pole :attribute musi zawierać datę nie wcześniejszą niż :date.',
    'alpha_dash' => 'Pole :attribute może zawierać tylko litery, cyfry, łączniki i podkreślenia.',
    'array' => 'Pole :attribute musi być listą.',
    'boolean' => 'Pole :attribute musi mieć wartość tak lub nie.',
    'date' => 'Pole :attribute musi zawierać poprawną datę.',
    'decimal' => 'Pole :attribute musi mieć maksymalnie :decimal miejsc po przecinku.',
    'distinct' => 'W polu :attribute nie można powtarzać wartości.',
    'email' => 'Pole :attribute musi zawierać poprawny e-mail.',
    'integer' => 'Pole :attribute musi być liczbą całkowitą.',
    'max' => ['numeric' => 'Pole :attribute nie może być większe niż :max.', 'string' => 'Pole :attribute może mieć maksymalnie :max znaków.', 'array' => 'Pole :attribute może zawierać maksymalnie :max elementów.'],
    'min' => ['numeric' => 'Pole :attribute nie może być mniejsze niż :min.', 'string' => 'Pole :attribute musi mieć minimum :min znaków.', 'array' => 'Pole :attribute musi zawierać minimum :min elementów.'],
    'numeric' => 'Pole :attribute musi być liczbą.',
    'required' => 'Pole :attribute jest wymagane.',
    'string' => 'Pole :attribute musi być tekstem.',
    'unique' => 'Podana wartość w polu :attribute jest już zajęta.',
    'attributes' => [
        'name' => 'nazwa', 'slug' => 'adres URL', 'starts_at' => 'start zawodów', 'ends_at' => 'koniec zawodów',
        'registration_opens_at' => 'otwarcie zapisów', 'registration_closes_at' => 'zamknięcie zapisów',
        'payer_name' => 'imię i nazwisko zgłaszającego', 'payer_email' => 'e-mail',
        'participants' => 'zawodnicy', 'accept_terms' => 'potwierdzenie danych', 'capacity' => 'limit miejsc',
    ],
];
