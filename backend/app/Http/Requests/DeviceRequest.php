<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $deviceId = $this->route('device')?->id;

        return [
            'device_code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9-]+$/i',
                Rule::unique('devices', 'device_code')->ignore($deviceId),
            ],
            'device_name' => [
                'required',
                'string',
                'max:150',
            ],
            'location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'device_code.required' => 'Kode perangkat wajib diisi.',
            'device_code.max' => 'Kode perangkat maksimal 50 karakter.',
            'device_code.unique' => 'Kode perangkat sudah terdaftar, gunakan kode lain.',
            'device_code.regex' => 'Kode perangkat hanya boleh huruf, angka, dan tanda hubung.',
            'device_name.required' => 'Nama perangkat wajib diisi.',
            'device_name.max' => 'Nama perangkat maksimal 150 karakter.',
            'location_id.required' => 'Lokasi penempatan perangkat wajib dipilih.',
            'location_id.exists' => 'Lokasi yang dipilih tidak tersedia.',
        ];
    }
}
