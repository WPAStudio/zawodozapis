<?php

return [
    'manual_payment_hours' => (int) env('ZAWODOZAPIS_MANUAL_PAYMENT_HOURS', 48),
    'bank_name' => env('ZAWODOZAPIS_BANK_NAME', ''),
    'bank_account' => env('ZAWODOZAPIS_BANK_ACCOUNT', ''),
    'organizer_name' => env('ZAWODOZAPIS_ORGANIZER_NAME', 'Organizator zawodów'),
    // Enforce two-factor authentication for every staff account (recommended in production).
    'require_two_factor' => (bool) env('ZAWODOZAPIS_REQUIRE_2FA', false),
    // Months after an event ends before personal data is anonymized by `zawodozapis:anonymize`.
    'retention_months' => (int) env('ZAWODOZAPIS_RETENTION_MONTHS', 24),
    // How long a freed place is reserved for the next person on the waiting list.
    'waitlist_offer_hours' => (int) env('ZAWODOZAPIS_WAITLIST_OFFER_HOURS', 24),
];
