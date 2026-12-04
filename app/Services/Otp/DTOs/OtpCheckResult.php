<?php

namespace App\Services\Otp\DTOs;

class OtpCheckResult
{
    public function __construct(
        public readonly bool $approved,
        public readonly string $provider,
        public readonly bool $bypassed = false,
        public readonly ?int $attemptsRemaining = null,
        public readonly ?string $reason = null,
    ) {}

    public function isApproved(): bool
    {
        return $this->approved;
    }

    /**
     * @return array{
     *     approved: bool,
     *     provider: string,
     *     bypassed: bool,
     *     attempts_remaining: int|null,
     *     reason: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'approved' => $this->approved,
            'provider' => $this->provider,
            'bypassed' => $this->bypassed,
            'attempts_remaining' => $this->attemptsRemaining,
            'reason' => $this->reason,
        ];
    }
}
