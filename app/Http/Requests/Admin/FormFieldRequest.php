<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormFieldRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    protected function prepareForValidation(): void
    {
        $field = $this->route('field');
        if ($field && ! $this->has('key')) $this->merge(['key' => $field->key]);
    }
    public function rules(): array
    {
        $field = $this->route('field');
        return [
            'scope' => ['required', Rule::in(['payer', 'participant', 'entry'])],
            'key' => ['required', 'alpha_dash:ascii', 'max:80', Rule::unique('form_fields', 'key')->where('event_id', $this->route('event')->id)->where('scope', $this->input('scope'))->ignore($field?->id)],
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['text', 'textarea', 'number', 'email', 'phone', 'date', 'select', 'radio', 'checkbox', 'multiselect'])],
            'help_text' => ['nullable', 'string', 'max:2000'],
            'default_value' => ['nullable', 'string', 'max:2000'],
            'options' => ['nullable', 'string', 'max:10000'],
            'min' => ['nullable', 'numeric'], 'max' => ['nullable', 'numeric'],
            'min_length' => ['nullable', 'integer', 'min:0', 'max:10000'], 'max_length' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_required' => ['nullable', 'boolean'], 'is_active' => ['nullable', 'boolean'],
        ];
    }
}
