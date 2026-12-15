<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePersonRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $personId = $this->route('person') ? $this->route('person')->id : null;

        return [
            'nomor_id' => [
                'required',
                'string',
                'max:50',
                Rule::unique('persons', 'nomor_id')->ignore($personId),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'tipe_karyawan' => ['required', Rule::in(['TKO', 'TKNO', 'EXTERNAL'])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
