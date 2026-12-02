<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class PortalFormRequest extends FormRequest
{
    protected array $roles = [];

    public function authorize(): bool
    {
        return in_array($this->user()?->role, $this->roles, true);
    }
}
