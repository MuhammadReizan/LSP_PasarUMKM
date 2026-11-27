<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'umkm_name' => ['required', 'string', 'max:120'],
            'umkm_city' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'min:20'],
            'price' => ['required', 'integer', 'min:500', 'max:100000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'weight' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'unit' => ['required', 'string', 'max:30'],
            'image' => [$this->isMethod('post') ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'video_url' => ['nullable', 'url', 'regex:/(youtube\.com|youtu\.be)/i'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:20480'],
            'remove_video' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'price' => preg_replace('/\D/', '', (string) $this->input('price')),
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'remove_video' => $this->boolean('remove_video'),
        ]);
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'kategori',
            'name' => 'nama produk',
            'umkm_name' => 'nama UMKM',
            'umkm_city' => 'kota UMKM',
            'description' => 'deskripsi',
            'price' => 'harga',
            'stock' => 'stok',
            'weight' => 'berat',
            'unit' => 'satuan',
            'image' => 'foto produk',
            'video_url' => 'tautan YouTube',
            'video' => 'file video',
        ];
    }

    public function messages(): array
    {
        return ['video_url.regex' => 'Tautan video harus berasal dari YouTube.'];
    }
}
