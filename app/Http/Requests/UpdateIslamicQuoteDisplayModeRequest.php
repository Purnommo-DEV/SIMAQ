<?php

namespace App\Http\Requests;

use App\Enums\IslamicQuoteDisplayMode;
use App\Models\IslamicQuote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIslamicQuoteDisplayModeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateDisplayMode', IslamicQuote::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'display_mode' => ['required', Rule::enum(IslamicQuoteDisplayMode::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'display_mode.required' => 'Mode tampilan wajib dipilih.',
        ];
    }
}
