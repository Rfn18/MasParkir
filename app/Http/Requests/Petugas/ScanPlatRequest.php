<?php

namespace App\Http\Requests\Petugas;

use App\StatusTransaksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanPlatRequest extends FormRequest
{
    public function authorize(): bool { 
        return true; 
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
            'tipe' => ['required', Rule::enum(StatusTransaksi::class)],
        ];
    }
}