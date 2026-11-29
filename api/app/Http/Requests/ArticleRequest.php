<?php

namespace App\Http\Requests;

use App\Services\ArticleBodySanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ArticleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:65535'],
            'image' => [
                'nullable',
                File::image()
                    ->max(2 * 1024)
                    ->dimensions(Rule::dimensions()->maxWidth(4096)->maxHeight(4096))
                    ->rules('mimes:jpg,jpeg,png,gif,webp'),
            ],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $content = $this->input('content');

        if (! is_string($content) || strlen($content) > 65535) {
            return;
        }

        $visible = trim(html_entity_decode(
            strip_tags(app(ArticleBodySanitizer::class)->sanitize($content)),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        ));

        if ($visible === '') {
            $this->merge([
                'content' => '',
            ]);
        }
    }
}
