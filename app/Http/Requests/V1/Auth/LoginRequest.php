<?php

namespace App\Http\Requests\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => 'อีเมล',
            'password' => 'รหัสผ่าน',
            'remember' => 'ตัวเลือกจดจำการเข้าสู่ระบบ',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'กรุณากรอก:attribute',
            'string' => ':attributeต้องเป็นข้อความ',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'remember.boolean' => 'ตัวเลือกจดจำการเข้าสู่ระบบไม่ถูกต้อง',
        ];
    }
}
