<x-layouts.admin title="Produk">
    <x-page-header title="Kelola Produk" description="Tambah, ubah, dan hapus produk UMKM beserta foto & video.">
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Tambah Produk</a>
    </x-page-header>

    <div class="card overflow-hidden">
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-stone-100 p-4" data-no-loading>
            <div class="relative w-full max-w-xs">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama produk / UMKM…" class="input py-2 pl-9">
            </div>
            <select name="kategori" class="input w-auto py-2 pr-9" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('kategori') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="status" class="input w-auto py-2 pr-9" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
            <label class="flex items-center gap-2 text-sm text-stone-600">
                <input type="checkbox" name="stok" value="menipis" @checked(request('stok') === 'menipis') onchange="this.form.submit()" class="rounded border-stone-300 text-brand-600 focus:ring-brand-500"> Stok menipis
            </label>
        </form>

        @if ($products->isEmpty())
            <x-empty-state icon="package" title="Belum ada produk" description="Tambahkan produk UMKM pertama Anda.">
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Tambah Produk</a>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Terjual</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $product->imageUrl() }}" class="size-12 shrink-0 rounded-xl bg-stone-100 object-cover" alt="">
                                        <div class="min-w-0">
                                            <p class="flex items-center gap-1.5 font-semibold">
                                                <span class="max-w-60 truncate">{{ $product->name }}</span>
                                                @if ($product->is_featured)<x-icon name="star" class="size-3.5 shrink-0 fill-accent-400 text-accent-500" />@endif
                                                @if ($product->hasVideo())<x-icon name="video" class="size-3.5 shrink-0 text-stone-400" />@endif
                                            </p>
                                            <p class="truncate text-xs text-stone-500">{{ $product->umkm_name }}{{ $product->umkm_city ? ' · '.$product->umkm_city : '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">{{ $product->category->icon }} {{ $product->category->name }}</td>
                                <td class="font-semibold whitespace-nowrap">{{ rupiah($product->price) }}</td>
                                <td>
                                    @if ($product->stock === 0)
                                        <x-badge color="rose">Habis</x-badge>
                                    @elseif ($product->isLowStock())
                                        <x-badge color="amber">{{ $product->stock }}</x-badge>
                                    @else
                                        <span class="font-medium">{{ $product->stock }}</span>
                                    @endif
                                </td>
                                <td>{{ $product->sold_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.products.toggle', $product) }}" data-no-loading>
                                        @csrf @method('PATCH')
                                        <button class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $product->is_active ? 'bg-brand-500' : 'bg-stone-300' }}" title="{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" role="switch" aria-checked="{{ $product->is_active ? 'true' : 'false' }}">
                                            <span class="inline-block size-4.5 rounded-full bg-white shadow transition {{ $product->is_active ? 'translate-x-5.5' : 'translate-x-1' }}"></span>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('products.show', $product) }}" target="_blank" class="btn-icon" title="Lihat di toko"><x-icon name="eye" class="size-4.5" /></a>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn-icon" title="Edit"><x-icon name="edit" class="size-4.5" /></a>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Produk “{{ $product->name }}” akan dihapus. Riwayat pesanan tetap tersimpan." data-confirm-title="Hapus produk?" data-confirm-button="Hapus" data-variant="danger">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon hover:bg-rose-50 hover:text-rose-600" title="Hapus"><x-icon name="trash" class="size-4.5" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-stone-100 p-4">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
