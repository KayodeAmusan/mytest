<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPracticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('hubIdentity')?->role === 'student';
    }

    public function rules(): array
    {
        return [
            'responses' => ['required', 'array', 'min:1', 'max:180'],
            'responses.*.question_id' => ['required', 'string', 'max:128', 'distinct'],
            'responses.*.selected_answer' => ['required', 'string', 'max:32'],
            'responses.*.duration_seconds' => ['nullable', 'integer', 'min:0', 'max:7200'],
        ];
    }
}
