<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('comment', $this->route('ticket'));
    }

    public function rules(): array
    {
        $att = config('helpdesk.attachments');

        return [
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'is_internal' => ['boolean'],
            'attachments' => ['array', 'max:'.$att['max_files']],
            'attachments.*' => ['file', 'max:'.$att['max_kb'], 'mimes:'.implode(',', $att['mimes'])],
        ];
    }

    public function attributes(): array
    {
        return ['body' => 'pesan', 'attachments.*' => 'lampiran'];
    }
}
