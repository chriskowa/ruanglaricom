<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Marketplace\MarketplaceBrand;
use App\Models\Marketplace\MarketplaceCategory;
use App\Models\Marketplace\MarketplaceConsignmentIntake;
use App\Models\Marketplace\MarketplaceProduct;
use App\Models\Marketplace\MarketplaceOrder;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();

        // Product counts
        $totalProductsCount = MarketplaceProduct::where('user_id', $userId)->count();
        $activeProductsCount = MarketplaceProduct::where('user_id', $userId)
            ->where(fn($q) => $q->whereNull('is_archived')->orWhere('is_archived', false))
            ->where(fn($q) => $q->whereNull('is_sold')->orWhere('is_sold', false))
            ->count();
        $soldProductsCount = MarketplaceProduct::where('user_id', $userId)->where('is_sold', true)->count();
        $archivedProductsCount = MarketplaceProduct::where('user_id', $userId)->where('is_archived', true)->count();
        $totalViewsCount = MarketplaceProduct::where('user_id', $userId)->sum('views_count');

        $query = MarketplaceProduct::where('user_id', $userId)
            ->with(['primaryImage', 'soldToUser'])
            ->withCount('orderItems')
            ->latest();

        $productFilter = $request->get('product_filter', 'all');
        if ($productFilter === 'active') {
            $query->where(fn($q) => $q->whereNull('is_archived')->orWhere('is_archived', false))
                ->where(fn($q) => $q->whereNull('is_sold')->orWhere('is_sold', false));
        } elseif ($productFilter === 'sold') {
            $query->where('is_sold', true);
        } elseif ($productFilter === 'archived') {
            $query->where('is_archived', true);
        }

        $products = $query->paginate(10)->withQueryString();
        $withSidebar = true;

        // Fetch active orders (pending, paid, shipped, disputed)
        $activeOrders = MarketplaceOrder::where('seller_id', $userId)
            ->whereIn('status', ['pending', 'paid', 'shipped', 'disputed'])
            ->with(['items.product.primaryImage', 'buyer'])
            ->latest()
            ->get();

        // Fetch sales history (completed, cancelled)
        $salesHistory = MarketplaceOrder::where('seller_id', $userId)
            ->whereIn('status', ['completed', 'cancelled'])
            ->with(['items.product.primaryImage', 'buyer'])
            ->latest()
            ->get();

        return view('marketplace.seller.products.index', compact(
            'products',
            'activeOrders',
            'salesHistory',
            'withSidebar',
            'totalProductsCount',
            'activeProductsCount',
            'soldProductsCount',
            'archivedProductsCount',
            'totalViewsCount',
            'productFilter'
        ));
    }

    public function create()
    {
        $categories = MarketplaceCategory::all();
        $brands = MarketplaceBrand::with('categories:id,slug')->orderBy('name')->get();
        $withSidebar = true;

        return view('marketplace.seller.products.create', compact('categories', 'brands', 'withSidebar'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:marketplace_categories,id',
            'brand_id' => 'nullable|exists:marketplace_brands,id',
            'size' => 'nullable|string|max:50',
            'condition' => 'required|in:new,used',
            'type' => 'required|in:physical,digital_slot',
            'description' => 'required|string',
            'sale_type' => 'required|in:fixed,auction',
            'fulfillment_mode' => 'required|in:self_ship,consignment',
            'price' => 'nullable|required_if:sale_type,fixed|numeric|min:0',
            'stock' => 'nullable|required_if:sale_type,fixed|integer|min:1',
            'starting_price' => 'nullable|required_if:sale_type,auction|numeric|min:0',
            'min_increment' => 'nullable|required_if:sale_type,auction|numeric|min:0',
            'auction_end_at' => 'nullable|required_if:sale_type,auction|date|after:now',
            'reserve_price' => 'nullable|numeric|min:0',
            'buy_now_price' => 'nullable|numeric|min:0',
            'dropoff_method' => 'nullable|string|max:255',
            'dropoff_location' => 'nullable|string|max:255',
            'images' => 'required_without:image|array|min:1|max:4',
            'images.*' => 'image|max:3072',
            'image' => 'nullable|image|max:3072',
        ], [
            'images.required_without' => 'Minimal unggah 1 foto produk.',
            'images.required' => 'Minimal unggah 1 foto produk.',
            'images.min' => 'Minimal unggah 1 foto produk.',
            'images.max' => 'Maksimal 4 foto produk.',
            'images.*.image' => 'File harus berupa gambar (JPG, JPEG, PNG, WEBP).',
            'images.*.max' => 'Ukuran setiap foto maksimal 3MB.',
            'image.image' => 'File harus berupa gambar (JPG, JPEG, PNG, WEBP).',
            'image.max' => 'Ukuran foto maksimal 3MB.',
        ]);

        $seller = Auth::user();
        $sellerWa = \App\Models\Marketplace\MarketplaceReport::normalizeWaPhone(optional($seller)->phone);
        if (\App\Models\Marketplace\MarketplaceReport::hasConfirmedFraud(optional($seller)->id, $sellerWa)) {
            return back()
                ->withInput()
                ->withErrors(['title' => 'Akun atau nomor WhatsApp ini sedang dibatasi karena laporan penipuan terkonfirmasi. Hubungi admin RuangLari untuk klarifikasi.']);
        }

        $saleType = $request->sale_type;
        $fulfillment = $request->fulfillment_mode;

        $basePrice = $saleType === 'auction' ? (float) $request->starting_price : (float) $request->price;
        $stock = $saleType === 'auction' ? 1 : (int) $request->stock;

        $requireApproval = \App\Models\AppSettings::get('marketplace_require_approval', false);
        $isApproved = ! $requireApproval;
        $approvalStatus = $requireApproval ? 'pending' : 'approved';

        $metaData = $request->meta_data ?? [];
        if ($request->has('shoe_sizes') && is_array($request->shoe_sizes)) {
            $shoeSizes = array_filter([
                'us' => $request->input('shoe_sizes.us'),
                'uk' => $request->input('shoe_sizes.uk'),
                'eu' => $request->input('shoe_sizes.eu'),
                'cm' => $request->input('shoe_sizes.cm'),
            ], fn($v) => filled($v));

            if (!empty($shoeSizes)) {
                $metaData['shoe_sizes'] = $shoeSizes;
            }
        }

        $product = MarketplaceProduct::create([
            'user_id' => Auth::id(),
            'category_id' => $request->category_id,
            'brand_id' => $request->brand_id,
            'size' => $request->size,
            'title' => $request->title,
            'slug' => Str::slug($request->title).'-'.Str::random(6),
            'description' => $request->description,
            'price' => $basePrice,
            'condition' => $request->condition,
            'type' => $request->type,
            'stock' => $stock,
            'sale_type' => $saleType,
            'fulfillment_mode' => $fulfillment,
            'consignment_status' => $fulfillment === 'consignment' ? 'requested' : 'none',
            'auction_start_at' => $saleType === 'auction' ? now() : null,
            'auction_end_at' => $saleType === 'auction' ? $request->auction_end_at : null,
            'starting_price' => $saleType === 'auction' ? (float) $request->starting_price : null,
            'current_price' => $saleType === 'auction' ? (float) $request->starting_price : null,
            'min_increment' => $saleType === 'auction' ? (float) $request->min_increment : null,
            'reserve_price' => $saleType === 'auction' ? ($request->reserve_price !== null ? (float) $request->reserve_price : null) : null,
            'buy_now_price' => $saleType === 'auction' ? ($request->buy_now_price !== null ? (float) $request->buy_now_price : null) : null,
            'auction_status' => $saleType === 'auction' ? 'running' : 'draft',
            'is_active' => $fulfillment !== 'consignment',
            'is_approved' => $fulfillment === 'consignment' ? false : $isApproved,
            'approval_status' => $fulfillment === 'consignment' ? 'pending' : $approvalStatus,
            'meta_data' => $metaData,
        ]);

        if ($fulfillment === 'consignment') {
            MarketplaceConsignmentIntake::create([
                'product_id' => $product->id,
                'seller_id' => Auth::id(),
                'owner_name' => $request->input('owner_name'),
                'owner_phone' => $request->input('owner_phone'),
                'status' => 'requested',
                'dropoff_method' => $request->dropoff_method,
                'dropoff_location' => $request->dropoff_location,
            ]);
        }

        $uploadedFiles = [];
        if ($request->hasFile('images')) {
            $uploadedFiles = array_slice($request->file('images'), 0, 4);
        } elseif ($request->hasFile('image')) {
            $uploadedFiles = [$request->file('image')];
        }

        if (!empty($uploadedFiles)) {
            /** @var ImageUploadService $imageService */
            $imageService = app(ImageUploadService::class);
            foreach ($uploadedFiles as $index => $file) {
                if ($file && $file->isValid()) {
                    $sizes = $imageService->upload($file, 'marketplace/products', [], 80);
                    $path = $sizes['large'] ?? ($sizes['medium'] ?? reset($sizes));
                    $product->images()->create([
                        'image_path' => $path,
                        'is_primary' => ($index === 0),
                    ]);
                }
            }
        }

        return redirect()->route('marketplace.seller.products.index')->with('success', 'Produk berhasil ditambahkan!');
    }

    public function edit(MarketplaceProduct $product)
    {
        if ($product->user_id !== Auth::id()) {
            abort(403);
        }
        $categories = MarketplaceCategory::all();
        $brands = MarketplaceBrand::with('categories:id,slug')->orderBy('name')->get();
        $withSidebar = true;

        return view('marketplace.seller.products.edit', compact('product', 'categories', 'brands', 'withSidebar'));
    }

    public function update(Request $request, MarketplaceProduct $product)
    {
        if ($product->user_id !== Auth::id()) {
            abort(403);
        }

        $hasBids = $product->sale_type === 'auction' ? $product->bids()->exists() : false;

        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:marketplace_categories,id',
            'brand_id' => 'nullable|exists:marketplace_brands,id',
            'size' => 'nullable|string|max:50',
            'price' => $product->sale_type === 'fixed' ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
            'stock' => $product->sale_type === 'fixed' ? 'required|integer|min:0' : 'nullable|integer|min:0',
            'auction_end_at' => $product->sale_type === 'auction' && ! $hasBids ? 'nullable|date|after:now' : 'nullable',
            'reserve_price' => $product->sale_type === 'auction' && ! $hasBids ? 'nullable|numeric|min:0' : 'nullable',
            'buy_now_price' => $product->sale_type === 'auction' && ! $hasBids ? 'nullable|numeric|min:0' : 'nullable',
            'fulfillment_mode' => 'nullable|in:self_ship,consignment',
            'dropoff_method' => 'nullable|string|max:255',
            'dropoff_location' => 'nullable|string|max:255',
            'primary_image_id' => 'nullable|integer',
            'primary_new_image_index' => 'nullable|integer',
        ]);

        $data = $request->only(['title', 'category_id', 'brand_id', 'size', 'description', 'condition']);

        $metaData = $product->meta_data ?? [];
        if ($request->has('shoe_sizes') && is_array($request->shoe_sizes)) {
            $shoeSizes = array_filter([
                'us' => $request->input('shoe_sizes.us'),
                'uk' => $request->input('shoe_sizes.uk'),
                'eu' => $request->input('shoe_sizes.eu'),
                'cm' => $request->input('shoe_sizes.cm'),
            ], fn($v) => filled($v));

            if (!empty($shoeSizes)) {
                $metaData['shoe_sizes'] = $shoeSizes;
            } else {
                unset($metaData['shoe_sizes']);
            }
            $data['meta_data'] = $metaData;
        }

        if ($product->sale_type === 'fixed') {
            $data['price'] = (float) $request->price;
            $data['stock'] = (int) $request->stock;
        }

        if ($product->sale_type === 'auction' && ! $hasBids) {
            if ($request->filled('auction_end_at')) {
                $data['auction_end_at'] = $request->auction_end_at;
            }
            $data['reserve_price'] = $request->reserve_price !== null ? (float) $request->reserve_price : null;
            $data['buy_now_price'] = $request->buy_now_price !== null ? (float) $request->buy_now_price : null;
        }

        if ($request->filled('fulfillment_mode')) {
            $targetFulfillment = $request->fulfillment_mode;
            if ($product->fulfillment_mode !== $targetFulfillment) {
                if ($targetFulfillment === 'consignment') {
                    $data['fulfillment_mode'] = 'consignment';
                    $data['consignment_status'] = 'requested';
                    $data['is_active'] = false;
                    MarketplaceConsignmentIntake::updateOrCreate(
                        ['product_id' => $product->id],
                        [
                            'seller_id' => $product->user_id,
                            'status' => 'requested',
                            'dropoff_method' => $request->dropoff_method,
                            'dropoff_location' => $request->dropoff_location,
                        ]
                    );
                }
                if ($targetFulfillment === 'self_ship' && in_array($product->consignment_status, ['none', 'requested'], true)) {
                    $data['fulfillment_mode'] = 'self_ship';
                    $data['consignment_status'] = 'none';
                    $data['is_active'] = true;
                    MarketplaceConsignmentIntake::where('product_id', $product->id)->delete();
                }
            }
        }

        $product->update($data);

        /** @var ImageUploadService $imageService */
        $imageService = app(ImageUploadService::class);

        // Hapus foto lama yang ditandai seller
        if ($request->filled('delete_images') && is_array($request->delete_images)) {
            foreach ($request->delete_images as $imageId) {
                $img = $product->images()->find($imageId);
                if ($img) {
                    $imageService->delete($img->image_path);
                    $img->delete();
                }
            }
        }

        // Upload foto baru jika ada (maksimal 4 foto total)
        $currentCount = $product->images()->count();
        $allowedNew = max(0, 4 - $currentCount);

        $newFiles = [];
        if ($request->hasFile('images')) {
            $newFiles = array_slice($request->file('images'), 0, $allowedNew);
        } elseif ($request->hasFile('image') && $allowedNew > 0) {
            $newFiles = [$request->file('image')];
        }

        $primaryNewIndex = $request->input('primary_new_image_index');
        $hasNewPrimary = ($primaryNewIndex !== null && $primaryNewIndex !== '');

        if ($hasNewPrimary) {
            $product->images()->update(['is_primary' => false]);
        }

        if (!empty($newFiles)) {
            foreach ($newFiles as $index => $file) {
                if ($file && $file->isValid()) {
                    $sizes = $imageService->upload($file, 'marketplace/products', [], 80);
                    $path = $sizes['large'] ?? ($sizes['medium'] ?? reset($sizes));
                    $isPrimary = ($hasNewPrimary && (int)$primaryNewIndex === $index);
                    $product->images()->create([
                        'image_path' => $path,
                        'is_primary' => $isPrimary,
                    ]);
                }
            }
        }

        // Update primary image jika foto lama dipilih sebagai foto utama
        if (!$hasNewPrimary && $request->filled('primary_image_id')) {
            $product->images()->update(['is_primary' => false]);
            $product->images()->where('id', $request->primary_image_id)->update(['is_primary' => true]);
        }

        // Pastikan selalu ada 1 foto primary jika produk memiliki foto
        if (!$product->images()->where('is_primary', true)->exists()) {
            $product->images()->first()?->update(['is_primary' => true]);
        }

        return redirect()->route('marketplace.seller.products.index')->with('success', 'Produk berhasil diperbarui!');
    }

    public function destroy(MarketplaceProduct $product)
    {
        if ($product->user_id !== Auth::id()) {
            abort(403);
        }

        // Jika produk sudah memiliki riwayat transaksi/pesanan, jangan hard-delete agar integritas data keuangan tetap terjaga
        if ($product->orderItems()->exists()) {
            $product->update([
                'is_archived' => true,
                'archived_at' => now(),
                'is_active' => false,
            ]);

            return back()->with('info', 'Produk tidak dapat dihapus permanen karena sudah memiliki riwayat transaksi/pesanan. Produk telah otomatis dinonaktifkan dan dipindahkan ke Arsip.');
        }

        // Jika belum pernah ada transaksi, bersihkan foto fisik dan data terkait
        /** @var ImageUploadService $imageService */
        $imageService = app(ImageUploadService::class);
        foreach ($product->images as $img) {
            if ($img->image_path) {
                $imageService->delete($img->image_path);
            }
            $img->delete();
        }

        $product->consignmentIntake()?->delete();
        $product->bids()?->delete();
        \App\Models\Marketplace\MarketplaceWishlist::where('product_id', $product->id)->delete();

        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function processOrder(Request $request, MarketplaceOrder $order)
    {
        if ((int) $order->seller_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($order->status !== 'paid') {
            $msg = 'Hanya pesanan yang sudah dibayar (paid) yang dapat diproses.';
            return $request->ajax() ? response()->json(['success' => false, 'message' => $msg], 400) : back()->with('error', $msg);
        }

        $order->update([
            'status' => 'processing',
            'processed_at' => now(),
        ]);

        // Send In-App Notification to Buyer
        if ($order->buyer_id) {
            \App\Models\Notification::create([
                'user_id' => $order->buyer_id,
                'type' => 'marketplace_order_processing',
                'title' => 'Pesanan Sedang Diproses',
                'message' => 'Penjual telah mengonfirmasi pesanan #' . $order->invoice_number . ' dan sedang menyiapkannya.',
                'reference_type' => MarketplaceOrder::class,
                'reference_id' => $order->id,
                'is_read' => false,
            ]);
        }

        $msg = 'Pesanan #' . $order->invoice_number . ' berhasil diproses.';
        return $request->ajax() ? response()->json(['success' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function packOrder(Request $request, MarketplaceOrder $order)
    {
        if ((int) $order->seller_id !== (int) Auth::id()) {
            abort(403);
        }

        if (!in_array($order->status, ['paid', 'processing'])) {
            $msg = 'Hanya pesanan berstatus paid atau processing yang dapat dikemas.';
            return $request->ajax() ? response()->json(['success' => false, 'message' => $msg], 400) : back()->with('error', $msg);
        }

        $order->update([
            'status' => 'packing',
            'packed_at' => now(),
        ]);

        // Send In-App Notification to Buyer
        if ($order->buyer_id) {
            \App\Models\Notification::create([
                'user_id' => $order->buyer_id,
                'type' => 'marketplace_order_packing',
                'title' => 'Pesanan Sedang Dikemas',
                'message' => 'Paket pesanan #' . $order->invoice_number . ' sedang dikemas rapi oleh penjual.',
                'reference_type' => MarketplaceOrder::class,
                'reference_id' => $order->id,
                'is_read' => false,
            ]);
        }

        $msg = 'Status pesanan diperbarui: Sedang Dikemas (Packing).';
        return $request->ajax() ? response()->json(['success' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function shipOrder(Request $request, MarketplaceOrder $order)
    {
        if ((int) $order->seller_id !== (int) Auth::id()) {
            abort(403);
        }

        if (!in_array($order->status, ['paid', 'processing', 'packing'])) {
            $msg = 'Hanya pesanan yang belum dikirim yang dapat ditandai dikirim.';
            return $request->ajax() ? response()->json(['success' => false, 'message' => $msg], 400) : back()->with('error', $msg);
        }

        $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
            'shipping_courier' => ['nullable', 'string', 'max:50'],
        ]);

        $trackingNumber = trim($request->input('tracking_number'));
        $courier = $request->input('shipping_courier', $order->shipping_courier);

        $order->update([
            'status' => 'shipped',
            'shipping_tracking_number' => $trackingNumber,
            'shipping_courier' => $courier,
            'shipped_at' => now(),
        ]);

        // Send In-App Notification to Buyer
        if ($order->buyer_id) {
            \App\Models\Notification::create([
                'user_id' => $order->buyer_id,
                'type' => 'marketplace_order_shipped',
                'title' => 'Pesanan Telah Dikirim',
                'message' => 'Pesanan #' . $order->invoice_number . ' telah dikirim dengan nomor resi ' . $trackingNumber . ' (' . strtoupper($courier ?: 'Ekspedisi') . ').',
                'reference_type' => MarketplaceOrder::class,
                'reference_id' => $order->id,
                'is_read' => false,
            ]);
        }

        $msg = 'Pesanan berhasil ditandai sebagai dikirim dengan resi: ' . $trackingNumber;
        return $request->ajax() 
            ? response()->json(['success' => true, 'message' => $msg, 'tracking_number' => $trackingNumber]) 
            : back()->with('success', $msg);
    }

    public function cancelOrder(MarketplaceOrder $order)
    {
        if ((int) $order->seller_id !== (int) Auth::id()) {
            abort(403);
        }

        if (!in_array($order->status, ['pending', 'paid'])) {
            return response()->json(['success' => false, 'message' => 'Hanya pesanan pending atau paid yang dapat dibatalkan.'], 400);
        }

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'cancelled']);

            // Restore product stock
            foreach ($order->items as $item) {
                if ($item->product) {
                    $item->product->increment('stock', $item->quantity);
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Pesanan berhasil dibatalkan.']);
    }

    /**
     * Mark a product as SOLD (with sold channel, location/note, and buyer details)
     */
    public function markSold(Request $request, MarketplaceProduct $product)
    {
        if ((int) $product->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $request->validate([
            'sold_channel' => 'required|string|in:ruanglari,tokopedia,shopee,instagram_wa,cod_offline,other',
            'sold_channel_note' => 'nullable|string|max:255',
            'sold_to_buyer_name' => 'nullable|string|max:255',
            'sold_to_user_id' => 'nullable|exists:users,id',
        ]);

        $product->update([
            'is_sold' => true,
            'is_active' => false,
            'sold_channel' => $request->sold_channel,
            'sold_channel_note' => $request->sold_channel_note,
            'sold_to_buyer_name' => $request->sold_to_buyer_name,
            'sold_to_user_id' => $request->sold_to_user_id,
            'sold_at' => now(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil ditandai sebagai TERJUAL (SOLD)!',
            ]);
        }

        return back()->with('success', 'Produk berhasil ditandai sebagai TERJUAL (SOLD)!');
    }

    /**
     * Mark a product as UNSOLD (re-activate)
     */
    public function markUnsold(MarketplaceProduct $product)
    {
        if ((int) $product->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $product->update([
            'is_sold' => false,
            'is_active' => true,
            'sold_channel' => null,
            'sold_channel_note' => null,
            'sold_to_buyer_name' => null,
            'sold_to_user_id' => null,
            'sold_at' => null,
        ]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status Terjual dibatalkan. Produk kembali aktif.',
            ]);
        }

        return back()->with('success', 'Status Terjual dibatalkan. Produk kembali aktif.');
    }

    /**
     * Archive or Unarchive a product
     */
    public function toggleArchive(MarketplaceProduct $product)
    {
        if ((int) $product->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $newArchivedStatus = ! $product->is_archived;

        $product->update([
            'is_archived' => $newArchivedStatus,
            'archived_at' => $newArchivedStatus ? now() : null,
            'is_active' => $newArchivedStatus ? false : (! $product->is_sold),
        ]);

        $message = $newArchivedStatus
            ? 'Produk berhasil diarsipkan. Produk tidak akan tampil di Marketplace publik.'
            : 'Produk berhasil dikeluarkan dari arsip.';

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'is_archived' => $newArchivedStatus,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Boost a product to the top of the marketplace listing
     */
    public function boost(MarketplaceProduct $product)
    {
        if ((int) $product->user_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($product->is_sold || $product->is_archived || ! $product->is_active) {
            $msg = 'Produk tidak aktif atau sudah terjual sehingga tidak dapat di-boost.';
            return request()->wantsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        // Cooldown check (e.g. 1 boost per 6 hours)
        if ($product->boosted_at && $product->boosted_at->diffInHours(now()) < 6) {
            $remainingHours = 6 - $product->boosted_at->diffInHours(now());
            $msg = "Produk baru saja di-boost. Silakan tunggu {$remainingHours} jam lagi untuk melakukan boost berikutnya.";
            return request()->wantsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $product->update([
            'boosted_at' => now(),
        ]);

        $msg = 'Produk berhasil di-boost ke urutan teratas marketplace!';

        return request()->wantsJson()
            ? response()->json(['success' => true, 'message' => $msg, 'boosted_at' => $product->boosted_at->toISOString()])
            : back()->with('success', $msg);
    }

    /**
     * Request or Activate Featured Product (Rp 25.000 / 3 hari)
     */
    public function requestFeatured(MarketplaceProduct $product)
    {
        if ((int) $product->user_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($product->is_sold || $product->is_archived || ! $product->is_active) {
            $msg = 'Produk tidak aktif sehingga tidak dapat dijadikan Featured.';
            return request()->wantsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
        }

        $featuredDays = 3;
        $currentExpiry = ($product->is_featured && $product->featured_until && $product->featured_until->gt(now()))
            ? $product->featured_until
            : now();

        $product->update([
            'is_featured' => true,
            'featured_until' => $currentExpiry->addDays($featuredDays),
        ]);

        $msg = 'Produk berhasil dijadikan Featured Product selama 3 hari!';

        return request()->wantsJson()
            ? response()->json(['success' => true, 'message' => $msg, 'featured_until' => $product->featured_until->format('d M Y H:i')])
            : back()->with('success', $msg);
    }
}
