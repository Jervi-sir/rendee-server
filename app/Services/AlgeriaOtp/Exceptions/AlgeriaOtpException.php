<?php

namespace App\Services\AlgeriaOtp\Exceptions;

use Exception;
use Throwable;

class AlgeriaOtpException extends Exception
{
    /**
     * @param  array<string, mixed>|null  $contextData
     */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?string $errorCode = null,
        public readonly ?int $retryAfter = null,
        public readonly ?array $contextData = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function missingApiKey(): self
    {
        return new self(
            'AlgeriaOTP API key is not configured. Please define ALGERIA_OTP_API_KEY in your environment configuration.',
            401,
            'MISSING_API_KEY'
        );
    }

    public static function rateLimited(
        string $message,
        ?string $errorCode = null,
        ?int $retryAfter = null,
        ?array $context = null
    ): self {
        return new self($message, 429, $errorCode, $retryAfter, $context);
    }

    /**
     * @param  array<string, mixed>|null  $context
     */
    public static function requestFailed(
        string $message,
        int $status,
        ?string $errorCode = null,
        ?array $context = null,
        ?Throwable $previous = null
    ): self {
        return new self($message, $status, $errorCode, null, $context, $previous);
    }

    /**
     * Get exception context for structured logging.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return array_filter([
            'status' => $this->status,
            'error_code' => $this->errorCode,
            'retry_after' => $this->retryAfter,
            'context_data' => $this->contextData,
        ], static fn ($value) => $value !== null);
    }
}
