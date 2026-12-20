<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // semua pengguna login boleh membuat tiket
    }

    public function rules(): array
    {
        $att = config('helpdesk.attachments');

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'attachments' => ['array', 'max:'.$att['max_files']],
            'attachments.*' => ['file', 'max:'.$att['max_kb'], 'mimes:'.implode(',', $att['mimes'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'description' => 'deskripsi',
            'category_id' => 'kategori',
            'priority' => 'prioritas',
            'attachments.*' => 'lampiran',
        ];
    }
}
