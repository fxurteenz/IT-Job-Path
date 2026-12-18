<?php

namespace App\Http\Requests\V1\Public;

use Illuminate\Foundation\Http\FormRequest;

final class MasterDataRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string'],
            'q' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.string' => 'หมวดหมู่ต้องเป็นข้อความ',
            'q.string' => 'คำค้นต้องเป็นข้อความ',
        ];
    }
}
