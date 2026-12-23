<?php

namespace App\Http\Controllers\Runner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\RunLinkPublicController;
use App\Models\AppSettings;
use App\Models\RunLinkDigitalOrder;
use App\Models\RunLinkDigitalProduct;
use App\Models\RunLinkLink;
use App\Models\RunLinkPage;
use App\Models\RunLinkService;
use App\Models\RunLinkServiceOrder;
use App\Models\RunLinkServicePackage;
use App\Services\ImageUploadService;
use App\Services\RunLinkModerationService;
use App\Services\RunLinkOrderService;
use App\Services\RunLinkServiceOrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RunLinkController extends Controller
{
    public function edit(RunLinkOrderService $orderService, RunLinkServiceOrderService $serviceOrderService)
    {
        $user = Auth::user();
        $page = RunLinkPage::getOrCreateForUser($user);
        $links = RunLinkLink::where('user_id', $user->id)->orderBy('sort_order')->orderBy('id')->get();
        $products = RunLinkDigitalProduct::where('user_id', $user->id)->latest('id')->get();
        $services = RunLinkService::with('packages')->where('user_id', $user->id)->latest('id')->get();
        $serviceOrdersIncoming = RunLinkServiceOrder::with(['buyer', 'service'])
            ->where('seller_id', $user->id)
            ->latest('id')
            ->limit(25)
            ->get();
        $sales = RunLinkDigitalOrder::with(['product', 'buyer'])
            ->where('seller_id', $user->id)
            ->whereIn('status', ['paid', 'completed', 'disputed'])
            ->latest('id')
            ->limit(15)
            ->get();
        $feePercent = $orderService->getFeePercent();
        $serviceFeePercent = $serviceOrderService->getFeePercent();
        $maxUploadMb = max(1, (int) AppSettings::get('runlink_max_upload_mb', 50));

        return view('runner.runlink.edit', compact(
            'user',
            'page',
            'links',
            'products',
            'services',
            'serviceOrdersIncoming',
            'sales',
            'feePercent',
            'serviceFeePercent',
            'maxUploadMb'
        ));
    }

    public function updatePage(Request $request)
    {
        $user = Auth::user();
        $page = RunLinkPage::getOrCreateForUser($user);

        $data = $request->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9][a-z0-9._-]*[a-z0-9]$/i',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'is_enabled' => ['nullable', 'boolean'],
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:500'],
            'theme_preset' => ['required', Rule::in(array_keys(RunLinkPage::THEME_PRESETS))],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'button_style' => ['required', Rule::in(array_keys(RunLinkPage::BUTTON_STYLES))],
            'heading_font' => ['required', Rule::in(array_keys(RunLinkPage::HEADING_FONTS))],
            'header_layout' => ['required', 'in:center,left'],
            'bg_type' => ['nullable', Rule::in(array_keys(RunLinkPage::BG_TYPES))],
            'bg_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'bg_color_end' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'bg_gradient_angle' => ['nullable', Rule::in(array_keys(RunLinkPage::BG_GRADIENT_ANGLES))],
            'bg_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:6144'],
            'bg_image_mode' => ['nullable', Rule::in(array_keys(RunLinkPage::BG_IMAGE_MODES))],
            'bg_overlay_opacity' => ['nullable', 'integer', 'min:0', 'max:80'],
            'avatar_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'sections_order' => ['nullable', 'array'],
            'sections_enabled' => ['nullable', 'array'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_strava' => ['nullable', 'url', 'max:255'],
            'social_tiktok' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
            'social_threads' => ['nullable', 'url', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
        ], [
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip (diawali/diakhiri huruf/angka).',
            'accent_color.regex' => 'Format warna aksen harus hex 6 digit (mis. #CCFF00).',
            'bg_color.regex' => 'Format warna latar harus hex 6 digit (mis. #080A0D).',
            'bg_color_end.regex' => 'Format warna akhir gradien harus hex 6 digit (mis. #294D3B).',
        ]);

        $newUsername = strtolower(trim($data['username']));
        if (in_array($newUsername, RunLinkPage::reservedUsernames(), true)) {
            return back()->withInput()->withErrors(['username' => 'Username "@'.$newUsername.'" dicadangkan sistem. Silakan pilih nama lain.']);
        }

        $oldUsername = (string) $user->username;
        if ($newUsername !== strtolower((string) $user->username)) {
            if ($page->username_changed_at && $page->username_changed_at->diffInDays(now()) < 30 && ! $user->isAdmin()) {
                $nextDate = $page->username_changed_at->copy()->addDays(30)->format('d M Y');

                return back()->withInput()->withErrors(['username' => 'Username baru dapat diganti lagi setelah '.$nextDate.' (cooldown 30 hari).']);
            }
            $user->username = $newUsername;
            $user->save();
            $page->username_changed_at = now();
        }

        $imgService = app(ImageUploadService::class);

        if ($request->hasFile('avatar_image')) {
            $oldAvatar = (string) ($user->avatar ?? '');
            if ($oldAvatar !== '' && ! str_starts_with($oldAvatar, 'http') && (str_starts_with($oldAvatar, 'avatars/') || str_starts_with($oldAvatar, 'runlink-avatars/'))) {
                Storage::disk('public')->delete($oldAvatar);
            }
            $user->avatar = $imgService->uploadSingle(
                $request->file('avatar_image'),
                'runlink-avatars/'.$user->id,
                512,
                78
            );
            $user->save();
        }

        $coverPath = $page->cover_image;
        if ($request->boolean('remove_cover') && $coverPath) {
            Storage::disk('public')->delete($coverPath);
            $coverPath = null;
        }
        if ($request->hasFile('cover_image')) {
            if ($coverPath) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $imgService->uploadSingle(
                $request->file('cover_image'),
                'runlink-covers/'.$user->id,
                1200,
                75
            );
        }

        $bgImagePath = $page->bg_image;
        if ($request->boolean('remove_bg_image') && $bgImagePath) {
            Storage::disk('public')->delete($bgImagePath);
            $bgImagePath = null;
        }
        if ($request->hasFile('bg_image')) {
            if ($bgImagePath) {
                Storage::disk('public')->delete($bgImagePath);
            }
            $bgImagePath = $imgService->uploadSingle(
                $request->file('bg_image'),
                'runlink-backgrounds/'.$user->id,
                1400,
                72
            );
        }

        // Build ordered sections config safely against whitelist
        $validKeys = collect(RunLinkPage::DEFAULT_SECTIONS)->pluck('key')->all();
        $enabledInput = is_array($request->input('sections_enabled')) ? $request->input('sections_enabled') : [];
        $orderInput = is_array($request->input('sections_order')) ? $request->input('sections_order') : $validKeys;
        $sectionsConfig = [];
        $seen = [];
        foreach ($orderInput as $k) {
            if (! in_array($k, $validKeys, true) || isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $sectionsConfig[] = [
                'key' => $k,
                'enabled' => array_key_exists($k, $enabledInput) ? (bool) $enabledInput[$k] : false,
            ];
        }
        foreach ($validKeys as $k) {
            if (! isset($seen[$k])) {
                $sectionsConfig[] = [
                    'key' => $k,
                    'enabled' => array_key_exists($k, $enabledInput) ? (bool) $enabledInput[$k] : true,
                ];
            }
        }

        $socialLinks = array_filter([
            'instagram' => $data['social_instagram'] ?? null,
            'strava' => $data['social_strava'] ?? null,
            'tiktok' => $data['social_tiktok'] ?? null,
            'youtube' => $data['social_youtube'] ?? null,
            'threads' => $data['social_threads'] ?? null,
        ]);

        $page->update([
            'is_enabled' => $request->has('is_enabled') ? $request->boolean('is_enabled') : $page->is_enabled,
            'headline' => isset($data['headline']) ? trim($data['headline']) : null,
            'bio' => isset($data['bio']) ? trim($data['bio']) : null,
            'cover_image' => $coverPath,
            'theme_preset' => $data['theme_preset'],
            'accent_color' => ! empty($data['accent_color']) ? strtoupper($data['accent_color']) : null,
            'button_style' => $data['button_style'],
            'heading_font' => $data['heading_font'],
            'header_layout' => $data['header_layout'],
            'bg_type' => $data['bg_type'] ?? $page->bg_type ?? 'theme',
            'bg_color' => ! empty($data['bg_color']) ? strtoupper($data['bg_color']) : null,
            'bg_color_end' => ! empty($data['bg_color_end']) ? strtoupper($data['bg_color_end']) : null,
            'bg_gradient_angle' => $data['bg_gradient_angle'] ?? $page->bg_gradient_angle ?? '135deg',
            'bg_image' => $bgImagePath,
            'bg_image_mode' => $data['bg_image_mode'] ?? $page->bg_image_mode ?? 'cover',
            'bg_overlay_opacity' => isset($data['bg_overlay_opacity']) ? (int) $data['bg_overlay_opacity'] : (int) ($page->bg_overlay_opacity ?? 35),
            'sections_config' => $sectionsConfig,
            'social_links' => $socialLinks,
            'seo_title' => isset($data['seo_title']) ? trim($data['seo_title']) : null,
            'seo_description' => isset($data['seo_description']) ? trim($data['seo_description']) : null,
        ]);

        RunLinkPublicController::forgetPublicCache($oldUsername);
        RunLinkPublicController::forgetPublicCache($user->username);

        return back()->with('success', 'Pengaturan RunLink @'.$user->username.' berhasil disimpan.');
    }

    public function storeLink(Request $request, RunLinkModerationService $moderation)
    {
        $user = Auth::user();
        $maxLinks = max(5, (int) AppSettings::get('runlink_max_links', 30));
        if (RunLinkLink::where('user_id', $user->id)->count() >= $maxLinks) {
            return back()->with('error', 'Maksimal '.$maxLinks.' tautan kustom pada RunLink.');
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(RunLinkLink::TYPES))],
            'title' => ['required', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'url' => ['required', 'url', 'max:500', 'regex:#^https?://#i'],
            'is_highlighted' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [
            'url.regex' => 'URL tautan wajib diawali http:// atau https://.',
        ]);

        $hits = $moderation->checkNegativeRegex($data['title'].' '.($data['subtitle'] ?? '').' '.$data['url']);
        if ($hits !== []) {
            return back()->withInput()->with('error', 'Tautan ditolak oleh filter keamanan karena memuat kata terlarang: '.implode(', ', array_slice($hits, 0, 3)).'.');
        }

        RunLinkLink::create([
            'user_id' => $user->id,
            'type' => $data['type'],
            'title' => trim($data['title']),
            'subtitle' => isset($data['subtitle']) ? trim($data['subtitle']) : null,
            'url' => trim($data['url']),
            'is_highlighted' => $request->boolean('is_highlighted'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'sort_order' => (int) RunLinkLink::where('user_id', $user->id)->max('sort_order') + 1,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        RunLinkPublicController::forgetPublicCache($user->username);

        return back()->with('runlink_tab', 'links')->with('success', 'Tautan kustom berhasil ditambahkan ke RunLink.');
    }

    public function updateLink(Request $request, RunLinkLink $link, RunLinkModerationService $moderation)
    {
        if ((int) $link->user_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($request->has('toggle_only')) {
            $link->update(['is_active' => ! $link->is_active]);

            return back()->with('success', 'Status tautan diperbarui.');
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(RunLinkLink::TYPES))],
            'title' => ['required', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'url' => ['required', 'url', 'max:500', 'regex:#^https?://#i'],
            'is_highlighted' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $hits = $moderation->checkNegativeRegex($data['title'].' '.($data['subtitle'] ?? '').' '.$data['url']);
        if ($hits !== []) {
            return back()->withInput()->with('error', 'Tautan ditolak oleh filter keamanan karena memuat kata terlarang: '.implode(', ', array_slice($hits, 0, 3)).'.');
        }

        $link->update([
            'type' => $data['type'],
            'title' => trim($data['title']),
            'subtitle' => isset($data['subtitle']) ? trim($data['subtitle']) : null,
            'url' => trim($data['url']),
            'is_highlighted' => $request->boolean('is_highlighted'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $link->is_active,
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : $link->sort_order,
        ]);

        RunLinkPublicController::forgetPublicCache(Auth::user()->username);

        return back()->with('runlink_tab', 'links')->with('success', 'Tautan berhasil diperbarui.');
    }

    public function destroyLink(RunLinkLink $link)
    {
        if ((int) $link->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $link->delete();
        RunLinkPublicController::forgetPublicCache(Auth::user()->username);

        return back()->with('runlink_tab', 'links')->with('success', 'Tautan berhasil dihapus.');
    }

    public function storeProduct(Request $request, RunLinkModerationService $moderation)
    {
        $user = Auth::user();
        $maxProducts = max(1, (int) AppSettings::get('runlink_max_products', 20));
        if (RunLinkDigitalProduct::where('user_id', $user->id)->count() >= $maxProducts) {
            return back()->with('error', 'Maksimal '.$maxProducts.' produk digital/template pada RunLink.');
        }

        $maxUploadKb = max(1024, (int) AppSettings::get('runlink_max_upload_mb', 50) * 1024);
        $allowedExt = implode(',', RunLinkDigitalProduct::ALLOWED_EXTENSIONS);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:220'],
            'description' => ['nullable', 'string', 'max:4000'],
            'category' => ['required', Rule::in(array_keys(RunLinkDigitalProduct::CATEGORIES))],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'preview_url' => ['nullable', 'url', 'max:500', 'regex:#^https?://#i'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'asset_file' => ['required', 'file', 'mimes:'.$allowedExt, 'max:'.$maxUploadKb],
        ], [
            'asset_file.mimes' => 'Format file yang didukung: '.strtoupper(implode(', ', RunLinkDigitalProduct::ALLOWED_EXTENSIONS)).'.',
            'asset_file.max' => 'Ukuran file melebihi batas maksimal '.($maxUploadKb / 1024).' MB.',
        ]);

        $file = $request->file('asset_file');
        $filePath = $file->store('runlink-digital/'.$user->id, 'local');
        $thumbnailPath = $request->hasFile('thumbnail')
            ? app(ImageUploadService::class)->uploadSingle(
                $request->file('thumbnail'),
                'runlink-thumbs/'.$user->id,
                750,
                70
            )
            : null;

        $baseSlug = Str::slug($data['title']) ?: 'produk-digital';
        $slug = $baseSlug;
        $i = 2;
        while (RunLinkDigitalProduct::withTrashed()->where('user_id', $user->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$i++;
        }

        $mod = $moderation->moderateProduct(
            $data['title'],
            $data['summary'] ?? null,
            $data['description'] ?? null,
            $file->getClientOriginalName()
        );

        $product = RunLinkDigitalProduct::create([
            'user_id' => $user->id,
            'slug' => $slug,
            'title' => trim($data['title']),
            'summary' => isset($data['summary']) ? trim($data['summary']) : null,
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'category' => $data['category'],
            'thumbnail_path' => $thumbnailPath,
            'preview_url' => $data['preview_url'] ?? null,
            'file_path' => $filePath,
            'file_original_name' => $file->getClientOriginalName(),
            'file_mime' => $file->getMimeType(),
            'file_size_bytes' => $file->getSize(),
            'price' => (int) $data['price'],
            'is_active' => true,
            'moderation_status' => $mod['status'],
            'moderation_note' => $mod['note'],
            'moderation_meta' => $mod['meta'],
        ]);

        RunLinkPublicController::forgetPublicCache($user->username);

        if ($product->moderation_status === 'approved') {
            return back()->with('runlink_tab', 'products')->with('success', 'Produk digital "'.$product->title.'" lolos filter dan langsung tayang di RunLink kamu.');
        }

        return back()->with('runlink_tab', 'products')->with('info', 'Produk "'.$product->title.'" berhasil diunggah, namun ditahan sementara untuk review admin: '.($product->moderation_note ?: 'verifikasi relevansi olahraga lari.'));
    }

    public function updateProduct(Request $request, RunLinkDigitalProduct $product, RunLinkModerationService $moderation)
    {
        if ((int) $product->user_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($request->has('toggle_only')) {
            $product->update(['is_active' => ! $product->is_active]);

            return back()->with('success', 'Status produk diperbarui.');
        }

        $maxUploadKb = max(1024, (int) AppSettings::get('runlink_max_upload_mb', 50) * 1024);
        $allowedExt = implode(',', RunLinkDigitalProduct::ALLOWED_EXTENSIONS);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:220'],
            'description' => ['nullable', 'string', 'max:4000'],
            'category' => ['required', Rule::in(array_keys(RunLinkDigitalProduct::CATEGORIES))],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'preview_url' => ['nullable', 'url', 'max:500', 'regex:#^https?://#i'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'asset_file' => ['nullable', 'file', 'mimes:'.$allowedExt, 'max:'.$maxUploadKb],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $filePath = $product->file_path;
        $origName = $product->file_original_name;
        $fileMime = $product->file_mime;
        $fileSize = $product->file_size_bytes;

        if ($request->hasFile('asset_file')) {
            $file = $request->file('asset_file');
            $filePath = $file->store('runlink-digital/'.$product->user_id, 'local');
            $origName = $file->getClientOriginalName();
            $fileMime = $file->getMimeType();
            $fileSize = $file->getSize();
        }

        $thumbPath = $product->thumbnail_path;
        if ($request->hasFile('thumbnail')) {
            if ($thumbPath) {
                Storage::disk('public')->delete($thumbPath);
            }
            $thumbPath = app(ImageUploadService::class)->uploadSingle(
                $request->file('thumbnail'),
                'runlink-thumbs/'.$product->user_id,
                750,
                70
            );
        }

        $mod = $moderation->moderateProduct(
            $data['title'],
            $data['summary'] ?? null,
            $data['description'] ?? null,
            $origName
        );

        $product->update([
            'title' => trim($data['title']),
            'summary' => isset($data['summary']) ? trim($data['summary']) : null,
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'category' => $data['category'],
            'price' => (int) $data['price'],
            'preview_url' => $data['preview_url'] ?? null,
            'thumbnail_path' => $thumbPath,
            'file_path' => $filePath,
            'file_original_name' => $origName,
            'file_mime' => $fileMime,
            'file_size_bytes' => $fileSize,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $product->is_active,
            'moderation_status' => $product->moderation_status === 'suspended' ? 'suspended' : $mod['status'],
            'moderation_note' => $product->moderation_status === 'suspended' ? $product->moderation_note : $mod['note'],
            'moderation_meta' => $mod['meta'],
        ]);

        RunLinkPublicController::forgetPublicCache(Auth::user()->username);

        return back()->with('runlink_tab', 'products')->with('success', 'Produk digital berhasil diperbarui.');
    }

    public function destroyProduct(RunLinkDigitalProduct $product)
    {
        if ((int) $product->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $product->delete(); // Soft delete so previous buyers retain download access
        RunLinkPublicController::forgetPublicCache(Auth::user()->username);

        return back()->with('runlink_tab', 'products')->with('success', 'Produk dihapus dari RunLink. Pembeli sebelumnya tetap dapat mengunduh file mereka.');
    }

    public function purchases()
    {
        $orders = RunLinkDigitalOrder::with(['product', 'seller'])
            ->where('buyer_id', Auth::id())
            ->latest('id')
            ->paginate(20);

        $serviceOrders = RunLinkServiceOrder::with(['service', 'seller'])
            ->where('buyer_id', Auth::id())
            ->latest('id')
            ->get();

        return view('runner.runlink.purchases', compact('orders', 'serviceOrders'));
    }

    public function storeService(Request $request, RunLinkModerationService $moderation)
    {
        $user = Auth::user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:220'],
            'description' => ['nullable', 'string', 'max:4000'],
            'category' => ['required', Rule::in(array_keys(RunLinkService::CATEGORIES))],
            'service_mode' => ['required', Rule::in(array_keys(RunLinkService::SERVICE_MODES))],
            'service_area' => ['nullable', 'string', 'max:120'],
            'booking_mode' => ['required', Rule::in(array_keys(RunLinkService::BOOKING_MODES))],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'packages' => ['required', 'array', 'min:1', 'max:10'],
            'packages.*.name' => ['required', 'string', 'max:100'],
            'packages.*.price' => ['required', 'integer', 'min:1000', 'max:25000000'],
            'packages.*.duration_label' => ['nullable', 'string', 'max:60'],
            'packages.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $baseSlug = Str::slug($data['title']) ?: 'layanan-lari';
        $slug = $baseSlug;
        $i = 2;
        while (RunLinkService::withTrashed()->where('user_id', $user->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$i++;
        }

        $thumbPath = $request->hasFile('thumbnail')
            ? app(ImageUploadService::class)->uploadSingle(
                $request->file('thumbnail'),
                'runlink-services/'.$user->id,
                750,
                70
            )
            : null;

        $pkgText = collect($data['packages'])->pluck('name')->implode(', ');
        $mod = $moderation->moderateProduct(
            $data['title'],
            $data['summary'] ?? null,
            trim(($data['description'] ?? '').' Paket: '.$pkgText)
        );

        $service = RunLinkService::create([
            'user_id' => $user->id,
            'slug' => $slug,
            'title' => trim($data['title']),
            'summary' => isset($data['summary']) ? trim($data['summary']) : null,
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'category' => $data['category'],
            'service_mode' => $data['service_mode'],
            'service_area' => isset($data['service_area']) ? trim($data['service_area']) : null,
            'booking_mode' => $data['booking_mode'],
            'thumbnail_path' => $thumbPath,
            'is_active' => true,
            'moderation_status' => $mod['status'],
            'moderation_note' => $mod['note'],
            'moderation_meta' => $mod['meta'],
        ]);

        foreach (array_values($data['packages']) as $idx => $pkg) {
            RunLinkServicePackage::create([
                'service_id' => $service->id,
                'name' => trim($pkg['name']),
                'price' => (int) $pkg['price'],
                'duration_label' => isset($pkg['duration_label']) ? trim($pkg['duration_label']) : null,
                'description' => isset($pkg['description']) ? trim($pkg['description']) : null,
                'sort_order' => $idx,
                'is_active' => true,
            ]);
        }

        RunLinkPublicController::forgetPublicCache($user->username);

        if ($service->moderation_status === 'approved') {
            return back()->with('runlink_tab', 'services')->with('success', 'Layanan "'.$service->title.'" beserta '.count($data['packages']).' paket langsung tayang di RunLink.');
        }

        return back()->with('runlink_tab', 'services')->with('info', 'Layanan "'.$service->title.'" ditahan sementara untuk review admin: '.($service->moderation_note ?: 'verifikasi relevansi olahraga lari.'));
    }

    public function updateService(Request $request, RunLinkService $service)
    {
        if ((int) $service->user_id !== (int) Auth::id()) {
            abort(403);
        }
        if ($request->has('toggle_only')) {
            $service->update(['is_active' => ! $service->is_active]);
            RunLinkPublicController::forgetPublicCache(Auth::user()->username);

            return back()->with('runlink_tab', 'services')->with('success', 'Status layanan diperbarui.');
        }

        return back()->with('runlink_tab', 'services');
    }

    public function destroyService(RunLinkService $service)
    {
        if ((int) $service->user_id !== (int) Auth::id()) {
            abort(403);
        }
        $service->delete();
        RunLinkPublicController::forgetPublicCache(Auth::user()->username);

        return back()->with('runlink_tab', 'services')->with('success', 'Layanan dihapus dari etalase. Pesanan yang sudah ada tetap aman.');
    }

    public function storeServicePackage(Request $request, RunLinkService $service)
    {
        if ((int) $service->user_id !== (int) Auth::id()) {
            abort(403);
        }
        if ($service->packages()->count() >= 10) {
            return back()->with('runlink_tab', 'services')->with('error', 'Maksimal 10 paket per layanan.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:1000', 'max:25000000'],
            'duration_label' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        RunLinkServicePackage::create([
            'service_id' => $service->id,
            'name' => trim($data['name']),
            'price' => (int) $data['price'],
            'duration_label' => isset($data['duration_label']) ? trim($data['duration_label']) : null,
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'sort_order' => (int) $service->packages()->max('sort_order') + 1,
            'is_active' => true,
        ]);

        RunLinkPublicController::forgetPublicCache(Auth::user()->username);

        return back()->with('runlink_tab', 'services')->with('success', 'Paket baru ditambahkan.');
    }

    public function destroyServicePackage(RunLinkServicePackage $package)
    {
        $package->load('service');
        if (! $package->service || (int) $package->service->user_id !== (int) Auth::id()) {
            abort(403);
        }
        if ($package->service->packages()->count() <= 1) {
            return back()->with('runlink_tab', 'services')->with('error', 'Layanan harus memiliki minimal 1 paket.');
        }
        $package->delete();
        RunLinkPublicController::forgetPublicCache(Auth::user()->username);

        return back()->with('runlink_tab', 'services')->with('success', 'Paket dihapus.');
    }

    public function approveServiceOrder(Request $request, RunLinkServiceOrder $order, RunLinkServiceOrderService $serviceOrderService)
    {
        $data = $request->validate([
            'unit_price' => ['nullable', 'integer', 'min:1000', 'max:25000000'],
            'seller_note' => ['nullable', 'string', 'max:500'],
        ]);
        try {
            $serviceOrderService->approveRequest(
                $order,
                Auth::user(),
                isset($data['unit_price']) ? (int) $data['unit_price'] : null,
                $data['seller_note'] ?? null
            );

            return back()->with('runlink_tab', 'service_orders')->with('success', 'Pengajuan disetujui & dikirim ke pembeli untuk pembayaran escrow.');
        } catch (DomainException $e) {
            return back()->with('runlink_tab', 'service_orders')->with('error', $e->getMessage());
        }
    }

    public function declineServiceOrder(Request $request, RunLinkServiceOrder $order)
    {
        if ((int) $order->seller_id !== (int) Auth::id()) {
            abort(403);
        }
        if (! in_array($order->status, ['requested', 'pending'], true)) {
            return back()->with('runlink_tab', 'service_orders')->with('error', 'Pesanan ini tidak dapat ditolak.');
        }
        $order->update([
            'status' => 'declined',
            'seller_note' => trim((string) $request->input('seller_note', 'Slot sedang penuh.')),
        ]);

        return back()->with('runlink_tab', 'service_orders')->with('success', 'Pengajuan jasa ditolak.');
    }

    public function updateServiceOrderProgress(Request $request, RunLinkServiceOrder $order, RunLinkServiceOrderService $serviceOrderService)
    {
        $data = $request->validate([
            'status' => ['required', 'in:in_progress,ready'],
            'seller_note' => ['nullable', 'string', 'max:500'],
        ]);
        try {
            $serviceOrderService->updateProgress($order, Auth::user(), $data['status'], $data['seller_note'] ?? null);

            return back()->with('runlink_tab', 'service_orders')->with('success', 'Progres pesanan diperbarui.');
        } catch (DomainException $e) {
            return back()->with('runlink_tab', 'service_orders')->with('error', $e->getMessage());
        }
    }

    public function completeServiceOrder(RunLinkServiceOrder $order, RunLinkServiceOrderService $serviceOrderService)
    {
        if ((int) $order->buyer_id !== (int) Auth::id()) {
            abort(403);
        }
        try {
            $serviceOrderService->releaseToSeller($order, 'buyer_confirmed');

            return back()->with('success', 'Pesanan selesai! Dana telah dicairkan ke saldo penyedia.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function disputeServiceOrder(Request $request, RunLinkServiceOrder $order)
    {
        if ((int) $order->buyer_id !== (int) Auth::id()) {
            abort(403);
        }
        if (! $order->holdsEscrow()) {
            return back()->with('error', 'Komplain hanya dapat diajukan saat dana masih ditahan di escrow.');
        }
        $data = $request->validate([
            'dispute_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);
        $order->update([
            'status' => 'disputed',
            'dispute_reason' => trim($data['dispute_reason']),
        ]);

        return back()->with('success', 'Komplain pesanan jasa diterima. Dana ditahan hingga keputusan admin RuangLari.');
    }

    public function disputeOrder(Request $request, RunLinkDigitalOrder $order)
    {
        if ((int) $order->buyer_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($order->status !== 'paid') {
            return back()->with('error', 'Komplain hanya dapat diajukan selama masa proteksi sebelum dana dicairkan.');
        }

        $data = $request->validate([
            'dispute_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $order->update([
            'status' => 'disputed',
            'dispute_reason' => trim($data['dispute_reason']),
        ]);

        return back()->with('success', 'Komplain diterima. Dana ditahan di escrow hingga admin RuangLari meninjau.');
    }

    public function requestSubdomain(Request $request)
    {
        $user = Auth::user();
        $page = RunLinkPage::getOrCreateForUser($user);

        if ($page->admin_disabled) {
            return back()->with('error', 'RunLink kamu sedang dinonaktifkan admin, tidak dapat mengajukan subdomain.');
        }

        $raw = strtolower(trim((string) $request->input('custom_subdomain')));
        $raw = preg_replace('/\.ruanglari\.(com|id)$/i', '', $raw);
        $request->merge(['custom_subdomain' => $raw]);

        $data = $request->validate([
            'custom_subdomain' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/',
                Rule::unique('runlink_pages', 'custom_subdomain')->ignore($page->id),
            ],
        ], [
            'custom_subdomain.required' => 'Subdomain wajib diisi.',
            'custom_subdomain.min' => 'Subdomain minimal 3 karakter.',
            'custom_subdomain.max' => 'Subdomain maksimal 30 karakter.',
            'custom_subdomain.regex' => 'Subdomain hanya boleh huruf kecil, angka, dan tanda strip (-) tanpa titik/spasi.',
            'custom_subdomain.unique' => 'Subdomain ini sudah digunakan atau sedang diajukan pengguna lain.',
        ]);

        $sub = strtolower($data['custom_subdomain']);
        if (in_array($sub, RunLinkPage::reservedSubdomains(), true)) {
            return back()->withInput()->withErrors([
                'custom_subdomain' => 'Subdomain "'.$sub.'.ruanglari.com" dicadangkan sistem dan tidak dapat diajukan.',
            ]);
        }

        if (RunLinkPage::isSubdomainTaken($sub, $page->id, null)) {
            return back()->withInput()->withErrors([
                'custom_subdomain' => 'Subdomain ini sudah digunakan atau sedang diajukan oleh pengguna atau komunitas lain.',
            ]);
        }

        if ($page->subdomain_status === 'approved' && $page->custom_subdomain === $sub) {
            return back()->with('info', 'Subdomain '.$sub.'.ruanglari.com sudah aktif.');
        }

        $page->update([
            'custom_subdomain' => $sub,
            'subdomain_status' => 'pending',
            'subdomain_note' => null,
            'subdomain_requested_at' => now(),
            'subdomain_reviewed_by' => null,
            'subdomain_reviewed_at' => null,
        ]);

        RunLinkPage::forgetSubdomainMapCache();
        RunLinkPublicController::forgetPublicCache($user->username);

        try {
            \App\Models\User::where('role', 'admin')->pluck('id')->each(function (int $adminId) use ($user, $page, $sub) {
                \App\Models\Notification::create([
                    'user_id' => $adminId,
                    'type' => 'runlink_subdomain',
                    'title' => 'Pengajuan Subdomain RunLink Baru',
                    'message' => $user->name.' mengajukan '.$sub.'.ruanglari.com. Tinjau di Admin RunLink → Subdomain.',
                    'reference_type' => RunLinkPage::class,
                    'reference_id' => $page->id,
                    'is_read' => false,
                ]);
            });
        } catch (\Throwable $e) {
            // Non-blocking notification
        }

        return back()->with('success', 'Pengajuan subdomain '.$sub.'.ruanglari.com berhasil dikirim. Menunggu persetujuan admin RuangLari.');
    }

    public function cancelSubdomain()
    {
        $user = Auth::user();
        $page = RunLinkPage::getOrCreateForUser($user);

        $page->update([
            'custom_subdomain' => null,
            'subdomain_status' => 'none',
            'subdomain_note' => null,
            'subdomain_requested_at' => null,
            'subdomain_reviewed_by' => null,
            'subdomain_reviewed_at' => null,
        ]);

        RunLinkPage::forgetSubdomainMapCache();
        RunLinkPublicController::forgetPublicCache($user->username);

        return back()->with('success', 'Subdomain dilepas. Halamanmu tetap aktif di /@'.$user->username.'.');
    }
}
