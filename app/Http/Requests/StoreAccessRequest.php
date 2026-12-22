<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('hubIdentity')?->role === 'student';
    }

    public function rules(): array
    {
        return [
            'exam_bodies' => ['required', 'array', 'min:1', 'max:3'],
            'exam_bodies.*' => ['required', 'string', Rule::in(['jamb', 'waec', 'neco'])],
            'subjects' => ['nullable', 'array', 'max:12'],
            'subjects.*' => ['string', 'max:96', 'distinct'],
            'request_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
