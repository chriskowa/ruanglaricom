<div class="flex flex-wrap gap-2 border-b border-slate-800 pb-4">
    @foreach([
        'admin.runlink.index' => 'Ringkasan',
        'admin.runlink.pages' => 'Halaman RunLink',
        'admin.runlink.subdomains' => 'Subdomain',
        'admin.runlink.services' => 'Layanan & Jasa',
        'admin.runlink.service-orders' => 'Order Jasa',
        'admin.runlink.products' => 'Produk Digital',
        'admin.runlink.orders' => 'Order Digital',
        'admin.runlink.reports' => 'Laporan',
        'admin.runlink.settings' => 'Pengaturan & Filter AI',
    ] as $routeName => $label)
        <a href="{{ route($routeName) }}"
           class="px-3.5 py-2 rounded-md text-xs font-bold border transition {{ request()->routeIs($routeName) ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800 hover:text-white' }}">
            {{ $label }}
        </a>
    @endforeach
</div>
