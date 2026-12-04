<?php

namespace App\Services\AlgeriaOtp\DTOs;

class VerifyCheckResult
{
    public function __construct(
        public readonly bool $approved,
        public readonly string $status,
        public readonly ?int $attemptsRemaining = null,
        public readonly ?string $reason = null,
        public readonly ?string $errorCode = null,
    ) {}

    public function isApproved(): bool
    {
        return $this->approved;
    }

    public function isDenied(): bool
    {
        return ! $this->approved;
    }

    public function isExpiredOrLocked(): bool
    {
        return $this->reason === 'expired'
            || $this->errorCode === 'NOT_FOUND'
            || $this->attemptsRemaining === 0;
    }

    /**
     * @return array{
     *     approved: bool,
     *     status: string,
     *     attempts_remaining: int|null,
     *     reason: string|null,
     *     error_code: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'approved' => $this->approved,
            'status' => $this->status,
            'attempts_remaining' => $this->attemptsRemaining,
            'reason' => $this->reason,
            'error_code' => $this->errorCode,
        ];
    }
}
