<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentVersionRequest extends FormRequest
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
            'file' => ['required', 'file', 'max:'.(int) config('filesystems.max_upload_size_kb')],
            'comment' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Indica qué cambió en esta versión.',
            'comment.min' => 'El comentario debe tener al menos :min caracteres.',
            'comment.max' => 'El comentario no puede superar :max caracteres.',
            'file.max' => 'El archivo no puede superar el límite configurado de :max KB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'archivo',
            'comment' => 'comentario del cambio',
        ];
    }
}
