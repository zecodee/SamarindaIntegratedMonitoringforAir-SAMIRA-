<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $locationId = $this->route('location')?->id;

        return [
            'location_name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('locations', 'location_name')->ignore($locationId),
            ],
            'address' => [
                'nullable',
                'string',
                'max:500',
            ],
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'location_name.required' => 'Nama lokasi wajib diisi.',
            'location_name.max' => 'Nama lokasi maksimal 150 karakter.',
            'location_name.unique' => 'Nama lokasi sudah terdaftar.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'latitude.between' => 'Garis lintang harus antara -90 sampai 90.',
            'longitude.between' => 'Garis bujur harus antara -180 sampai 180.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ];
    }
}
