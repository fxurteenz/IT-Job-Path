<?php

namespace App\Http\Requests\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class RegisterEmployerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name' => 'ชื่อบริษัท',
            'name' => 'ชื่อผู้ติดต่อ',
            'email' => 'อีเมล',
            'password' => 'รหัสผ่าน',
            'password_confirmation' => 'รหัสผ่านอีกครั้ง',
            'contact_phone' => 'เบอร์โทรศัพท์ติดต่อ',
            'website' => 'เว็บไซต์',
            'description' => 'รายละเอียดบริษัท',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'กรุณากรอก:attribute',
            'string' => ':attributeต้องเป็นข้อความ',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.unique' => 'อีเมลนี้ถูกใช้งานในระบบแล้ว',
            'max.string' => ':attributeต้องไม่เกิน :max ตัวอักษร',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'การยืนยันรหัสผ่านไม่ตรงกัน',
            'website.url' => 'กรุณากรอกเว็บไซต์ที่ขึ้นต้นด้วย http:// หรือ https://',
        ];
    }
}
