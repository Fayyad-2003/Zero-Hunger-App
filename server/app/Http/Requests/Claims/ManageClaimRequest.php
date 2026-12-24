<?php

namespace App\Http\Requests\Claims;

use Illuminate\Foundation\Http\FormRequest;

class ManageClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', $this->route('claim')) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
