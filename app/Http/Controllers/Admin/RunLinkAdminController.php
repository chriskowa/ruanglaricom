<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\RunLinkPublicController;
use Illuminate\Support\Facades\Cache;
use App\Models\AppSettings;
use App\Models\Community;
use App\Models\Event;
use App\Models\FeeConfig;
use App\Models\Notification;
use App\Models\RunLinkDigitalOrder;
use App\Models\RunLinkDigitalProduct;
use App\Models\RunLinkLink;
use App\Models\RunLinkPage;
use App\Models\RunLinkReport;
use App\Models\RunLinkService;
use App\Models\RunLinkServiceOrder;
use App\Models\User;
use App\Services\RunLinkModerationService;
use App\Services\RunLinkOrderService;
use App\Services\RunLinkServiceOrderService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class RunLinkAdminController extends Controller
{
    public function index(RunLinkOrderService $orderService)
    {
        $totalPages = RunLinkPage::count();
        $disabledPages = RunLinkPage::where('admin_disabled', true)->count();
        $totalViews = (int) RunLinkPage::sum('view_count');
        $totalClicks = (int) RunLinkLink::sum('click_count');

        $totalProducts = RunLinkDigitalProduct::count();
        $pendingProductsCount = RunLinkDigitalProduct::where('moderation_status', 'pending')->count()
            + RunLinkService::where('moderation_status', 'pending')->count();
        $openReportsCount = RunLinkReport::where('status', 'open')->count();
        $pendingSubdomainsCount = RunLinkPage::where('subdomain_status', 'pending')->count()
            + Community::where('subdomain_status', 'pending')->count()
            + Event::where('subdomain_status', 'pending')->count();
        $disputedOrdersCount = RunLinkDigitalOrder::where('status', 'disputed')->count()
            + RunLinkServiceOrder::where('status', 'disputed')->count();

        $gmv = (float) RunLinkDigitalOrder::whereIn('status', ['paid', 'completed'])->sum('amount')
            + (float) RunLinkServiceOrder::whereIn('status', ['paid', 'in_progress', 'ready', 'completed'])->sum('amount');
        $feeEarned = (float) RunLinkDigitalOrder::where('status', 'completed')->sum('platform_fee_amount')
            + (float) RunLinkServiceOrder::where('status', 'completed')->sum('platform_fee_amount');
        $escrowHeld = (float) RunLinkDigitalOrder::whereIn('status', ['paid', 'disputed'])->sum('amount')
            + (float) RunLinkServiceOrder::whereIn('status', ['paid', 'in_progress', 'ready', 'disputed'])->sum('amount');
        $feePercent = $orderService->getFeePercent();

        $recentPendingProducts = RunLinkDigitalProduct::with('seller')
            ->where('moderation_status', 'pending')
            ->latest('id')
            ->limit(8)
            ->get();

        $recentReports = RunLinkReport::with(['page.user', 'product', 'reporter'])
            ->where('status', 'open')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.runlink.index', compact(
            'totalPages',
            'disabledPages',
            'totalViews',
            'totalClicks',
            'totalProducts',
            'pendingProductsCount',
            'pendingSubdomainsCount',
            'openReportsCount',
            'disputedOrdersCount',
            'gmv',
            'feeEarned',
            'escrowHeld',
            'feePercent',
            'recentPendingProducts',
            'recentReports'
        ));
    }

    public function pages(Request $request)
    {
        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = RunLinkPage::with(['user', 'disabledByAdmin'])->withCount(['reports' => fn ($q) => $q->where('status', 'open')]);

        if ($filter === 'disabled') {
            $query->where('admin_disabled', true);
        } elseif ($filter === 'featured') {
            $query->where('is_featured', true);
        } elseif ($filter === 'reported') {
            $query->has('reports');
        } elseif ($filter === 'active') {
            $query->where('admin_disabled', false)->where('is_enabled', true);
        }

        if ($search !== '') {
            $query->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $pages = $query->latest('view_count')->paginate(25)->withQueryString();

        return view('admin.runlink.pages', compact('pages', 'filter', 'search'));
    }

    public function togglePage(Request $request, RunLinkPage $page)
    {
        $disable = ! $page->admin_disabled;
        $reason = trim((string) $request->input('reason', ''));

        $page->update([
            'admin_disabled' => $disable,
            'admin_disabled_reason' => $disable ? ($reason ?: 'Dinonaktifkan oleh admin RuangLari.') : null,
            'admin_disabled_at' => $disable ? now() : null,
            'admin_disabled_by' => $disable ? Auth::id() : null,
        ]);

        try {
            Notification::create([
                'user_id' => $page->user_id,
                'type' => 'runlink_moderation',
                'title' => $disable ? 'RunLink Dinonaktifkan Admin' : 'RunLink Diaktifkan Kembali',
                'message' => $disable
                    ? 'Halaman RunLink kamu dinonaktifkan sementara. Alasan: '.($reason ?: 'Tinjauan kebijakan RuangLari.')
                    : 'Halaman RunLink kamu sudah aktif kembali dan dapat diakses publik.',
                'reference_type' => RunLinkPage::class,
                'reference_id' => $page->id,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Non-blocking notification
        }

        RunLinkPage::forgetSubdomainMapCache();
        RunLinkPublicController::forgetPublicCache($page->user?->username);

        return back()->with('success', $disable ? 'RunLink berhasil dinonaktifkan.' : 'RunLink berhasil diaktifkan kembali.');
    }

    public function toggleFeaturedPage(RunLinkPage $page)
    {
        $page->update(['is_featured' => ! $page->is_featured]);
        RunLinkPublicController::forgetPublicCache($page->user?->username);

        return back()->with('success', $page->is_featured ? 'RunLink ditandai Featured.' : 'Status Featured dilepas.');
    }

    public function products(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = RunLinkDigitalProduct::with(['seller', 'moderator']);

        if (in_array($status, ['pending', 'approved', 'suspended', 'rejected'], true)) {
            $query->where('moderation_status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('seller', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
            });
        }

        $products = $query->latest('id')->paginate(25)->withQueryString();

        return view('admin.runlink.products', compact('products', 'status', 'search'));
    }

    public function moderateProduct(Request $request, RunLinkDigitalProduct $product)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approved,suspended,rejected,toggle_featured'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['action'] === 'toggle_featured') {
            $product->update(['is_featured' => ! $product->is_featured]);

            return back()->with('success', 'Status unggulan produk diperbarui.');
        }

        $product->update([
            'moderation_status' => $data['action'],
            'moderation_note' => isset($data['note']) ? trim($data['note']) : $product->moderation_note,
            'moderated_by' => Auth::id(),
            'moderated_at' => now(),
        ]);

        try {
            Notification::create([
                'user_id' => $product->user_id,
                'type' => 'runlink_moderation',
                'title' => 'Status Produk Digital: '.$product->moderationLabel(),
                'message' => 'Produk "'.$product->title.'" diperbarui menjadi '.$product->moderationLabel().($product->moderation_note ? '. Catatan: '.$product->moderation_note : '.'),
                'reference_type' => RunLinkDigitalProduct::class,
                'reference_id' => $product->id,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Non-blocking
        }

        RunLinkPublicController::forgetPublicCache($product->seller?->username);

        return back()->with('success', 'Produk "'.$product->title.'" ditandai sebagai '.$product->moderationLabel().'.');
    }

    public function downloadProductFile(RunLinkDigitalProduct $product)
    {
        if (! $product->file_path || ! Storage::disk('local')->exists($product->file_path)) {
            return back()->with('error', 'File tidak ditemukan di disk privat.');
        }

        return Storage::disk('local')->download(
            $product->file_path,
            $product->file_original_name ?: basename($product->file_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    public function orders(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $query = RunLinkDigitalOrder::with(['buyer', 'seller', 'product']);

        if (in_array($status, ['pending', 'paid', 'completed', 'disputed', 'refunded', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        $orders = $query->latest('id')->paginate(25)->withQueryString();

        return view('admin.runlink.orders', compact('orders', 'status'));
    }

    public function resolveOrder(Request $request, RunLinkDigitalOrder $order, RunLinkOrderService $orderService)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:release_seller,refund_buyer'],
        ]);

        try {
            if ($data['decision'] === 'release_seller') {
                $orderService->releaseToSeller($order, 'admin_resolve');
                $msg = 'Dana dicairkan ke saldo creator.';
            } else {
                $orderService->refundBuyer($order, 'admin_resolve');
                $msg = 'Dana dikembalikan penuh ke saldo pembeli.';
            }

            return back()->with('success', $order->invoice_number.': '.$msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function resetDownloadLimit(RunLinkDigitalOrder $order)
    {
        $order->update(['download_count' => 0]);

        return back()->with('success', 'Limit unduhan '.$order->invoice_number.' direset ke 0.');
    }

    public function reports(Request $request)
    {
        $status = (string) $request->query('status', 'open');
        $query = RunLinkReport::with(['page.user', 'product', 'reporter', 'handler']);
        if (in_array($status, ['open', 'reviewing', 'resolved', 'dismissed'], true)) {
            $query->where('status', $status);
        }

        $reports = $query->latest('id')->paginate(25)->withQueryString();

        return view('admin.runlink.reports', compact('reports', 'status'));
    }

    public function handleReport(Request $request, RunLinkReport $report)
    {
        $data = $request->validate([
            'status' => ['required', 'in:reviewing,resolved,dismissed'],
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

        $report->update([
            'status' => $data['status'],
            'resolution_note' => isset($data['resolution_note']) ? trim($data['resolution_note']) : null,
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ]);

        return back()->with('success', 'Status laporan diperbarui.');
    }

    public function settings(RunLinkOrderService $orderService, RunLinkServiceOrderService $serviceOrderService)
    {
        $settings = [
            'global_enabled' => (bool) AppSettings::get('runlink_global_enabled', true),
            'fee_percent' => $orderService->getFeePercent(),
            'service_fee_percent' => $serviceOrderService->getFeePercent(),
            'moderation_mode' => (string) AppSettings::get('runlink_moderation_mode', 'auto_approve'),
            'ai_moderation_enabled' => filter_var(AppSettings::get('runlink_ai_moderation_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'negative_regex' => (string) AppSettings::get('runlink_negative_regex', ''),
            'escrow_hold_hours' => $orderService->getEscrowHoldHours(),
            'max_upload_mb' => (int) AppSettings::get('runlink_max_upload_mb', 50),
            'max_downloads' => $orderService->getDefaultMaxDownloads(),
            'max_links' => (int) AppSettings::get('runlink_max_links', 30),
            'max_products' => (int) AppSettings::get('runlink_max_products', 20),
            'reserved_usernames' => (string) AppSettings::get('runlink_reserved_usernames', ''),
            'default_patterns' => RunLinkModerationService::DEFAULT_NEGATIVE_PATTERNS,
            'ai_model' => (string) config('services.openai.moderation_model', 'gpt-4o-mini'),
            'ai_key_configured' => ! empty(config('services.openai.api_key')),
        ];

        return view('admin.runlink.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'fee_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'service_fee_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'moderation_mode' => ['required', 'in:auto_approve,manual_review'],
            'negative_regex' => ['nullable', 'string', 'max:5000'],
            'escrow_hold_hours' => ['required', 'integer', 'min:0', 'max:336'],
            'max_upload_mb' => ['required', 'integer', 'min:1', 'max:200'],
            'max_downloads' => ['required', 'integer', 'min:1', 'max:100'],
            'max_links' => ['required', 'integer', 'min:5', 'max:100'],
            'max_products' => ['required', 'integer', 'min:1', 'max:200'],
            'reserved_usernames' => ['nullable', 'string', 'max:3000'],
        ]);

        FeeConfig::updateOrCreate(
            ['module' => 'runlink_digital'],
            ['fee_percentage' => round((float) $data['fee_percent'], 2), 'is_active' => true]
        );
        FeeConfig::updateOrCreate(
            ['module' => 'runlink_service'],
            ['fee_percentage' => round((float) $data['service_fee_percent'], 2), 'is_active' => true]
        );

        AppSettings::set('runlink_global_enabled', $request->boolean('global_enabled') ? '1' : '0', 'boolean', 'runlink', 'Aktifkan RunLink Global');
        AppSettings::set('runlink_moderation_mode', $data['moderation_mode'], 'string', 'runlink', 'Mode Moderasi Produk Digital');
        AppSettings::set('runlink_ai_moderation_enabled', $request->boolean('ai_moderation_enabled') ? '1' : '0', 'boolean', 'runlink', 'Moderasi AI GPT-4o-mini');
        AppSettings::set('runlink_negative_regex', (string) ($data['negative_regex'] ?? ''), 'text', 'runlink', 'Regex Kata Negatif RunLink');
        AppSettings::set('runlink_escrow_hold_hours', (string) $data['escrow_hold_hours'], 'integer', 'runlink', 'Masa Tahan Escrow Digital (Jam)');
        AppSettings::set('runlink_max_upload_mb', (string) $data['max_upload_mb'], 'integer', 'runlink', 'Batas Ukuran Upload (MB)');
        AppSettings::set('runlink_max_downloads', (string) $data['max_downloads'], 'integer', 'runlink', 'Batas Default Download');
        AppSettings::set('runlink_max_links', (string) $data['max_links'], 'integer', 'runlink', 'Batas Maksimal Tautan');
        AppSettings::set('runlink_max_products', (string) $data['max_products'], 'integer', 'runlink', 'Batas Maksimal Produk Digital');
        AppSettings::set('runlink_reserved_usernames', (string) ($data['reserved_usernames'] ?? ''), 'text', 'runlink', 'Daftar Username Cadangan');
        Cache::forget('runlink:global_enabled');

        return back()->with('success', 'Pengaturan global RunLink berhasil disimpan.');
    }

    public function services(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        $query = RunLinkService::with(['seller', 'packages']);

        if (in_array($status, ['pending', 'approved', 'suspended', 'rejected'], true)) {
            $query->where('moderation_status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('seller', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
            });
        }

        $services = $query->latest('id')->paginate(25)->withQueryString();

        return view('admin.runlink.services', compact('services', 'status', 'search'));
    }

    public function moderateService(Request $request, RunLinkService $service)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approved,suspended,rejected,toggle_featured'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['action'] === 'toggle_featured') {
            $service->update(['is_featured' => ! $service->is_featured]);

            return back()->with('success', 'Status unggulan layanan diperbarui.');
        }

        $service->update([
            'moderation_status' => $data['action'],
            'moderation_note' => isset($data['note']) ? trim($data['note']) : $service->moderation_note,
            'moderated_by' => Auth::id(),
            'moderated_at' => now(),
        ]);

        RunLinkPublicController::forgetPublicCache($service->seller?->username);

        return back()->with('success', 'Layanan "'.$service->title.'" ditandai sebagai '.$service->moderationLabel().'.');
    }

    public function serviceOrders(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $query = RunLinkServiceOrder::with(['buyer', 'seller', 'service']);
        if (in_array($status, ['requested', 'pending', 'paid', 'in_progress', 'ready', 'completed', 'disputed', 'refunded', 'declined', 'cancelled'], true)) {
            $query->where('status', $status);
        }
        $orders = $query->latest('id')->paginate(25)->withQueryString();

        return view('admin.runlink.service-orders', compact('orders', 'status'));
    }

    public function resolveServiceOrder(Request $request, RunLinkServiceOrder $order, RunLinkServiceOrderService $serviceOrderService)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:release_seller,refund_buyer'],
        ]);

        try {
            if ($data['decision'] === 'release_seller') {
                $serviceOrderService->releaseToSeller($order, 'admin_resolve');
                $msg = 'Dana dicairkan ke saldo penyedia jasa.';
            } else {
                $serviceOrderService->refundBuyer($order, 'admin_resolve');
                $msg = 'Dana dikembalikan penuh ke saldo pembeli.';
            }

            return back()->with('success', $order->invoice_number.': '.$msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function subdomains(Request $request)
    {
        $status = (string) $request->query('status', 'pending');
        $search = trim((string) $request->query('q', ''));
        $query = RunLinkPage::with(['user', 'disabledByAdmin'])->whereNotNull('custom_subdomain');
        $communityQuery = Community::with(['owner', 'city'])->whereNotNull('custom_subdomain');
        $eventQuery = Event::with(['user', 'city'])->whereNotNull('custom_subdomain');

        if (in_array($status, ['pending', 'approved', 'rejected', 'revoked'], true)) {
            $query->where('subdomain_status', $status);
            $communityQuery->where('subdomain_status', $status);
            $eventQuery->where('subdomain_status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('custom_subdomain', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
            });
            $communityQuery->where(function ($q) use ($search) {
                $q->where('custom_subdomain', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
            });
            $eventQuery->where(function ($q) use ($search) {
                $q->where('custom_subdomain', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
            });
        }

        $pages = $query->orderByDesc('subdomain_requested_at')->paginate(25)->withQueryString();
        $communityPages = $communityQuery->orderByDesc('subdomain_requested_at')->get();
        $eventPages = $eventQuery->orderByDesc('subdomain_requested_at')->get();
        $reserved = RunLinkPage::reservedSubdomains();

        return view('admin.runlink.subdomains', compact('pages', 'communityPages', 'eventPages', 'status', 'search', 'reserved'));
    }

    public function handleSubdomain(Request $request, RunLinkPage $page)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approved,rejected,revoked'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $sub = strtolower((string) $page->custom_subdomain);
        if ($data['action'] === 'approved' && ($sub === '' || in_array($sub, RunLinkPage::reservedSubdomains(), true))) {
            return back()->with('error', 'Subdomain ini kosong atau masuk daftar reserved sistem sehingga tidak boleh diaktifkan.');
        }

        if ($data['action'] === 'approved' && RunLinkPage::isSubdomainTaken($sub, $page->id, null)) {
            return back()->with('error', 'Subdomain '.$sub.'.ruanglari.com bentrok dengan pengguna atau komunitas lain.');
        }

        $page->update([
            'subdomain_status' => $data['action'],
            'subdomain_note' => isset($data['note']) ? trim($data['note']) : null,
            'subdomain_reviewed_by' => Auth::id(),
            'subdomain_reviewed_at' => now(),
        ]);

        RunLinkPage::forgetSubdomainMapCache();
        RunLinkPublicController::forgetPublicCache($page->user?->username);

        $msg = match ($data['action']) {
            'approved' => 'Subdomain '.$sub.'.ruanglari.com disetujui dan langsung aktif!',
            'rejected' => 'Pengajuan subdomain '.$sub.'.ruanglari.com ditolak.',
            default => 'Subdomain '.$sub.'.ruanglari.com dicabut.',
        };

        try {
            Notification::create([
                'user_id' => $page->user_id,
                'type' => 'runlink_subdomain',
                'title' => 'Status Subdomain RunLink: '.$page->subdomainStatusLabel(),
                'message' => $msg.($page->subdomain_note ? ' Catatan: '.$page->subdomain_note : ''),
                'reference_type' => RunLinkPage::class,
                'reference_id' => $page->id,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Non-blocking
        }

        return back()->with('success', $msg);
    }

    public function handleCommunitySubdomain(Request $request, Community $community)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approved,rejected,revoked'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $sub = strtolower((string) $community->custom_subdomain);
        if ($data['action'] === 'approved' && ($sub === '' || in_array($sub, RunLinkPage::reservedSubdomains(), true))) {
            return back()->with('error', 'Subdomain komunitas ini kosong atau masuk daftar reserved sistem sehingga tidak boleh diaktifkan.');
        }

        if ($data['action'] === 'approved' && RunLinkPage::isSubdomainTaken($sub, null, $community->id)) {
            return back()->with('error', 'Subdomain '.$sub.'.ruanglari.com bentrok dengan pengguna RunLink atau komunitas lain.');
        }

        $community->update([
            'subdomain_status' => $data['action'],
            'subdomain_note' => isset($data['note']) ? trim($data['note']) : null,
            'subdomain_reviewed_by' => Auth::id(),
            'subdomain_reviewed_at' => now(),
        ]);

        RunLinkPage::forgetSubdomainMapCache();

        $msg = match ($data['action']) {
            'approved' => 'Subdomain komunitas '.$sub.'.ruanglari.com ('.$community->name.') disetujui dan langsung aktif!',
            'rejected' => 'Pengajuan subdomain komunitas '.$sub.'.ruanglari.com ditolak.',
            default => 'Subdomain komunitas '.$sub.'.ruanglari.com dicabut.',
        };

        if ($community->owner_user_id) {
            try {
                Notification::create([
                    'user_id' => $community->owner_user_id,
                    'type' => 'community_subdomain',
                    'title' => 'Status Subdomain Komunitas: '.$community->subdomainStatusLabel(),
                    'message' => $msg.($community->subdomain_note ? ' Catatan: '.$community->subdomain_note : ''),
                    'reference_type' => Community::class,
                    'reference_id' => $community->id,
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        return back()->with('success', $msg);
    }

    public function handleEventSubdomain(Request $request, Event $event)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approved,rejected,revoked'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $sub = strtolower((string) $event->custom_subdomain);
        if ($data['action'] === 'approved' && ($sub === '' || in_array($sub, RunLinkPage::reservedSubdomains(), true))) {
            return back()->with('error', 'Subdomain event ini kosong atau masuk daftar reserved sistem sehingga tidak boleh diaktifkan.');
        }

        if ($data['action'] === 'approved' && RunLinkPage::isSubdomainTaken($sub, null, null, $event->id)) {
            return back()->with('error', 'Subdomain '.$sub.'.ruanglari.com bentrok dengan pengguna RunLink, komunitas, atau event lain.');
        }

        $event->update([
            'subdomain_status' => $data['action'],
            'subdomain_note' => isset($data['note']) ? trim($data['note']) : null,
            'subdomain_reviewed_by' => Auth::id(),
            'subdomain_reviewed_at' => now(),
        ]);

        RunLinkPage::forgetSubdomainMapCache();

        $msg = match ($data['action']) {
            'approved' => 'Subdomain event '.$sub.'.ruanglari.com ('.$event->name.') disetujui dan langsung aktif!',
            'rejected' => 'Pengajuan subdomain event '.$sub.'.ruanglari.com ditolak.',
            default => 'Subdomain event '.$sub.'.ruanglari.com dicabut.',
        };

        if ($event->user_id) {
            try {
                Notification::create([
                    'user_id' => $event->user_id,
                    'type' => 'event_subdomain',
                    'title' => 'Status Subdomain Event: '.$event->subdomainStatusLabel(),
                    'message' => $msg.($event->subdomain_note ? ' Catatan: '.$event->subdomain_note : ''),
                    'reference_type' => Event::class,
                    'reference_id' => $event->id,
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        return back()->with('success', $msg);
    }
}
