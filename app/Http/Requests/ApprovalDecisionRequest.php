<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApprovalDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->attributes->get('hubIdentity')?->role, ['admin', 'school_admin', 'teacher'], true);
    }

    public function rules(): array
    {
        return ['action' => ['required', Rule::in(['approve', 'reject'])], 'reason' => ['nullable', 'string', 'max:1000']];
    }
}
