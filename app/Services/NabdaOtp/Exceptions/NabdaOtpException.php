<?php

namespace App\Services\NabdaOtp\Exceptions;

use Exception;
use Throwable;

class NabdaOtpException extends Exception
{
    /**
     * @param  array<string, mixed>|null  $contextData
     */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?array $contextData = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function missingApiKey(): self
    {
        return new self(
            'NabdaOTP API key is not configured. Please define NABDA_OTP_API_KEY in your environment configuration.',
            401
        );
    }

    public static function invalidApiKey(string $responseBody = ''): self
    {
        $details = $responseBody !== '' ? ": {$responseBody}" : '';

        return new self("Invalid NabdaOTP API Key (401){$details}", 401);
    }

    public static function instanceSuspended(string $responseBody = ''): self
    {
        $details = $responseBody !== '' ? ": {$responseBody}" : '';

        return new self("NabdaOTP Instance is suspended (403){$details}", 403);
    }

    /**
     * @param  array<string, mixed>|null  $context
     */
    public static function requestFailed(
        string $message,
        int $status,
        ?array $context = null,
        ?Throwable $previous = null
    ): self {
        return new self($message, $status, $context, $previous);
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
            'context_data' => $this->contextData,
        ]);
    }
}
