<?php

namespace App\Modules\Access\Http\Requests;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

class UserRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        $target = $this->target();

        return $target === null || $this->user()->canManageUser($target);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $target = $this->target();

        return [
            ...$this->profileRules($target?->id),
            'password' => [$target === null ? 'required' : 'nullable', 'string', Password::default()],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['roles.required' => 'Choose at least one role.'];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var list<string> $names */
                $names = $this->input('roles');
                $roles = Role::query()->with('permissions')->whereIn('name', $names)->get();

                if (! $roles->every(fn (Role $role): bool => $this->user()->canAssignRole($role))) {
                    $validator->errors()->add('roles', 'You cannot give a role with more access than your own.');
                }

                if ($this->target()?->isLastAdmin() && ! in_array(User::ADMIN_ROLE, $names, true)) {
                    $validator->errors()->add('roles', 'This is the only admin. Make someone else an admin first.');
                }
            },
        ];
    }

    private function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
