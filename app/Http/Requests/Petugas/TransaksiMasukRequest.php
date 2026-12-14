<?php

namespace App\Http\Requests\Petugas;

use App\JenisKendaraan;
use App\Support\Plat;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransaksiMasukRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['plat_nomor' => Plat::normalize((string) $this->input('plat_nomor'))]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scan_id' => ['nullable', 'uuid'],
            'alasan_manual' => ['required_without:scan_id', 'nullable', 'string', 'max:150'],
            'plat_nomor' => ['required', 'string', 'max:15', function ($attr, $value, $fail) {
                if (! Plat::isValid($value) && ! $this->boolean('format_tidak_standar')) {
                    $fail('Format plat tidak standar. Centang konfirmasi jika plat memang benar.');
                }
            }],
            'format_tidak_standar' => ['boolean'],
            'jenis_kendaraan' => ['required', Rule::enum(JenisKendaraan::class)],
            'area_parkir_id' => ['required', Rule::exists('area_parkirs', 'id')->where('is_aktif', true)],
            'warna' => ['nullable', 'string', 'max:20'],
            'pemilik' => ['nullable', 'string', 'max:100'],
        ];
    }
}
