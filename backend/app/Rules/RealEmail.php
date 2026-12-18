<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RealEmail implements ValidationRule
{
    /**
     * Domaines fictifs, réservés, de démonstration ou jetables interdits.
     */
    private const BLOCKED_DOMAINS = [
        'example.com',
        'example.org',
        'example.net',
        'test.com',
        'localhost',
        'local',
        'invalid',
        'studycenter.com',
        'studycenter.tn',
        'yopmail.com',
        'yopmail.fr',
        'yopmail.net',
        'mailinator.com',
        'tempmail.com',
        'temp-mail.org',
        '10minutemail.com',
        'guerrillamail.com',
        'guerrillamail.org',
        'trashmail.com',
        'dispostable.com',
        'fakeinbox.com',
        'sharklasers.com',
        'throwawaymail.com',
        'getnada.com',
        'maildrop.cc',
        'mohmal.com',
        'emailondeck.com',
        'mintemail.com',
        'mytemp.email',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value)) {
            $fail('Veuillez saisir une véritable adresse email.');
            return;
        }

        $email = strtolower(trim($value));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fail('Veuillez saisir une adresse email valide.');
            return;
        }

        $atPos = strrpos($email, '@');
        if ($atPos === false) {
            $fail('Veuillez saisir une adresse email valide.');
            return;
        }

        $domain = substr($email, $atPos + 1);

        if (!str_contains($domain, '.') || !preg_match('/\.[a-z]{2,}$/', $domain)) {
            $fail('Veuillez saisir une véritable adresse email avec un domaine valide (ex. Gmail).');
            return;
        }

        foreach (self::BLOCKED_DOMAINS as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.' . $blocked)) {
                $fail('Veuillez saisir une véritable adresse email (les adresses fictives ou jetables ne sont pas autorisées).');
                return;
            }
        }

        if (!app()->environment('testing')) {
            $hasDns = checkdnsrr($domain, 'MX')
                || checkdnsrr($domain, 'A')
                || checkdnsrr($domain, 'AAAA');

            if (!$hasDns) {
                $fail("Le domaine de cette adresse email n'existe pas ou ne peut pas recevoir d'emails.");
            }
        }
    }
}
