<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSensorReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_code' => [
                'required',
                'string',
                'max:50',
            ],

            'gas_value' => [
                'required',
                'integer',
                'min:0',
                'max:65535',
            ],

            'temperature' => [
                'required',
                'numeric',
                'between:-40,80',
            ],

            'humidity' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'recorded_at' => [
                'required',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'device_code.required' => 'Kode perangkat wajib diisi.',
            'gas_value.required' => 'Nilai sensor gas wajib diisi.',
            'gas_value.integer' => 'Nilai sensor gas harus berupa bilangan bulat.',
            'temperature.required' => 'Suhu wajib diisi.',
            'humidity.required' => 'Kelembapan wajib diisi.',
            'humidity.between' => 'Kelembapan harus berada antara 0 sampai 100.',
            'recorded_at.required' => 'Waktu pengukuran wajib diisi.',
            'recorded_at.date' => 'Format waktu pengukuran tidak valid.',
        ];
    }
}
