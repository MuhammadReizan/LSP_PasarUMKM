<?php

namespace App\Http\Requests;

use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'min:20'],
            'type' => ['required', Rule::in(array_keys(Announcement::TYPES))],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'video_url' => ['nullable', 'url', 'regex:/(youtube\.com|youtu\.be)/i'],
            'is_pinned' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_pinned' => $this->boolean('is_pinned'),
            'is_published' => $this->boolean('is_published'),
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'excerpt' => 'ringkasan',
            'content' => 'isi pengumuman',
            'type' => 'jenis',
            'image' => 'gambar',
            'video_url' => 'tautan YouTube',
            'published_at' => 'tanggal terbit',
        ];
    }

    public function messages(): array
    {
        return ['video_url.regex' => 'Tautan video harus berasal dari YouTube.'];
    }
}
