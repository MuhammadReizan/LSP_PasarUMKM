<x-layouts.admin title="Kategori">
    <div x-data="{ open: {{ $errors->any() ? 'true' : 'false' }}, edit: null, form: { name: @js(old('name', '')), description: @js(old('description', '')), icon: @js(old('icon', '📦')) },
        create() { this.edit = null; this.form = { name: '', description: '', icon: '📦' }; this.open = true },
        update(c) { this.edit = c.id; this.form = { name: c.name, description: c.description ?? '', icon: c.icon ?? '📦' }; this.open = true } }">

        <x-page-header title="Kategori Produk" description="Kelompokkan produk agar mudah ditemukan pembeli.">
            <button @click="create()" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Tambah Kategori</button>
        </x-page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($categories as $category)
                <div class="card flex items-start gap-4 p-5">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-paper text-3xl ring-1 ring-stone-200">{{ $category->icon ?? '📦' }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">{{ $category->name }}</p>
                        <p class="line-clamp-2 text-sm text-stone-500">{{ $category->description ?? '—' }}</p>
                        <p class="mt-2 text-xs font-semibold text-brand-700">{{ $category->products_count }} produk</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <button class="btn-icon" @click="update(@js($category->only(['id', 'name', 'description', 'icon'])))" title="Edit"><x-icon name="edit" class="size-4.5" /></button>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Kategori “{{ $category->name }}” akan dihapus." data-confirm-title="Hapus kategori?" data-confirm-button="Hapus" data-variant="danger">
                            @csrf @method('DELETE')
                            <button class="btn-icon hover:bg-rose-50 hover:text-rose-600" title="Hapus"><x-icon name="trash" class="size-4.5" /></button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="card col-span-full"><x-empty-state icon="tag" title="Belum ada kategori" /></div>
            @endforelse
        </div>

        @if ($categories->hasPages())
            <div class="mt-6">{{ $categories->links() }}</div>
        @endif

        {{-- Modal form tambah / edit --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4" @keydown.escape.window="open = false">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-ink/50" @click="open = false"></div>
            <form x-show="open" x-transition method="POST" :action="edit ? '{{ url('admin/kategori') }}/' + edit : '{{ route('admin.categories.store') }}'"
                class="relative w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                @csrf
                <template x-if="edit"><input type="hidden" name="_method" value="PUT"></template>
                <h2 class="text-lg font-bold" x-text="edit ? 'Edit Kategori' : 'Tambah Kategori'"></h2>

                <div class="mt-5 space-y-4">
                    <div class="flex gap-3">
                        <div class="w-20">
                            <label class="label" for="icon">Ikon</label>
                            <input id="icon" name="icon" x-model="form.icon" maxlength="10" class="input text-center text-xl">
                        </div>
                        <div class="flex-1">
                            <label class="label" for="cat-name">Nama kategori <span class="text-rose-500">*</span></label>
                            <input id="cat-name" name="name" x-model="form.name" required class="input @error('name') input-error @enderror">
                            @error('name')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label class="label" for="cat-desc">Deskripsi</label>
                        <textarea id="cat-desc" name="description" x-model="form.description" rows="3" class="input"></textarea>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach (['🍪', '☕', '🧺', '👜', '🧼', '🏺', '🌶️', '🍯', '👕', '🪴', '🎁', '📦'] as $emoji)
                            <button type="button" @click="form.icon = '{{ $emoji }}'" class="flex size-9 items-center justify-center rounded-lg text-lg hover:bg-stone-100" :class="form.icon === '{{ $emoji }}' && 'bg-brand-50 ring-2 ring-brand-400'">{{ $emoji }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="open = false" class="btn btn-outline">Batal</button>
                    <button class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
