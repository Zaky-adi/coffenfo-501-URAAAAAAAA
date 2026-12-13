<?php

namespace App\Http\Requests;

class RegisterRequest extends ApiFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        $this->merge([
            'full_name' => is_string($this->input('full_name')) ? trim($this->input('full_name')) : $this->input('full_name'),
            'email' => is_string($email) ? strtolower(trim($email)) : $email,
            'username' => is_string($this->input('username')) ? strtolower(trim($this->input('username'))) : $this->input('username'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => [
                'required', 'string', 'min:8', 'max:128',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && (strcasecmp($value, (string) $this->input('email')) === 0
                        || strcasecmp($value, (string) $this->input('full_name')) === 0)) {
                        $fail('Kata sandi tidak boleh sama dengan email atau nama.');
                    }
                },
            ],
            'username' => ['nullable', 'string', 'min:3', 'max:40', 'unique:users,username'],
            'bean_type_id' => ['nullable', 'integer', 'exists:bean_types,id'],
            'roast_level_id' => ['nullable', 'integer', 'exists:roast_levels,id'],
            'personalization_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.string' => 'Nama lengkap harus berupa teks.',
            'full_name.max' => 'Nama lengkap maksimal :max karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.string' => 'Email harus berupa teks.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal :max karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.max' => 'Kata sandi maksimal :max karakter.',
            'username.string' => 'Username harus berupa teks.',
            'username.min' => 'Username minimal :min karakter.',
            'username.max' => 'Username maksimal :max karakter.',
            'username.unique' => 'Username sudah digunakan.',
            'bean_type_id.integer' => 'Pilihan preferensi beans tidak valid.',
            'bean_type_id.exists' => 'Pilihan preferensi beans tidak ditemukan.',
            'roast_level_id.integer' => 'Pilihan profil roasting tidak valid.',
            'roast_level_id.exists' => 'Pilihan profil roasting tidak ditemukan.',
        ];
    }

}

