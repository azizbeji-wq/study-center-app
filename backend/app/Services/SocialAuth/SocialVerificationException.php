<?php

namespace App\Services\SocialAuth;

use RuntimeException;

class SocialVerificationException extends RuntimeException
{
    public function __construct(
        string $message = 'Échec de la vérification auprès du fournisseur d\'identité.',
        public readonly int $statusCode = 401
    ) {
        parent::__construct($message, $statusCode);
    }
}
