<?php

namespace App\Services\Porta;

use Illuminate\Support\Facades\Http;
use Throwable;

class OpenAiAccessVerifier
{
    /**
     * Verify that the configured credential can retrieve the configured model.
     * This request does not submit customer content or invoke image generation.
     *
     * @return array{configured: bool, verified: bool, model: ?string, status: string, message: string}
     */
    public function verify(): array
    {
        $apiKey = config('porta.openai.api_key');
        $model = config('porta.openai.model');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            return $this->result(false, false, $model, 'missing_configuration', 'OpenAI API key is not configured on the server.');
        }

        if (! is_string($model) || trim($model) === '') {
            return $this->result(true, false, null, 'missing_configuration', 'OpenAI image model is not configured on the server.');
        }

        $baseUrl = rtrim((string) config('porta.openai.base_url', 'https://api.openai.com/v1'), '/');

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout((int) config('porta.openai.connect_timeout', 5))
                ->timeout((int) config('porta.openai.timeout', 15))
                ->get($baseUrl.'/models/'.rawurlencode($model));
        } catch (Throwable) {
            return $this->result(true, false, $model, 'connection_error', 'OpenAI could not be reached. Check network access and try again.');
        }

        if ($response->successful() && $response->json('id') === $model) {
            return $this->result(true, true, $model, 'verified', 'The configured credential can retrieve this model. Image editing has not been tested.');
        }

        return match ($response->status()) {
            401 => $this->result(true, false, $model, 'authentication_failed', 'OpenAI did not accept the configured credential.'),
            403 => $this->result(true, false, $model, 'access_denied', 'The configured credential does not have access to this model.'),
            404 => $this->result(true, false, $model, 'model_unavailable', 'The configured model was not found or is unavailable to this project.'),
            429 => $this->result(true, false, $model, 'rate_limited', 'OpenAI rate limited the verification request. Try again later.'),
            default => $this->result(true, false, $model, 'verification_failed', 'OpenAI model access could not be verified. Check server configuration and try again.'),
        };
    }

    /** @return array{configured: bool, verified: bool, model: ?string, status: string, message: string} */
    private function result(bool $configured, bool $verified, ?string $model, string $status, string $message): array
    {
        return [
            'configured' => $configured,
            'verified' => $verified,
            'model' => $model,
            'status' => $status,
            'message' => $message,
        ];
    }
}
