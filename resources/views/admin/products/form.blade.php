<x-layouts.admin :title="$product->exists ? 'Edit Produk' : 'Tambah Produk'">
    <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Daftar produk</a>
    <x-page-header :title="$product->exists ? 'Edit Produk' : 'Tambah Produk Baru'" :description="$product->exists ? $product->name : 'Lengkapi informasi produk UMKM.'" />

    @if ($errors->any())
        <x-alert type="danger" title="Gagal menyimpan produk" class="mb-6">Periksa kembali {{ $errors->count() }} isian yang ditandai merah.</x-alert>
    @endif

    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="space-y-6 lg:col-span-2">
            <section class="card card-body space-y-5">
                <h2 class="font-bold">Informasi Produk</h2>
                <x-field name="name" label="Nama produk" :value="$product->name" placeholder="Contoh: Kopi Robusta Semendo 250g" required />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="umkm_name" label="Nama UMKM / produsen" :value="$product->umkm_name" icon="store" required />
                    <x-field name="umkm_city" label="Kota asal" :value="$product->umkm_city" icon="map-pin" />
                </div>
                <div>
                    <label for="category_id" class="label">Kategori <span class="text-rose-500">*</span></label>
                    <select id="category_id" name="category_id" class="input @error('category_id') input-error @enderror" required>
                        <option value="">Pilih kategori…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->icon }} {{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <x-field name="description" type="textarea" label="Deskripsi" :value="$product->description" rows="6" hint="Jelaskan bahan, keunggulan, ukuran, dan cara penyimpanan." required />
            </section>

            <section class="card card-body space-y-5">
                <h2 class="font-bold">Harga & Stok</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div x-data="rupiahInput('{{ old('price', $product->price) }}')">
                        <label for="price" class="label">Harga <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-stone-500">Rp</span>
                            <input id="price" name="price" inputmode="numeric" x-model="display" @input="onInput" class="input pl-10 @error('price') input-error @enderror" required>
                        </div>
                        @error('price')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <x-field name="unit" label="Satuan" :value="$product->unit" placeholder="pcs, bungkus, botol…" required />
                    <x-field name="stock" type="number" label="Stok" :value="$product->stock ?? 0" min="0" required />
                    <x-field name="weight" type="number" label="Berat (gram)" :value="$product->weight" min="0" />
                </div>
            </section>

            <section class="card card-body space-y-5">
                <div>
                    <h2 class="font-bold">Video Produk <span class="text-sm font-normal text-stone-400">(opsional)</span></h2>
                    <p class="text-sm text-stone-500">Tampilkan proses pembuatan atau cara pakai. Pilih tautan YouTube atau unggah file.</p>
                </div>
                <x-field name="video_url" type="url" label="Tautan YouTube" :value="$product->video_url" icon="video" placeholder="https://www.youtube.com/watch?v=…" />

                <div x-data="filePreview('{{ $product->videoUrl() }}')">
                    <label class="label">atau unggah file video (MP4/WEBM, maks. 20 MB)</label>
                    <template x-if="preview"><video :src="preview" controls class="mb-3 max-h-56 w-full rounded-xl bg-black"></video></template>
                    <input type="file" name="video" accept="video/mp4,video/webm" data-max-mb="20" @change="pick" class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                    @error('video')<p class="error-text">{{ $message }}</p>@enderror
                    @if ($product->video_path)
                        <label class="mt-3 flex items-center gap-2 text-sm text-rose-600"><input type="checkbox" name="remove_video" value="1" class="rounded border-stone-300 text-rose-600 focus:ring-rose-500"> Hapus video yang sudah diunggah</label>
                    @endif
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card card-body" x-data="filePreview('{{ $product->imageUrl() }}')">
                <h2 class="font-bold">Foto Produk @unless ($product->exists)<span class="text-rose-500">*</span>@endunless</h2>
                <label class="mt-4 flex aspect-square cursor-pointer flex-col items-center justify-center gap-3 overflow-hidden rounded-2xl border-2 border-dashed text-center transition hover:border-brand-400 @error('image') border-rose-300 bg-rose-50/40 @else border-stone-300 bg-stone-50 @enderror">
                    <template x-if="preview"><img :src="preview" class="size-full object-cover" alt="Pratinjau"></template>
                    <template x-if="!preview">
                        <span class="flex flex-col items-center gap-2 p-6 text-sm text-stone-500">
                            <span class="flex size-12 items-center justify-center rounded-2xl bg-white text-stone-400 shadow-xs"><x-icon name="image" class="size-6" /></span>
                            <span><b class="text-brand-700">Pilih foto</b><br>JPG, PNG, WEBP · maks. 2 MB</span>
                        </span>
                    </template>
                    <input type="file" name="image" accept="image/*" data-max-mb="2" class="sr-only" @change="pick">
                </label>
                <p class="mt-2 truncate text-xs text-stone-500" x-text="name ?? 'Rasio 1:1 disarankan agar tampil rapi.'"></p>
                @error('image')<p class="error-text">{{ $message }}</p>@enderror
            </section>

            <section class="card card-body space-y-4">
                <h2 class="font-bold">Pengaturan Tampil</h2>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="mt-0.5 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
                    <span class="text-sm"><b>Aktif</b><br><span class="text-stone-500">Produk tampil di katalog & bisa dibeli.</span></span>
                </label>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="mt-0.5 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
                    <span class="text-sm"><b>Produk unggulan</b><br><span class="text-stone-500">Ditampilkan di beranda.</span></span>
                </label>
            </section>

            <div class="flex gap-2 lg:sticky lg:top-24">
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline flex-1">Batal</a>
                <button class="btn btn-primary flex-1"><x-icon name="check" class="size-4" /> Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
