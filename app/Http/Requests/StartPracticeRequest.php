<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartPracticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('hubIdentity')?->role === 'student';
    }

    public function rules(): array
    {
        return [
            'exam_type' => ['required', Rule::in(['jamb', 'waec', 'neco'])],
            'subject' => ['required', 'string', 'max:96', 'regex:/^[\pL\pN .&()\/-]+$/u'],
            'preset' => ['required', Rule::in(['micro_test_10', 'jamb_standard_40', 'jamb_english_60', 'jamb_utme_180', 'waec_standard_50'])],
        ];
    }
}
