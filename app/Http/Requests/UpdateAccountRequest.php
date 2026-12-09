<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();

        if ($user === null || $user->isSandbox()) {
            return [];
        }

        $submittedEmail = strtolower(trim((string) $this->input('email', '')));
        $currentEmail = strtolower(trim((string) $user->email));
        $isEmailChanging = $submittedEmail !== '' && $submittedEmail !== $currentEmail;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (User::isNonRoutableEmail((string) $value)) {
                        $fail('Please use a real, deliverable email address.');
                    }
                },
            ],
        ];

        if ($isEmailChanging) {
            $rules['current_password'] = ['required', 'string', 'max:128', 'current_password'];
        }

        return $rules;
    }
}
