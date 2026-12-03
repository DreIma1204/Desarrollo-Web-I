<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RenameDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageDocuments() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['title' => 'nombre del documento'];
    }
}
