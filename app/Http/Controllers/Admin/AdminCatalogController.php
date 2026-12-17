<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\ServiceArea;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminCatalogController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.products-stock.index');
    }

    public function storeProduct(Request $request)
    {
        if ($request->filled('price')) {
            $request->merge(['price' => (int) preg_replace('/[^\d]/', '', (string) $request->input('price'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'price_description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $code = Str::slug($data['name'], '_').'_'.Str::lower(Str::random(4));

        $product = Product::create([
            'code' => $code,
            'name' => $data['name'],
            'price' => (int) $data['price'],
            'unit' => $data['unit'],
            'price_description' => $data['price_description'] ?? null,
            'photo' => 'images/design 4.png',
            'sort_order' => (int) ($data['sort_order'] ?? (Product::count() + 1)),
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record(
            'produk',
            'Tambah Produk',
            "Menambahkan produk {$product->name} dengan harga Rp ".number_format($product->price, 0, ',', '.'),
            $product->code
        );

        return back()->with('success', "Produk {$product->name} berhasil ditambahkan.");
    }

    public function updateProduct(Request $request, Product $product)
    {
        if ($request->filled('price')) {
            $request->merge(['price' => (int) preg_replace('/[^\d]/', '', (string) $request->input('price'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'price_description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldPrice = (int) $product->price;
        $newPrice = (int) $data['price'];

        $product->update([
            'name' => $data['name'],
            'price' => $newPrice,
            'unit' => $data['unit'],
            'price_description' => $data['price_description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? $product->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($oldPrice !== $newPrice) {
            ProductPriceHistory::create([
                'product_id' => $product->id,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'changed_by' => Auth::user()?->name ?? 'Admin',
            ]);

            ActivityLog::record(
                'produk',
                'Ubah Harga Produk',
                "Harga {$product->name} diubah dari Rp ".number_format($oldPrice, 0, ',', '.').' menjadi Rp '.number_format($newPrice, 0, ',', '.'),
                $product->code
            );
        } else {
            ActivityLog::record(
                'produk',
                'Update Produk',
                "Memperbarui informasi produk {$product->name}",
                $product->code
            );
        }

        return back()->with('success', "Data produk {$product->name} berhasil diperbarui. Pesanan lama tetap menggunakan harga saat transaksi dibuat.");
    }

    public function deleteProduct(Product $product)
    {
        $name = $product->name;
        $code = $product->code;

        try {
            ProductPriceHistory::where('product_id', $product->id)->delete();
        } catch (\Throwable) {
        }

        $product->delete();

        ActivityLog::record(
            'produk',
            'Hapus Produk',
            "Menghapus produk {$name}",
            $code
        );

        return back()->with('success', "Produk {$name} berhasil dihapus.");
    }

    public function updateShippingRules(Request $request)
    {
        $data = $request->validate([
            'base_shipping_cost' => ['required', 'integer', 'min:0', 'max:100000'],
            'free_shipping_min_qty' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        Setting::setValue('base_shipping_cost', $data['base_shipping_cost'], 'shipping');
        Setting::setValue('free_shipping_min_qty', $data['free_shipping_min_qty'], 'shipping');

        ActivityLog::record(
            'produk',
            'Ubah Aturan Ongkir',
            'Tarif dasar ongkir: Rp '.number_format($data['base_shipping_cost'], 0, ',', '.').", Gratis ongkir min. {$data['free_shipping_min_qty']} galon"
        );

        return back()->with('success', 'Aturan tarif ongkos kirim dan batas gratis ongkir berhasil diperbarui.');
    }

    public function storeArea(Request $request)
    {
        $data = $request->validate([
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:150'],
            'shipping_cost' => ['required', 'integer', 'min:0', 'max:100000'],
            'delivery_schedule' => ['nullable', 'string', 'max:150'],
        ]);

        $area = ServiceArea::create([
            'kecamatan' => $data['kecamatan'],
            'desa' => $data['desa'],
            'shipping_cost' => (int) $data['shipping_cost'],
            'delivery_schedule' => $data['delivery_schedule'] ?: 'Setiap Hari (07.00 - 17.00 WIB)',
            'is_active' => true,
        ]);

        ActivityLog::record(
            'area_layanan',
            'Tambah Area Layanan',
            "Menambahkan area layanan: {$area->desa} ({$area->kecamatan})"
        );

        return back()->with('success', "Area layanan {$area->desa} berhasil ditambahkan.");
    }

    public function updateArea(Request $request, ServiceArea $area)
    {
        $data = $request->validate([
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:150'],
            'shipping_cost' => ['required', 'integer', 'min:0', 'max:100000'],
            'delivery_schedule' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $area->update([
            'kecamatan' => $data['kecamatan'],
            'desa' => $data['desa'],
            'shipping_cost' => (int) $data['shipping_cost'],
            'delivery_schedule' => $data['delivery_schedule'] ?: 'Setiap Hari (07.00 - 17.00 WIB)',
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record(
            'area_layanan',
            'Update Area Layanan',
            "Memperbarui area layanan: {$area->desa} (Status: ".($area->is_active ? 'Aktif' : 'Nonaktif').')'
        );

        return back()->with('success', "Area layanan {$area->desa} berhasil diperbarui.");
    }

    public function deleteArea(ServiceArea $area)
    {
        $name = $area->desa;
        $area->delete();

        ActivityLog::record('area_layanan', 'Hapus Area Layanan', "Menghapus area layanan: {$name}");

        return back()->with('success', "Area layanan {$name} berhasil dihapus.");
    }
}
