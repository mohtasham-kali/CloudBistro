<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ThemeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'theme_logo'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=32,min_height=32,max_width=2048,max_height=2048'],
            'theme_favicon_logo'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:ratio=1,min_width=32,min_height=32,max_width=512,max_height=512'],
            'theme_footer_logo'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=32,min_height=32,max_width=2048,max_height=2048'],
            'theme_app_logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:ratio=1,min_width=64,min_height=64,max_width=1024,max_height=1024'],
            'theme_app_name'        => ['nullable', 'string', 'max:80'],
            'theme_tagline'         => ['nullable', 'string', 'max:160'],
            'theme_primary_color'   => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_secondary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}