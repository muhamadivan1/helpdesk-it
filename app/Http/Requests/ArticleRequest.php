<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaff();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')],
            'body' => ['required', 'string', 'min:20', 'max:20000'],
            'is_published' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'judul', 'body' => 'isi artikel', 'category_id' => 'kategori'];
    }
}
