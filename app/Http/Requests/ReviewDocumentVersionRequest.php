<?php

namespace App\Http\Requests;

use App\Enums\DocumentReviewStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewDocumentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canReviewDocuments() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'review_status' => ['required', Rule::in(DocumentReviewStatus::values())],
            'review_comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
