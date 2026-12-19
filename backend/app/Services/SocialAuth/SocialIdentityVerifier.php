<?php

namespace App\Services\SocialAuth;

interface SocialIdentityVerifier
{
    /**
     * Verify a provider token server-side and return normalized identity claims.
     *
     * @throws SocialVerificationException
     */
    public function verify(string $token): SocialIdentity;
}
