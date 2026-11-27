<x-layouts.admin :title="$announcement->exists ? 'Edit Pengumuman' : 'Buat Pengumuman'">
    <a href="{{ route('admin.announcements.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Daftar pengumuman</a>
    <x-page-header :title="$announcement->exists ? 'Edit Pengumuman' : 'Buat Pengumuman'" />

    <form method="POST" action="{{ $announcement->exists ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" enctype="multipart/form-data"
        class="grid gap-6 lg:grid-cols-3" x-data="{ title: @js(old('title', $announcement->title)), content: @js(old('content', $announcement->content)) }">
        @csrf
        @if ($announcement->exists) @method('PUT') @endif

        <div class="space-y-6 lg:col-span-2">
            <section class="card card-body space-y-5">
                <div>
                    <label for="title" class="label">Judul <span class="text-rose-500">*</span></label>
                    <input id="title" name="title" x-model="title" maxlength="180" required class="input text-base font-semibold @error('title') input-error @enderror" placeholder="Judul pengumuman yang jelas">
                    <p class="hint flex justify-between">@error('title')<span class="text-rose-600">{{ $message }}</span>@else<span></span>@enderror <span x-text="title.length + '/180'"></span></p>
                </div>
                <x-field name="excerpt" label="Ringkasan (opsional)" :value="$announcement->excerpt" maxlength="255" hint="Kosongkan untuk dibuat otomatis dari isi." />
                <div>
                    <label for="content" class="label">Isi pengumuman <span class="text-rose-500">*</span></label>
                    <textarea id="content" name="content" x-model="content" rows="12" required class="input leading-relaxed @error('content') input-error @enderror" placeholder="Tulis isi pengumuman. Pisahkan paragraf dengan baris kosong."></textarea>
                    <p class="hint flex justify-between">@error('content')<span class="text-rose-600">{{ $message }}</span>@else<span>Pisahkan paragraf dengan satu baris kosong.</span>@enderror <span x-text="content.length + ' karakter'"></span></p>
                </div>
            </section>

            <section class="card card-body space-y-5">
                <h2 class="font-bold">Multimedia</h2>
                <div x-data="filePreview('{{ $announcement->imageUrl() }}')">
                    <label class="label">Gambar sampul</label>
                    <label class="flex aspect-[21/9] cursor-pointer items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-stone-300 bg-stone-50 text-center transition hover:border-brand-400">
                        <template x-if="preview"><img :src="preview" class="size-full object-cover" alt=""></template>
                        <template x-if="!preview"><span class="text-sm text-stone-500"><x-icon name="image" class="mx-auto mb-2 size-8 text-stone-400" /><b class="text-brand-700">Pilih gambar</b> · maks. 2 MB</span></template>
                        <input type="file" name="image" accept="image/*" data-max-mb="2" class="sr-only" @change="pick">
                    </label>
                    @error('image')<p class="error-text">{{ $message }}</p>@enderror
                    @if ($announcement->image)
                        <label class="mt-2 flex items-center gap-2 text-sm text-rose-600"><input type="checkbox" name="remove_image" value="1" class="rounded border-stone-300 text-rose-600 focus:ring-rose-500"> Hapus gambar</label>
                    @endif
                </div>
                <x-field name="video_url" type="url" label="Video YouTube (opsional)" :value="$announcement->video_url" icon="video" placeholder="https://www.youtube.com/watch?v=…" />
            </section>
        </div>

        <div class="space-y-6">
            <section class="card card-body space-y-5">
                <h2 class="font-bold">Publikasi</h2>
                <div>
                    <p class="label">Jenis</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (\App\Models\Announcement::TYPES as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="{{ $value }}" class="peer sr-only" @checked(old('type', $announcement->type) === $value)>
                                <span class="block rounded-xl border-2 border-stone-200 px-2 py-2 text-center text-sm font-semibold text-stone-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-800">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <x-field name="published_at" type="datetime-local" label="Tanggal terbit" :value="optional($announcement->published_at)->format('Y-m-d\TH:i')" hint="Kosongkan untuk terbit sekarang. Isi tanggal mendatang untuk menjadwalkan." />
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $announcement->is_published)) class="mt-0.5 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
                    <span class="text-sm"><b>Terbitkan</b><br><span class="text-stone-500">Hilangkan centang untuk menyimpan sebagai draf.</span></span>
                </label>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $announcement->is_pinned)) class="mt-0.5 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
                    <span class="text-sm"><b>Sematkan di atas</b><br><span class="text-stone-500">Selalu tampil paling atas.</span></span>
                </label>
            </section>

            <div class="flex gap-2 lg:sticky lg:top-24">
                <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline flex-1">Batal</a>
                <button class="btn btn-primary flex-1"><x-icon name="check" class="size-4" /> Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
