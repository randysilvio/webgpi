<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Email dipakai untuk mengatur ulang kata sandi, jadi menggantinya perlu kata sandi saat ini.
            'kata_sandi_email' => [Rule::requiredIf(fn () => $this->input('email') !== $this->user()->email), 'nullable', 'current_password'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'kata_sandi_email.required' => 'Isi kata sandi saat ini untuk mengganti email.',
            'kata_sandi_email.current_password' => 'Kata sandi saat ini tidak benar.',
        ];
    }
}
