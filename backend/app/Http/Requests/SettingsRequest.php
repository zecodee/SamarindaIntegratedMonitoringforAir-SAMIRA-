<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gas_moderate' => [
                'required',
                'integer',
                'min:0',
                'max:65534',
            ],
            'gas_unhealthy' => [
                'required',
                'integer',
                'min:0',
                'max:65535',
                'gt:gas_moderate',
            ],
            'gas_dangerous' => [
                'required',
                'integer',
                'min:0',
                'max:65535',
                'gt:gas_unhealthy',
            ],
            'offline_minutes' => [
                'required',
                'integer',
                'min:1',
                'max:1440',
            ],
            'institute' => [
                'required',
                'string',
                'max:150',
            ],
            'google_maps_api_key' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'gas_moderate.required' => 'Ambang batas kategori Sedang wajib diisi.',
            'gas_moderate.integer' => 'Ambang harus berupa bilangan bulat.',
            'gas_unhealthy.greater_than' => 'Ambang Tidak Sehat harus lebih besar dari ambang Sedang.',
            'gas_unhealthy.gt' => 'Ambang Tidak Sehat harus lebih besar dari ambang Sedang.',
            'gas_dangerous.greater_than' => 'Ambang Berbahaya harus lebih besar dari ambang Tidak Sehat.',
            'gas_dangerous.gt' => 'Ambang Berbahaya harus lebih besar dari ambang Tidak Sehat.',
            'gas_*.max' => 'Ambang maksimal 65535 (rentang bacaan sensor).',
            'offline_minutes.required' => 'Batas waktu offline wajib diisi.',
            'offline_minutes.max' => 'Batas waktu offline maksimal 1440 menit (1 hari).',
            'institute.required' => 'Nama instansi wajib diisi.',
            'institute.max' => 'Nama instansi maksimal 150 karakter.',
        ];
    }
}
