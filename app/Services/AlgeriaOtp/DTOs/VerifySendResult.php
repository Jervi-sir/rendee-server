<?php

namespace App\Services\AlgeriaOtp\DTOs;

class VerifySendResult
{
    public function __construct(
        public readonly string $verificationId,
        public readonly string $status,
        public readonly int $expiresIn,
    ) {}

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * @return array{
     *     verification_id: string,
     *     status: string,
     *     expires_in: int
     * }
     */
    public function toArray(): array
    {
        return [
            'verification_id' => $this->verificationId,
            'status' => $this->status,
            'expires_in' => $this->expiresIn,
        ];
    }
}
