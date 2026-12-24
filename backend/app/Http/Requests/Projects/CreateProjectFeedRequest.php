<?php

namespace App\Http\Requests\Projects;

use App\Enums\PlatformEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateProjectFeedRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:255'], 
            'platform' => ['required','sting', Rule::enum(PlatformEnum::class)],
            'filter_rules' => ['nullable','array'],
            'pricing_rules' => ['nullable','array'],
            'platform_settings' => ['nullable','array'],
        ];
    }
}
