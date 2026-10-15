<?php

namespace App\Http\Requests\Problem;

use App\Models\ProblemComment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProblemCommentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // "admin" middleware already gates this route.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ProblemComment::STATUS_VISIBLE, ProblemComment::STATUS_HIDDEN])],
        ];
    }
}
