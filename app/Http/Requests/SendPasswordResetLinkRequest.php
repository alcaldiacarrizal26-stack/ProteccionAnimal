<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;

class SendPasswordResetLinkRequest extends PortalFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return ['email' => ['required', 'email']];
    }
}
