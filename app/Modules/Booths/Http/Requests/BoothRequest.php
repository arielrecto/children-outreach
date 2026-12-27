<?php

namespace App\Modules\Booths\Http\Requests;

use App\Models\User;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Booths\Enums\BoothType;
use App\Modules\Booths\Models\Booth;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BoothRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(BoothType::class)],
            'name' => ['required', 'string', 'max:255'],
            'is_open' => ['required', 'boolean'],
            'merchants' => ['present', 'array'],
            'merchants.*' => ['integer', Rule::in(self::availableMerchants()->pluck('id'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['merchants.*.in' => 'One of these users can no longer run a booth.'];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $booth = $this->route('booth');

                if ($booth instanceof Booth
                    && $booth->type->value !== $this->input('type')
                    && $booth->pointTransactions()->exists()) {
                    $validator->errors()->add('type', 'The type cannot change after students have been scanned.');
                }
            },
        ];
    }

    /**
     * Users whose role lets them run booths.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    public static function availableMerchants(): Collection
    {
        return User::query()
            ->whereRelation('roles.permissions', 'name', PermissionName::RunBooths->value)->orderBy('name')->get()
            ->toBase()
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name]);
    }
}
