<?php

namespace App\Services\NabdaOtp\DTOs;

class NabdaOtpResult
{
    /**
     * @param  bool  $successful  Whether the operation succeeded
     * @param  int  $status  HTTP status code
     * @param  string  $message  Descriptive message
     * @param  array<string, mixed>|null  $data  Parsed response data from the API
     * @param  string|null  $errorCode  Error code if applicable
     */
    public function __construct(
        public readonly bool $successful,
        public readonly int $status,
        public readonly string $message,
        public readonly ?array $data = null,
        public readonly ?string $errorCode = null,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function isInvalidOrExpired(): bool
    {
        return $this->status === 400;
    }

    /**
     * Convert result to array representation.
     *
     * @return array{
     *     successful: bool,
     *     status: int,
     *     message: string,
     *     data: array<string, mixed>|null,
     *     error_code: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'successful' => $this->successful,
            'status' => $this->status,
            'message' => $this->message,
            'data' => $this->data,
            'error_code' => $this->errorCode,
        ];
    }
}
