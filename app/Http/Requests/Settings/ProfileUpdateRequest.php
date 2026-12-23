<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Services\Locales;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'no_tps' => ['nullable', 'string', 'max:50'],
            'no_tvq' => ['nullable', 'string', 'max:50'],
            'slug' => ['nullable', 'string', 'max:100', 'regex:'.\App\Models\User::SLUG_REGEX, Rule::unique(User::class)->ignore($this->user()->id)],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'freelancer_location' => ['nullable', 'string', 'max:255'],
            'profile_visible' => ['boolean'],
            'billing_name' => ['nullable', 'string', 'max:255'],
            'billing_address_line_1' => ['nullable', 'string', 'max:255'],
            'billing_address_line_2' => ['nullable', 'string', 'max:255'],
            'billing_zip_code' => ['nullable', 'string', 'max:10'],
            'billing_city' => ['nullable', 'string', 'max:255'],
            'billing_province' => ['nullable', 'string', 'max:2'],
            'billing_country' => ['nullable', 'string', 'max:2'],
            'billing_phone' => ['nullable', 'string', 'max:50'],
            'billing_website' => ['nullable', 'string', 'max:255'],
            'billing_product_name' => ['nullable', 'string', 'max:255'],
            // Langue d'interface : une des langues actives (null = langue par défaut)
            'locale' => ['nullable', 'string', Rule::in(app(Locales::class)->codes())],
        ];
    }
}
