<?php

namespace App\Http\Requests;

use App\Services\ArticleBodySanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'body' => ['required', 'string', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $body = $this->input('body');

        if (! is_string($body) || strlen($body) > 65535) {
            return;
        }

        $visible = trim(html_entity_decode(
            strip_tags(app(ArticleBodySanitizer::class)->sanitize($body)),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        ));

        if ($visible === '') {
            $this->merge([
                'body' => '',
            ]);
        }
    }
}
