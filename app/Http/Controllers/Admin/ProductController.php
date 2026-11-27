<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with('category')
            ->when($request->q, fn ($q, $term) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('umkm_name', 'like', "%{$term}%")))
            ->when($request->kategori, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->stok === 'menipis', fn ($q) => $q->where('stock', '<=', config('umkm.monitoring.low_stock')))
            ->when($request->status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'unit' => 'pcs']),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->payload($request);
        $product = Product::create($data);

        return redirect()->route('admin.products.index')->with('success', "Produk \"{$product->name}\" berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->payload($request, $product));

        return redirect()->route('admin.products.index')->with('success', "Produk \"{$product->name}\" berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        // soft delete: riwayat pesanan tetap utuh karena memakai snapshot di order_items
        $product->delete();

        return back()->with('success', "Produk \"{$product->name}\" dihapus.");
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', "Produk \"{$product->name}\" ".($product->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    private function payload(ProductRequest $request, ?Product $product = null): array
    {
        $data = $request->safe()->except(['image', 'video', 'remove_video']);

        if ($request->hasFile('image')) {
            $this->deleteFile($product?->image);
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        if ($request->boolean('remove_video')) {
            $this->deleteFile($product?->video_path);
            $data['video_path'] = null;
        }

        if ($request->hasFile('video')) {
            $this->deleteFile($product?->video_path);
            $data['video_path'] = $request->file('video')->store('products/videos', 'public');
        }

        return $data;
    }

    private function deleteFile(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}
