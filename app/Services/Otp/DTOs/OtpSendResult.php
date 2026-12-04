<?php

namespace App\Services\Otp\DTOs;

class OtpSendResult
{
    public function __construct(
        public readonly string $verificationId,
        public readonly string $provider,
        public readonly bool $bypassed = false,
        public readonly int $expiresIn = 300,
    ) {}

    public function isBypassed(): bool
    {
        return $this->bypassed;
    }

    /**
     * @return array{
     *     verification_id: string,
     *     provider: string,
     *     bypassed: bool,
     *     expires_in: int
     * }
     */
    public function toArray(): array
    {
        return [
            'verification_id' => $this->verificationId,
            'provider' => $this->provider,
            'bypassed' => $this->bypassed,
            'expires_in' => $this->expiresIn,
        ];
    }
}
