<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function resolvedIdempotencyKey(): ?string
    {
        $header = $this->header('Idempotency-Key');
        $body = $this->input('idempotency_key');
        $raw = is_string($header) && $header !== '' ? $header : (is_string($body) && $body !== '' ? $body : null);

        return $raw !== null ? mb_substr(trim($raw), 0, 100) : null;
    }
}
