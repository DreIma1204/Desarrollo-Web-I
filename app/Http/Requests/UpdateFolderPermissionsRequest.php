<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFolderPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrador() === true;
    }

    public function rules(): array
    {
        $rules = [];
        foreach (UserRole::cases() as $role) {
            $rules['permissions.'.$role->value] = ['nullable', Rule::in(['none', 'read', 'review', 'edit'])];
        }

        return $rules;
    }
}
