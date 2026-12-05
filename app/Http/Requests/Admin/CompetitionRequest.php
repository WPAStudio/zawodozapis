<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompetitionRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $event = $this->route('event');
        $competition = $this->route('competition');
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'alpha_dash:ascii', 'max:50', Rule::unique('competitions', 'code')->where('event_id', $event->id)->ignore($competition?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'rules' => ['nullable', 'string', 'max:10000'],
            'price_pln' => ['required', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'allows_multiple_starts' => ['nullable', 'boolean'],
            'start_time_required' => ['nullable', 'boolean'],
            'waitlist_enabled' => ['nullable', 'boolean'],
        ];
    }

    public function converted(): array
    {
        $data = $this->validated();
        $data['price_minor'] = (int) round((float) $data['price_pln'] * 100);
        unset($data['price_pln']);
        foreach (['is_active', 'allows_multiple_starts', 'start_time_required', 'waitlist_enabled'] as $field) {
            $data[$field] = $this->boolean($field);
        }
        return $data;
    }
}
