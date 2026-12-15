<?php

namespace App\Http\Requests;

use App\Services\RfidConverter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonCardRequest extends FormRequest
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
            'card_uid' => ['required', 'string', 'max:64'],
            'label' => ['nullable', 'string', 'max:100'],
            'input_format' => ['required', Rule::in(array_keys(RfidConverter::formats()))],
        ];
    }
}
