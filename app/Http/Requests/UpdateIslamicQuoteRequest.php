<?php

namespace App\Http\Requests;

use App\Enums\IslamicQuoteCategory;
use App\Enums\IslamicQuoteStatus;
use App\Models\IslamicQuote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIslamicQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quote = $this->route('islamicQuote');

        return $quote instanceof IslamicQuote && ($this->user()?->can('update', $quote) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'quote_text' => ['required', 'string', 'max:10000'],
            'reference' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(IslamicQuoteCategory::class)],
            'status' => ['required', Rule::enum(IslamicQuoteStatus::class)],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quote_text.required' => 'Teks kutipan wajib diisi.',
            'reference.required' => 'Referensi wajib diisi.',
            'category.required' => 'Kategori wajib dipilih.',
            'status.required' => 'Status wajib dipilih.',
            'published_at.date' => 'Waktu publikasi tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul',
            'quote_text' => 'Teks kutipan',
            'reference' => 'Referensi',
            'category' => 'Kategori',
            'status' => 'Status',
            'display_order' => 'Urutan tampil',
            'published_at' => 'Waktu publikasi',
        ];
    }
}
