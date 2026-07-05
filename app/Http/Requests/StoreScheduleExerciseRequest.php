<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleExerciseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('schedule'));
    }

    /**
     * Coerce has_final_set to a real boolean so it's always present, even
     * when the checkbox is unchecked and the browser omits the field.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['has_final_set' => $this->boolean('has_final_set')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exercise_id' => [
                'required',
                'integer',
                Rule::exists('exercises', 'id')->where('user_id', $this->user()->id),
            ],
            'order' => ['required', 'integer', 'min:0'],
            'sets' => ['required', 'integer', 'min:0'],
            'reps' => ['nullable', 'integer', 'min:0'],
            'is_custom_reps' => ['boolean'],
            'custom_reps' => ['nullable', 'array'],
            'custom_reps.*' => ['integer', 'min:0'],
            'rest_seconds' => ['required', 'integer', 'min:0'],
            'has_final_set' => ['boolean'],
            'final_set_drop_percent' => ['nullable', 'required_if:has_final_set,true', 'integer', 'between:0,100'],
            'superset_group' => ['nullable', 'integer', 'min:1'],
            'weight_mode' => ['required', 'in:total,one_side'],
        ];
    }
}
