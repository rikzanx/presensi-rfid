<?php

namespace App\Http\Requests;

use App\Services\RfidConverter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonRequest extends FormRequest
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
        return [
            'nomor_id' => ['required', 'string', 'max:50', 'unique:persons,nomor_id'],
            'nama' => ['required', 'string', 'max:150'],
            'tipe_karyawan' => ['required', Rule::in(['TKO', 'TKNO', 'EXTERNAL'])],
            'is_active' => ['nullable', 'boolean'],
            'card_uid' => ['nullable', 'string', 'max:64'],
            'card_label' => ['nullable', 'string', 'max:100'],
            'input_format' => ['nullable', Rule::in(array_keys(RfidConverter::formats()))],
        ];
    }
}
