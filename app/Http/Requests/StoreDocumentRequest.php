<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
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
        $allowedExtensions = config('filesystems.allowed_upload_extensions', []);

        return [
            'title' => ['required', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'min:3', 'max:500'],
            'folder_id' => [
                'nullable',
                Rule::exists('folders', 'id')->whereNull('deleted_at'),
            ],
            'file' => [
                'required',
                'file',
                'max:'.(int) config('filesystems.max_upload_size_kb'),
                'mimes:'.implode(',', $allowedExtensions),
                'extensions:'.implode(',', $allowedExtensions),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $allowedFormats = implode(', ', array_map(
            fn (string $extension) => '.'.strtoupper($extension),
            config('filesystems.allowed_upload_extensions', [])
        ));

        return [
            'comment.min' => 'El comentario debe tener al menos :min caracteres.',
            'comment.max' => 'El comentario no puede superar :max caracteres.',
            'file.max' => 'El archivo no puede superar el límite configurado de :max KB.',
            'file.mimes' => "El contenido del archivo no coincide con los formatos permitidos: {$allowedFormats}.",
            'file.extensions' => "El formato del archivo no está permitido. Usa uno de estos formatos: {$allowedFormats}.",
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'título',
            'comment' => 'comentario del cambio',
            'folder_id' => 'carpeta actual',
            'file' => 'archivo',
        ];
    }
}
