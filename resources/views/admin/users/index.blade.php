@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Manage Users')

@section('content')
<div x-data="userManagementComponent" class="min-h-screen pt-0 pb-12 px-4 md:px-8 relative overflow-hidden font-sans">

    <!-- Mode Switcher & Header -->
    <div class="mb-6 pb-4 border-b border-slate-800 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 relative z-10">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="text-slate-400 hover:text-white text-xs mb-1.5 inline-flex items-center gap-1 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                Back to Dashboard
            </a>
            <h1 class="text-2xl md:text-3xl font-bold text-white tracking-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif;"
                x-text="activeMode === 'top_active' ? 'USER TERAKTIF' : 'USER MANAGEMENT'">
                {{ ($tab ?? 'all') === 'top_active' ? 'USER TERAKTIF' : 'USER MANAGEMENT' }}
            </h1>
            <p class="text-slate-300 text-xs mt-0.5"
               x-text="activeMode === 'top_active' ? 'Peringkat pengguna berdasarkan Run Points, transaksi dompet, saldo, dan aktivitas lari untuk pemberian hadiah.' : 'Kelola seluruh pengguna, hak akses, saldo dompet, poin, dan preferensi notifikasi platform.'">
                {{ ($tab ?? 'all') === 'top_active' ? 'Peringkat pengguna berdasarkan Run Points, transaksi dompet, saldo, dan aktivitas lari untuk pemberian hadiah.' : 'Kelola seluruh pengguna, hak akses, saldo dompet, poin, dan preferensi notifikasi platform.' }}
            </p>
        </div>

        <!-- Actions & Mode Switch -->
        <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
            <div class="inline-flex rounded-md bg-slate-900 border border-slate-800 p-1">
                <button type="button"
                    @click="switchMode('all')"
                    :class="activeMode === 'all' ? 'bg-slate-800 text-white' : 'text-slate-300 hover:text-white'"
                    class="px-3 py-1.5 rounded text-xs font-semibold transition-colors">
                    Semua User
                </button>
                <button type="button"
                    @click="switchMode('top_active')"
                    :class="activeMode === 'top_active' ? 'bg-neon text-slate-950' : 'text-slate-300 hover:text-white'"
                    class="px-3 py-1.5 rounded text-xs font-semibold transition-colors">
                    User Teraktif
                </button>
            </div>

            <!-- Button Nonaktifkan WA Notify Semua User -->
            <button type="button"
                @click="disableAllWaNotify()"
                :disabled="isDisablingWa || waActiveCount === 0"
                class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-md text-xs font-semibold border border-rose-900/60 bg-rose-950/30 hover:bg-rose-900/60 text-rose-300 hover:text-white transition disabled:opacity-40 disabled:cursor-not-allowed"
                title="Menonaktifkan notifikasi WhatsApp harian untuk seluruh pengguna">
                <span x-show="isDisablingWa" class="inline-block animate-spin text-xs">⟳</span>
                <span>Nonaktifkan WA Notify Semua User</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-900/80 text-rose-200" x-text="waActiveCount">
                    {{ $stats['wa_active'] ?? 0 }}
                </span>
            </button>

            <!-- Add New User -->
            <button type="button"
                @click="openCreateModal()"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-md text-xs font-semibold text-slate-950 bg-neon hover:bg-white transition-colors">
                <span class="text-sm font-bold leading-none">+</span>
                <span>Add New User</span>
            </button>
        </div>
    </div>

    <div x-show="rewardBanner" style="display: none;"
        class="mb-5 bg-slate-900 border border-lime-500/60 text-lime-300 px-4 py-3 rounded-md text-sm flex items-center justify-between gap-3 relative z-10">
        <span x-text="rewardBanner"></span>
        <button type="button" @click="rewardBanner = ''" class="text-xs text-slate-300 hover:text-white">Tutup</button>
    </div>

    <!-- Alerts -->
    @if ($errors->any())
        <div class="mb-6 bg-red-500/10 border border-red-500/50 text-red-500 p-4 rounded-xl relative z-10">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <div>
                    <h4 class="font-bold">There were errors with your submission:</h4>
                    <ul class="list-disc list-inside text-sm mt-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if (session('success'))
        <div class="mb-6 bg-green-500/10 border border-green-500/50 text-green-500 p-4 rounded-xl relative z-10">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <p class="font-bold">{{ session('success') }}</p>
            </div>
        </div>
    @endif
    
    @if (session('error'))
        <div class="mb-6 bg-red-500/10 border border-red-500/50 text-red-500 p-4 rounded-xl relative z-10">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <p class="font-bold">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- Search & Filter -->
    <div class="mb-6 relative z-10">
        <form @submit.prevent="fetchUsers()" class="flex flex-wrap gap-3 w-full items-center">
            <div class="relative group w-full sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-slate-400 group-focus-within:text-neon transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" x-model="searchQuery" @input.debounce.500ms="fetchUsers()"
                    class="block w-full rounded-md border border-slate-800 bg-slate-900 text-white pl-9 pr-3 py-2 text-sm placeholder-slate-400 focus:border-neon focus:outline-none transition-colors"
                    placeholder="Cari nama, username, email...">
            </div>

            <select x-model="filterRole" @change="fetchUsers()"
                class="w-full sm:w-auto rounded-md border border-slate-800 bg-slate-900 text-white py-2 pl-3 pr-8 text-sm focus:border-neon focus:outline-none cursor-pointer">
                <option value="all">Semua Role</option>
                <option value="non_admin">Semua Non-Admin</option>
                <option value="runner">Runners</option>
                <option value="coach">Coaches</option>
                <option value="eo">EO</option>
                <option value="admin">Admins</option>
            </select>

            <select x-model="filterStatus" @change="fetchUsers()"
                class="w-full sm:w-auto rounded-md border border-slate-800 bg-slate-900 text-white py-2 pl-3 pr-8 text-sm focus:border-neon focus:outline-none cursor-pointer">
                <option value="all">Semua Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>

            <select x-model="filterSort" @change="fetchUsers()"
                class="w-full sm:w-auto rounded-md border border-slate-800 bg-slate-900 text-white py-2 pl-3 pr-8 text-sm focus:border-neon focus:outline-none cursor-pointer">
                <option value="latest">Urut: Terbaru Daftar</option>
                <option value="score">Urut: Skor Teraktif (Gabungan)</option>
                <option value="points">Urut: Run Points (Input GPX)</option>
                <option value="gpx_published">Urut: GPX Publish Terbanyak</option>
                <option value="gpx_total">Urut: Input Database GPX Terbanyak</option>
                <option value="wallet_balance">Urut: Saldo Dompet Tertinggi</option>
                <option value="wallet_tx">Urut: Transaksi Dompet Terbanyak</option>
                <option value="wallet_volume">Urut: Volume Dompet Tertinggi</option>
                <option value="strava">Urut: Aktivitas Strava Terbanyak</option>
            </select>

            <select x-model="filterPeriod" @change="fetchUsers()"
                class="w-full sm:w-auto rounded-md border border-slate-800 bg-slate-900 text-white py-2 pl-3 pr-8 text-sm focus:border-neon focus:outline-none cursor-pointer">
                <option value="all">Periode: Semua Waktu</option>
                <option value="30d">Periode: 30 Hari Terakhir</option>
                <option value="7d">Periode: 7 Hari Terakhir</option>
                <option value="month">Periode: Bulan Ini</option>
            </select>

            <div x-show="isLoading" class="text-neon" style="display: none;">
                <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
        </form>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6 relative z-10">
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-3.5">
            <p class="text-slate-400 text-[11px] uppercase tracking-wider font-semibold">Total Users</p>
            <p class="text-xl font-bold font-mono text-white tabular-nums mt-1">{{ number_format((int) $stats['total'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-3.5">
            <p class="text-slate-400 text-[11px] uppercase tracking-wider font-semibold">Runners / Coaches</p>
            <p class="text-xl font-bold font-mono text-white tabular-nums mt-1">{{ number_format((int) $stats['runners'], 0, ',', '.') }} / {{ number_format((int) $stats['coaches'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-3.5">
            <p class="text-slate-400 text-[11px] uppercase tracking-wider font-semibold">Active Users</p>
            <p class="text-xl font-bold font-mono text-lime-400 tabular-nums mt-1">{{ number_format((int) $stats['active'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-3.5">
            <p class="text-slate-400 text-[11px] uppercase tracking-wider font-semibold">WA Notify ON</p>
            <p class="text-xl font-bold font-mono text-sky-400 tabular-nums mt-1" x-text="waActiveCount">{{ $stats['wa_active'] ?? 0 }}</p>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-3.5">
            <p class="text-slate-400 text-[11px] uppercase tracking-wider font-semibold">Run Points (Input GPX)</p>
            <p class="text-xl font-bold font-mono text-amber-400 tabular-nums mt-1">{{ number_format((int) ($stats['with_points'] ?? 0), 0, ',', '.') }} <span class="text-xs font-normal text-slate-400">/ {{ number_format((int) ($stats['gpx_contributors'] ?? 0), 0, ',', '.') }} kontributor GPX</span></p>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-3.5">
            <p class="text-slate-400 text-[11px] uppercase tracking-wider font-semibold">Total Saldo Dompet</p>
            <p class="text-lg font-bold font-mono text-neon tabular-nums mt-1">Rp {{ number_format((float) ($stats['total_wallet_balance'] ?? 0), 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Users Table -->
    <div id="users-table-container">
        @include('admin.users.partials.table')
    </div>

    <!-- Edit User Modal -->
    <div x-show="showModal" 
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto" 
        aria-labelledby="modal-title" role="dialog" aria-modal="true">
        
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div x-show="showModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" 
                @click="closeModal" aria-hidden="true"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal Panel -->
            <div x-show="showModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 inline-block align-bottom bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-slate-700">
                
                <div class="bg-slate-800/50 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-slate-700">
                    <div class="sm:flex sm:items-center justify-between">
                        <h3 class="text-xl font-bold leading-6 text-white" id="modal-title">
                            Edit User Profile
                        </h3>
                        <button @click="closeModal" class="text-slate-400 hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="flex border-b border-slate-700 px-6 gap-8 overflow-x-auto">
                    <button @click="activeTab = 'profile'" :class="{'text-blue-500 border-blue-500': activeTab === 'profile', 'text-slate-400 border-transparent hover:text-white': activeTab !== 'profile'}" class="py-4 px-2 text-sm font-bold border-b-2 transition-colors whitespace-nowrap">Profile & Media</button>
                    <button @click="activeTab = 'socials'" :class="{'text-blue-500 border-blue-500': activeTab === 'socials', 'text-slate-400 border-transparent hover:text-white': activeTab !== 'socials'}" class="py-4 px-2 text-sm font-bold border-b-2 transition-colors whitespace-nowrap">Socials</button>
                    <button @click="activeTab = 'performance'" :class="{'text-blue-500 border-blue-500': activeTab === 'performance', 'text-slate-400 border-transparent hover:text-white': activeTab !== 'performance'}" class="py-4 px-2 text-sm font-bold border-b-2 transition-colors whitespace-nowrap">Performance (PB)</button>
                    <button @click="activeTab = 'financial'" :class="{'text-blue-500 border-blue-500': activeTab === 'financial', 'text-slate-400 border-transparent hover:text-white': activeTab !== 'financial'}" class="py-4 px-2 text-sm font-bold border-b-2 transition-colors whitespace-nowrap">Financial Info</button>
                    <button @click="activeTab = 'wallet'" :class="{'text-blue-500 border-blue-500': activeTab === 'wallet', 'text-slate-400 border-transparent hover:text-white': activeTab !== 'wallet'}" class="py-4 px-2 text-sm font-bold border-b-2 transition-colors whitespace-nowrap">Wallet Manager</button>
                </div>

                <!-- Loading State -->
                <div x-show="loadingUser" class="p-12 flex flex-col items-center justify-center text-slate-500">
                    <svg class="animate-spin h-10 w-10 mb-4 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p>Loading user data...</p>
                </div>

                <!-- Main Form -->
                <form x-show="!loadingUser && activeTab !== 'wallet'" x-ref="editForm" @submit.prevent="submitEditUser" x-bind:action="selectedUser.id ? '{{ url('admin/users') }}/' + selectedUser.id : '#'" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
                    <div class="px-6 py-6 max-h-[70vh] overflow-y-auto custom-scrollbar">
                        <template x-if="selectedUser.id">
                            <div class="space-y-8">
                                <template x-if="Object.keys(editErrors).length">
                                    <div class="bg-red-500/10 border border-red-500/30 text-red-300 rounded-xl p-4">
                                        <ul class="list-disc list-inside text-sm space-y-1">
                                            <template x-for="(messages, field) in editErrors" :key="field">
                                                <li x-text="messages && messages.length ? messages[0] : field"></li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                                
                                <!-- Tab: Profile -->
                                <div x-show="activeTab === 'profile'" class="space-y-8">
                                    <!-- Basic Info -->
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Basic Information</h4>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Full Name</label>
                                                <input type="text" name="name" x-model="selectedUser.name" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Username</label>
                                                <input type="text" name="username" x-model="selectedUser.username" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Email</label>
                                                <input type="email" name="email" x-model="selectedUser.email" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Password</label>
                                                <input type="password" name="password" placeholder="Leave blank to keep current" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Phone</label>
                                                <input type="text" name="phone" x-model="selectedUser.phone" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Role</label>
                                                <select name="role" x-model="selectedUser.role" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                                    <option value="runner">Runner</option>
                                                    <option value="coach">Coach</option>
                                                    <option value="admin">Admin</option>
                                                    <option value="eo">Event Organizer</option>
                                                </select>
                                            </div>
                                            <div class="flex items-center pt-8">
                                                <label class="flex items-center gap-3 cursor-pointer">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input type="checkbox" name="is_active" value="1" :checked="selectedUser.is_active" @change="selectedUser.is_active = $event.target.checked" class="rounded bg-slate-800 border-slate-700 text-blue-500 focus:ring-blue-500 w-5 h-5">
                                                    <span class="text-sm font-medium text-slate-300">Account Active</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Personal Details -->
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4 border-t border-slate-700 pt-6">Personal Details</h4>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Gender</label>
                                                <select name="gender" x-model="selectedUser.gender" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                                    <option value="">Select Gender</option>
                                                    <option value="male">Male</option>
                                                    <option value="female">Female</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Date of Birth</label>
                                                <input type="date" name="date_of_birth" x-model="selectedUser.date_of_birth" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                            </div>
                                            <div class="md:col-span-2">
                                                <label class="block text-sm font-medium text-slate-300 mb-2">Address</label>
                                                <textarea name="address" x-model="selectedUser.address" rows="3" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4"></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Media Files -->
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4 border-t border-slate-700 pt-6">Media Assets</h4>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-3">Avatar</label>
                                                <div class="flex items-center gap-4">
                                                    <div class="w-16 h-16 rounded-full bg-slate-700 overflow-hidden flex-shrink-0 relative">
                                                        <img :src="getUserAvatarUrl(selectedUser)" class="w-full h-full object-cover" onerror="this.onerror=null; this.src='/images/default-male.svg';">
                                                    </div>
                                                    <input type="file" name="avatar" class="block w-full text-sm text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-slate-700 file:text-white hover:file:bg-slate-600">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-300 mb-3">Banner</label>
                                                <div class="w-full h-24 bg-slate-700 rounded-xl overflow-hidden mb-3 relative">
                                                     <template x-if="selectedUser.banner">
                                                        <img :src="'/storage/' + selectedUser.banner" class="w-full h-full object-cover">
                                                    </template>
                                                    <template x-if="!selectedUser.banner">
                                                        <div class="w-full h-full flex items-center justify-center text-slate-500">No Banner</div>
                                                    </template>
                                                </div>
                                                <input type="file" name="banner" class="block w-full text-sm text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-slate-700 file:text-white hover:file:bg-slate-600">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tab: Performance -->
                                <div x-show="activeTab === 'performance'">
                                    <h4 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-6">Personal Bests (HH:MM:SS)</h4>
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-2">5K</label>
                                            <input type="text" name="pb_5k" x-model="selectedUser.pb_5k" placeholder="00:00:00" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-2">10K</label>
                                            <input type="text" name="pb_10k" x-model="selectedUser.pb_10k" placeholder="00:00:00" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-2">Half Marathon</label>
                                            <input type="text" name="pb_hm" x-model="selectedUser.pb_hm" placeholder="00:00:00" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-500 mb-2">Full Marathon</label>
                                            <input type="text" name="pb_fm" x-model="selectedUser.pb_fm" placeholder="00:00:00" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                    </div>
                                </div>

                                <!-- Tab: Socials -->
                                <div x-show="activeTab === 'socials'">
                                    <h4 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-6">Social Media Links</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label class="block text-sm font-medium text-slate-300 mb-2">Strava URL</label>
                                            <input type="url" name="strava_url" x-model="selectedUser.strava_url" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-slate-300 mb-2">Instagram URL</label>
                                            <input type="url" name="instagram_url" x-model="selectedUser.instagram_url" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-slate-300 mb-2">Facebook URL</label>
                                            <input type="url" name="facebook_url" x-model="selectedUser.facebook_url" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-slate-300 mb-2">TikTok URL</label>
                                            <input type="url" name="tiktok_url" x-model="selectedUser.tiktok_url" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                    </div>
                                </div>

                                <!-- Tab: Financial Info (Bank) -->
                                <div x-show="activeTab === 'financial'">
                                    <h4 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-6">Bank Information</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                        <div>
                                            <label class="block text-sm font-medium text-slate-300 mb-2">Bank Name</label>
                                            <input type="text" name="bank_name" x-model="selectedUser.bank_name" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-slate-300 mb-2">Account Name</label>
                                            <input type="text" name="bank_account_name" x-model="selectedUser.bank_account_name" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-slate-300 mb-2">Account Number</label>
                                            <input type="text" name="bank_account_number" x-model="selectedUser.bank_account_number" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 py-3 px-4">
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </template>
                    </div>
                    <div class="bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-700">
                        <button type="submit" :disabled="savingEdit" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-60 disabled:cursor-not-allowed sm:ml-3 sm:w-auto sm:text-sm">
                            Save Changes
                        </button>
                        <button type="button" @click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-600 shadow-sm px-4 py-2 bg-transparent text-base font-medium text-slate-300 hover:text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Cancel
                        </button>
                    </div>
                </form>

                <!-- Tab: Wallet Manager (Separate Form) -->
                <div x-show="!loadingUser && activeTab === 'wallet'" class="bg-slate-800/30 border-t border-slate-700 px-4 py-5 sm:p-6">
                    <h4 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Wallet Management</h4>
                    <div class="bg-slate-900/50 rounded-xl p-4 border border-slate-700">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-sm text-slate-400">Current Balance</p>
                                <p class="text-2xl font-black text-white" x-text="'Rp ' + (selectedUser && selectedUser.wallet ? new Intl.NumberFormat('id-ID').format(selectedUser.wallet.balance) : '0')"></p>
                            </div>
                        </div>
                        
                        <form x-bind:action="selectedUser.id ? '{{ url('admin/users') }}/' + selectedUser.id + '/wallet' : '#'" method="POST" class="space-y-4">
                            @csrf
                            <p class="text-xs font-bold text-slate-500 uppercase">Manual Adjustment</p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <select name="type" class="rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 text-sm py-3 px-4">
                                    <option value="deposit">Deposit (Add)</option>
                                    <option value="withdraw">Withdraw (Deduct)</option>
                                </select>
                                <input type="number" name="amount" placeholder="Amount" required min="1" class="rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 text-sm py-3 px-4">
                                <input type="text" name="description" placeholder="Description / Reason" required class="md:col-span-3 rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 text-sm py-3 px-4">
                                <div class="md:col-span-3 flex justify-end">
                                    <button type="submit" onclick="return confirm('Are you sure you want to adjust this wallet balance?')" class="inline-flex justify-center items-center px-6 py-3 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                                        Process Adjustment
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Transaction History -->
                        <div class="mt-6 pt-4 border-t border-slate-700">
                            <h5 class="text-xs font-bold text-slate-400 uppercase mb-3">Recent Transactions</h5>
                            <div class="overflow-x-auto rounded-lg border border-slate-700">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-800 text-slate-400">
                                        <tr>
                                            <th class="px-3 py-2">Date</th>
                                            <th class="px-3 py-2">Type</th>
                                            <th class="px-3 py-2">Amount</th>
                                            <th class="px-3 py-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-700 text-slate-300 bg-slate-900/30">
                                        <template x-if="loadingTransactions">
                                            <tr>
                                                <td colspan="4" class="px-3 py-4 text-center text-slate-500">
                                                    <div class="flex justify-center items-center gap-2">
                                                        <svg class="animate-spin h-4 w-4 text-slate-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        <span>Loading...</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-if="!loadingTransactions && selectedUser && selectedUser.wallet && selectedUser.wallet.transactions && selectedUser.wallet.transactions.length > 0">
                                            <template x-for="trx in selectedUser.wallet.transactions" :key="trx.id">
                                                <tr>
                                                    <td class="px-3 py-2" x-text="new Date(trx.created_at).toLocaleDateString()"></td>
                                                    <td class="px-3 py-2 uppercase font-bold" x-text="trx.type" :class="trx.type === 'deposit' ? 'text-emerald-400' : 'text-red-400'"></td>
                                                    <td class="px-3 py-2 font-mono" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(trx.amount)"></td>
                                                    <td class="px-3 py-2" x-text="trx.status"></td>
                                                </tr>
                                            </template>
                                        </template>
                                        <template x-if="!loadingTransactions && (!selectedUser || !selectedUser.wallet || !selectedUser.wallet.transactions || selectedUser.wallet.transactions.length === 0)">
                                            <tr>
                                                <td colspan="4" class="px-3 py-4 text-center text-slate-500">No transactions found</td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Create User Modal -->
    <div x-show="createModal" 
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto" 
        aria-labelledby="modal-title" role="dialog" aria-modal="true">
        
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div x-show="createModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" 
                @click="closeCreateModal" aria-hidden="true"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal Panel -->
            <div x-show="createModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 inline-block align-bottom bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-700">
                
                <div class="bg-slate-800/50 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-slate-700">
                    <div class="sm:flex sm:items-center justify-between">
                        <h3 class="text-xl font-bold leading-6 text-white" id="modal-title">
                            Add New User
                        </h3>
                        <button @click="closeCreateModal" class="text-slate-400 hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>

                <form action="{{ route('admin.users.store') }}" method="POST" x-ref="createForm" @submit.prevent="submitCreateUser">
                    @csrf
                    
                    <div class="px-4 py-5 sm:p-6">
                        <div class="space-y-4">
                            <template x-if="Object.keys(createErrors).length">
                                <div class="bg-red-500/10 border border-red-500/30 text-red-300 rounded-xl p-4">
                                    <ul class="list-disc list-inside text-sm space-y-1">
                                        <template x-for="(messages, field) in createErrors" :key="field">
                                            <li x-text="messages && messages.length ? messages[0] : field"></li>
                                        </template>
                                    </ul>
                                </div>
                            </template>
                            
                            <div>
                                <label class="block text-sm font-medium text-slate-300 mb-1">Full Name</label>
                                <input type="text" name="name" x-model="newUser.name" required class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-300 mb-1">Email</label>
                                <input type="email" name="email" x-model="newUser.email" required class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-300 mb-1">Username</label>
                                    <input type="text" name="username" x-model="newUser.username" required class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-300 mb-1">Password</label>
                                    <input type="password" name="password" x-model="newUser.password" required class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-300 mb-1">Role</label>
                                <select name="role" x-model="newUser.role" required class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500">
                                    <option value="runner">Runner</option>
                                    <option value="coach">Coach</option>
                                    <option value="admin">Admin</option>
                                    <option value="eo">Event Organizer</option>
                                </select>
                            </div>

                            <!-- Program Enrollment (Only if Runner) -->
                            <div x-show="newUser.role === 'runner'" x-transition>
                                <label class="block text-sm font-medium text-slate-300 mb-1">Enroll in Program (Optional)</label>
                                <select name="program_id" x-model="newUser.program_id" class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">-- Select Program --</option>
                                    @foreach($programs as $program)
                                        <option value="{{ $program->id }}">{{ $program->title }}</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-slate-500 mt-1">User will be enrolled immediately.</p>
                            </div>

                        </div>
                    </div>
                    <div class="bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-700">
                        <button type="submit" :disabled="savingCreate" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-60 disabled:cursor-not-allowed sm:ml-3 sm:w-auto sm:text-sm">
                            Create User
                        </button>
                        <button type="button" @click="closeCreateModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-600 shadow-sm px-4 py-2 bg-transparent text-base font-medium text-slate-300 hover:text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- WhatsApp Modal -->
    <div x-show="whatsappModal" 
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto" 
        aria-labelledby="modal-title" role="dialog" aria-modal="true">
        
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div x-show="whatsappModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" 
                @click="closeWhatsAppModal" aria-hidden="true"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal Panel -->
            <div x-show="whatsappModal"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative z-10 inline-block align-bottom bg-slate-900 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-700">
                
                <div class="bg-slate-800/50 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-slate-700">
                    <div class="sm:flex sm:items-center justify-between">
                        <h3 class="text-xl font-bold leading-6 text-white" id="modal-title">
                            Kirim WhatsApp
                        </h3>
                        <button @click="closeWhatsAppModal" class="text-slate-400 hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>

                <form @submit.prevent="submitWhatsApp">
                    <div class="px-4 py-5 sm:p-6">
                        <div class="space-y-4">
                            <div class="bg-slate-800/30 border border-slate-700/50 rounded-xl p-3 text-sm text-slate-300">
                                <div class="flex justify-between mb-1">
                                    <span class="text-slate-500">Nama:</span>
                                    <span class="font-bold text-white" x-text="whatsappUserName"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">No. WA:</span>
                                    <span class="font-mono text-white" x-text="whatsappUserPhone || '-'"></span>
                                </div>
                            </div>

                            <template x-if="!whatsappUserPhone">
                                <div class="bg-yellow-500/10 border border-yellow-500/30 text-yellow-400 rounded-xl p-3 text-xs">
                                    Peringatan: User ini tidak memiliki nomor telepon terdaftar. Pesan mungkin tidak dapat dikirim.
                                </div>
                            </template>

                            <template x-if="whatsappError">
                                <div class="bg-red-500/10 border border-red-500/30 text-red-400 rounded-xl p-3 text-xs" x-text="whatsappError"></div>
                            </template>

                            <template x-if="whatsappSuccess">
                                <div class="bg-green-500/10 border border-green-500/30 text-green-400 rounded-xl p-3 text-xs" x-text="whatsappSuccess"></div>
                            </template>

                            <div>
                                <label class="block text-sm font-medium text-slate-300 mb-1">Pesan WhatsApp</label>
                                <textarea x-model="whatsappMessage" required rows="4" placeholder="Tulis pesan kustom di sini..."
                                    class="w-full rounded-xl bg-slate-800 border-slate-700 text-white focus:border-blue-500 focus:ring-blue-500 outline-none resize-none p-3 text-sm"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-800/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-700">
                        <button type="submit" :disabled="whatsappLoading || !whatsappUserPhone" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2 bg-green-600 text-base font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50 disabled:cursor-not-allowed sm:ml-3 sm:w-auto sm:text-sm">
                            <span x-show="!whatsappLoading">Kirim Pesan</span>
                            <span x-show="whatsappLoading">Mengirim...</span>
                        </button>
                        <button type="button" @click="closeWhatsAppModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-600 shadow-sm px-4 py-2 bg-transparent text-base font-medium text-slate-300 hover:text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Grant Reward Modal -->
    <div x-show="rewardModal"
        style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="rewardModal"
                class="fixed inset-0 bg-slate-950/85 transition-opacity"
                @click="closeRewardModal" aria-hidden="true"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="rewardModal"
                class="relative z-10 inline-block align-bottom bg-slate-900 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-800">
                <div class="bg-slate-950 px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                            Beri Hadiah User Teraktif
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Kirim saldo dompet atau Run Points sebagai apresiasi.</p>
                    </div>
                    <button type="button" @click="closeRewardModal" class="text-slate-400 hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form @submit.prevent="submitReward">
                    <div class="px-5 py-5 space-y-4">
                        <div class="bg-slate-950 border border-slate-800 rounded-md p-3.5 text-sm">
                            <div class="font-semibold text-white" x-text="rewardUser.name"></div>
                            <div class="text-xs text-slate-400" x-text="rewardUser.email"></div>
                            <div class="grid grid-cols-2 gap-3 mt-3 pt-3 border-t border-slate-800 text-xs">
                                <div>
                                    <span class="text-slate-400">Run Points Saat Ini</span>
                                    <div class="font-mono font-bold text-white mt-0.5 tabular-nums" x-text="new Intl.NumberFormat('id-ID').format(rewardUser.run_points || 0) + ' pts'"></div>
                                </div>
                                <div>
                                    <span class="text-slate-400">Saldo Dompet Saat Ini</span>
                                    <div class="font-mono font-bold text-lime-400 mt-0.5 tabular-nums" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(rewardUser.wallet_balance || 0)"></div>
                                </div>
                            </div>
                        </div>

                        <template x-if="rewardError">
                            <div class="bg-red-500/15 border border-red-500/40 text-red-300 rounded-md p-3 text-xs" x-text="rewardError"></div>
                        </template>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-sm font-medium text-slate-200">Hadiah Saldo Dompet (Rp)</label>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="rewardWalletAmount = 25000" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-mono">25rb</button>
                                    <button type="button" @click="rewardWalletAmount = 50000" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-mono">50rb</button>
                                    <button type="button" @click="rewardWalletAmount = 100000" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-mono">100rb</button>
                                </div>
                            </div>
                            <input type="number" min="0" step="1000" x-model.number="rewardWalletAmount"
                                class="w-full rounded-md bg-slate-950 border border-slate-800 text-white px-3 py-2 text-sm font-mono focus:border-neon focus:outline-none"
                                placeholder="0">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-sm font-medium text-slate-200">Hadiah Run Points</label>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="rewardPoints = 100" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-mono">+100</button>
                                    <button type="button" @click="rewardPoints = 250" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-mono">+250</button>
                                    <button type="button" @click="rewardPoints = 500" class="px-2 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-mono">+500</button>
                                </div>
                            </div>
                            <input type="number" min="0" step="10" x-model.number="rewardPoints"
                                class="w-full rounded-md bg-slate-950 border border-slate-800 text-white px-3 py-2 text-sm font-mono focus:border-neon focus:outline-none"
                                placeholder="0">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-200 mb-1.5">Catatan / Nama Hadiah</label>
                            <input type="text" required maxlength="200" x-model="rewardNote"
                                class="w-full rounded-md bg-slate-950 border border-slate-800 text-white px-3 py-2 text-sm focus:border-neon focus:outline-none"
                                placeholder="Misal: Reward User Teraktif Periode Desember">
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                            <input type="checkbox" x-model="rewardSendNotification" class="rounded border-slate-700 bg-slate-950 text-neon focus:ring-0">
                            <span>Kirim notifikasi in-app ke penerima</span>
                        </label>
                    </div>

                    <div class="bg-slate-950 px-5 py-3.5 flex flex-row-reverse gap-2 border-t border-slate-800">
                        <button type="submit" :disabled="rewardLoading"
                            class="inline-flex justify-center rounded-md px-4 py-2 bg-neon text-slate-950 text-sm font-semibold hover:bg-white transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            <span x-show="!rewardLoading">Kirim Hadiah</span>
                            <span x-show="rewardLoading">Memproses...</span>
                        </button>
                        <button type="button" @click="closeRewardModal"
                            class="inline-flex justify-center rounded-md border border-slate-700 px-4 py-2 bg-slate-900 text-sm font-medium text-slate-200 hover:text-white hover:bg-slate-800 transition-colors">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection

@push('styles')
<style>
    [x-cloak] { display: none !important; }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('alpine:init', function() {
        Alpine.data('userManagementComponent', function() {
            return {
                showModal: false, 
                createModal: false,
                whatsappModal: false,
                whatsappMessage: '',
                whatsappUserId: null,
                whatsappUserName: '',
                whatsappUserPhone: '',
                whatsappLoading: false,
                whatsappError: '',
                whatsappSuccess: '',
                rewardModal: false,
                rewardUser: { id: null, name: '', email: '', run_points: 0, wallet_balance: 0 },
                rewardWalletAmount: 0,
                rewardPoints: 0,
                rewardNote: 'Apresiasi User Teraktif RuangLari',
                rewardSendNotification: true,
                rewardLoading: false,
                rewardError: '',
                rewardBanner: '',
                isLoading: false,
                loadingTransactions: false,
                loadingUser: false,
                savingCreate: false,
                savingEdit: false,
                isDisablingWa: false,
                waActiveCount: {{ (int) ($stats['wa_active'] ?? 0) }},
                createErrors: {},
                editErrors: {},
                activeMode: '{{ $tab ?? 'all' }}',
                searchQuery: '{{ request('q') }}',
                filterRole: '{{ $roleFilter ?? request('role', 'all') }}',
                filterStatus: '{{ request('status', 'all') }}',
                filterSort: '{{ $sort ?? (($tab ?? 'all') === 'top_active' ? 'score' : 'latest') }}',
                filterPeriod: '{{ $period ?? 'all' }}',
                activeTab: 'profile',
                listAbortController: null,
                listRequestSeq: 0,
                walletTransactionsUserId: null,
                
                selectedUser: {
                    id: null,
                    name: '',
                    username: '',
                    email: '',
                    phone: '',
                    gender: '',
                    address: '',
                    avatar: '',
                    banner: '',
                    pb_5k: '',
                    pb_10k: '',
                    pb_hm: '',
                    pb_fm: '',
                    strava_url: '',
                    instagram_url: '',
                    facebook_url: '',
                    tiktok_url: '',
                    bank_name: '',
                    bank_account_name: '',
                    bank_account_number: '',
                    role: 'runner',
                    is_active: 0,
                    date_of_birth: '',
                    program_id: null,
                    wallet: { balance: 0, transactions: [] }
                },

                getBlankUser() {
                    return {
                        id: null,
                        name: '',
                        username: '',
                        email: '',
                        phone: '',
                        gender: '',
                        address: '',
                        avatar: '',
                        banner: '',
                        pb_5k: '',
                        pb_10k: '',
                        pb_hm: '',
                        pb_fm: '',
                        strava_url: '',
                        instagram_url: '',
                        facebook_url: '',
                        tiktok_url: '',
                        bank_name: '',
                        bank_account_name: '',
                        bank_account_number: '',
                        role: 'runner',
                        is_active: 0,
                        date_of_birth: '',
                        program_id: null,
                        wallet: { balance: 0, transactions: [] }
                    };
                },

                newUser: {
                    name: '',
                    email: '',
                    username: '',
                    password: '',
                    role: 'runner',
                    program_id: ''
                },

                init() {
                    this.initPaginationListener();
                    this.$watch('activeTab', (tab) => {
                        if (tab === 'wallet') this.ensureWalletTransactionsLoaded();
                    });
                },

                switchMode(mode) {
                    if (this.activeMode === mode) return;
                    this.activeMode = mode;
                    if (mode === 'top_active') {
                        if (this.filterSort === 'latest') {
                            this.filterSort = 'score';
                        }
                        if (this.filterRole === 'all') {
                            this.filterRole = 'non_admin';
                        }
                    } else if (mode === 'all') {
                        if (this.filterSort === 'score') {
                            this.filterSort = 'latest';
                        }
                        if (this.filterRole === 'non_admin') {
                            this.filterRole = 'all';
                        }
                    }
                    this.fetchUsers();
                },

                async fetchUsers(url = null) {
                    if (typeof url !== 'string') url = null;

                    if (this.listAbortController) {
                        this.listAbortController.abort();
                    }
                    this.listAbortController = new AbortController();
                    const currentSeq = ++this.listRequestSeq;

                    this.isLoading = true;
                    const params = new URLSearchParams({
                        tab: this.activeMode || 'all',
                        q: this.searchQuery || '',
                        role: this.filterRole || 'all',
                        status: this.filterStatus || 'all',
                        sort: this.filterSort || 'latest',
                        period: this.filterPeriod || 'all'
                    });

                    try {
                        const baseEndpoint = '{{ route('admin.users.index') }}';
                        let requestUrl = `${baseEndpoint}?${params.toString()}`;
                        if (url) {
                            const parsed = new URL(url, window.location.origin);
                            params.forEach((value, key) => parsed.searchParams.set(key, value));
                            requestUrl = parsed.toString();
                        }

                        const res = await fetch(requestUrl, {
                            signal: this.listAbortController.signal,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Cache-Control': 'no-cache'
                            }
                        });

                        if (!res.ok) throw new Error('Network response was not ok');

                        const html = await res.text();
                        if (currentSeq !== this.listRequestSeq) return;
                        const container = document.getElementById('users-table-container');
                        if (container) {
                            container.innerHTML = html;
                        }
                        if (window.history && window.history.replaceState) {
                            const cleanUrl = `${baseEndpoint}?${params.toString()}`;
                            window.history.replaceState({}, '', cleanUrl);
                        }
                    } catch (error) {
                        if (error && error.name === 'AbortError') return;
                        console.error('Error fetching users:', error);
                    } finally {
                        if (currentSeq !== this.listRequestSeq) return;
                        this.isLoading = false;
                    }
                },

                initPaginationListener() {
                    const container = document.getElementById('users-table-container');
                    if (!container) return;
                    
                    container.addEventListener('click', (e) => {
                        const link = e.target.closest('a.page-link, .pagination a');
                        if (link && container.contains(link)) {
                            e.preventDefault();
                            const href = link.getAttribute('href');
                            if (href && href !== '#') {
                                this.fetchUsers(href);
                            }
                        }
                    });
                },

                ensureWalletTransactionsLoaded() {
                    const userId = this.selectedUser && this.selectedUser.id ? this.selectedUser.id : null;
                    if (!userId) return;
                    if (this.walletTransactionsUserId === userId) return;
                    this.fetchTransactions(userId);
                },

                normalizeUser(user) {
                    const base = this.getBlankUser();
                    const normalized = {
                        ...base,
                        ...user,
                        name: (user && user.name) || '',
                        username: (user && user.username) || '',
                        email: (user && user.email) || '',
                        phone: (user && user.phone) || '',
                        gender: (user && user.gender) || '',
                        address: (user && user.address) || '',
                        pb_5k: (user && user.pb_5k) || '',
                        pb_10k: (user && user.pb_10k) || '',
                        pb_hm: (user && user.pb_hm) || '',
                        pb_fm: (user && user.pb_fm) || '',
                        strava_url: (user && user.strava_url) || '',
                        instagram_url: (user && user.instagram_url) || '',
                        facebook_url: (user && user.facebook_url) || '',
                        tiktok_url: (user && user.tiktok_url) || '',
                        bank_name: (user && user.bank_name) || '',
                        bank_account_name: (user && user.bank_account_name) || '',
                        bank_account_number: (user && user.bank_account_number) || ''
                    };

                    if (normalized.bank_account && typeof normalized.bank_account === 'object') {
                        normalized.bank_name = normalized.bank_name || normalized.bank_account.bank_name || '';
                        normalized.bank_account_name = normalized.bank_account_name || normalized.bank_account.account_name || '';
                        normalized.bank_account_number = normalized.bank_account_number || normalized.bank_account.account_number || '';
                    }

                    normalized.wallet = normalized.wallet || { balance: 0, transactions: [] };

                    if (normalized.avatar) normalized.avatar = String(normalized.avatar).replace(/^\/?storage\//, '');
                    if (normalized.banner) normalized.banner = String(normalized.banner).replace(/^\/?storage\//, '');

                    if (normalized.date_of_birth) {
                        normalized.date_of_birth = String(normalized.date_of_birth).split('T')[0];
                    }

                    return normalized;
                },

                getUserAvatarUrl(user) {
                    if (!user) return '{{ asset('images/default-male.svg') }}';
                    if (user.avatar_url) return user.avatar_url;
                    if (!user.avatar) {
                        return user.gender === 'female' ? '{{ asset('images/default-female.svg') }}' : '{{ asset('images/default-male.svg') }}';
                    }
                    const avatar = String(user.avatar).trim();
                    if (avatar.startsWith('http://') || avatar.startsWith('https://')) {
                        return avatar;
                    }
                    if (avatar.startsWith('images/')) {
                        return '/' + avatar;
                    }
                    const clean = avatar.replace(/^\/?storage\//, '').replace(/^\//, '');
                    return '/storage/' + clean;
                },

                async copyLoginToken(userId, userName) {
                    try {
                        const response = await fetch(`/admin/users/${userId}/login-token`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        });
                        const data = await response.json();
                        if (data.success && data.login_url) {
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                await navigator.clipboard.writeText(data.login_url);
                                alert(`Link Login Token untuk "${userName}" telah disalin ke clipboard!\n\nLink berlaku 30 hari:\n${data.login_url}`);
                            } else {
                                prompt(`Link Login Token untuk "${userName}" (berlaku 30 hari):`, data.login_url);
                            }
                        } else {
                            alert(data.message || 'Gagal membuat link login token.');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Terjadi kesalahan koneksi.');
                    }
                },

                async disableAllWaNotify() {
                    const count = this.waActiveCount;
                    const confirmText = count > 0
                        ? `Apakah Anda yakin ingin menonaktifkan notifikasi WhatsApp untuk SEMUA pengguna?\n\nSaat ini terdapat ${count} pengguna yang mengaktifkan WhatsApp Notify. Semua notifikasi WhatsApp harian akan dinonaktifkan.`
                        : 'Saat ini tidak ada pengguna dengan notifikasi WhatsApp aktif. Tetap jalankan reset ke seluruh pengguna?';

                    if (!confirm(confirmText)) {
                        return;
                    }

                    this.isDisablingWa = true;
                    try {
                        const csrfMeta = document.querySelector('meta[name=csrf-token]');
                        const token = csrfMeta ? csrfMeta.getAttribute('content') : '{{ csrf_token() }}';

                        const res = await fetch('{{ route('admin.users.disable-all-wa') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({})
                        });

                        const data = await res.json();
                        if (res.ok && data.success) {
                            alert(data.message || 'Notifikasi WhatsApp untuk semua pengguna berhasil dinonaktifkan.');
                            window.location.reload();
                        } else {
                            alert((data && data.message) || 'Gagal menonaktifkan notifikasi WhatsApp.');
                        }
                    } catch (err) {
                        console.error('Error disabling all WA notify:', err);
                        alert('Terjadi kesalahan koneksi saat menonaktifkan notifikasi WhatsApp.');
                    } finally {
                        this.isDisablingWa = false;
                    }
                },

                async openModal(userId) {
                    this.showModal = true;
                    this.loadingUser = true;
                    this.selectedUser = this.getBlankUser();
                    this.activeTab = 'profile';
                    this.walletTransactionsUserId = null;
                    this.editErrors = {};

                    try {
                        const res = await fetch(`{{ url('admin/users') }}/${userId}`, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Cache-Control': 'no-cache'
                            }
                        });
                        
                        if (!res.ok) throw new Error('Failed to fetch user');
                        
                        const user = await res.json();
                        
                        this.selectedUser = this.normalizeUser(user);

                    } catch (error) {
                        console.error(error);
                        alert('Failed to load user data');
                        this.showModal = false;
                    } finally {
                        this.loadingUser = false;
                    }
                },

                async submitCreateUser() {
                    this.createErrors = {};
                    const form = this.$refs.createForm;
                    if (!form) return;

                    this.savingCreate = true;
                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Cache-Control': 'no-cache'
                            },
                            body: new FormData(form)
                        });

                        if (res.status === 422) {
                            const data = await res.json();
                            this.createErrors = data.errors || {};
                            return;
                        }

                        if (!res.ok) throw new Error('Failed to create user');

                        this.closeCreateModal();
                        this.fetchUsers();
                    } catch (error) {
                        console.error(error);
                        alert('Failed to create user');
                    } finally {
                        this.savingCreate = false;
                    }
                },

                async submitEditUser() {
                    this.editErrors = {};
                    const userId = this.selectedUser && this.selectedUser.id ? this.selectedUser.id : null;
                    const form = this.$refs.editForm;
                    if (!userId || !form) return;

                    this.savingEdit = true;
                    try {
                        const endpoint = `{{ url('admin/users') }}/${userId}`;
                        const res = await fetch(endpoint, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Cache-Control': 'no-cache'
                            },
                            body: new FormData(form)
                        });

                        if (res.status === 422) {
                            const data = await res.json();
                            this.editErrors = data.errors || {};
                            return;
                        }

                        if (!res.ok) throw new Error('Failed to update user');

                        const data = await res.json();
                        this.selectedUser = this.normalizeUser(data.user);
                        this.fetchUsers();
                        this.closeModal();
                    } catch (error) {
                        console.error(error);
                        alert('Failed to update user');
                    } finally {
                        this.savingEdit = false;
                    }
                },

                async fetchTransactions(userId) {
                    this.loadingTransactions = true;
                    try {
                        const res = await fetch(`{{ url('admin/users') }}/${userId}/transactions`, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Cache-Control': 'no-cache'
                            }
                        });
                        if (!res.ok) throw new Error('Failed to fetch transactions');
                        const data = await res.json();
                        if (this.selectedUser && this.selectedUser.id === userId && this.selectedUser.wallet) {
                            this.selectedUser.wallet.transactions = data.transactions;
                        }
                        this.walletTransactionsUserId = userId;
                    } catch (error) {
                        console.error('Error fetching transactions:', error);
                    } finally {
                        this.loadingTransactions = false;
                    }
                },

                closeModal() {
                    this.showModal = false;
                    setTimeout(() => {
                        this.selectedUser = this.getBlankUser();
                        this.activeTab = 'profile';
                        this.walletTransactionsUserId = null;
                        this.editErrors = {};
                    }, 300);
                },
                openCreateModal() {
                    this.createModal = true;
                    this.createErrors = {};
                },
                closeCreateModal() {
                    this.createModal = false;
                    this.createErrors = {};
                    this.newUser = {
                        name: '',
                        email: '',
                        username: '',
                        password: '',
                        role: 'runner',
                        program_id: ''
                    };
                },
                openWhatsAppModal(userId, userName, userPhone) {
                    this.whatsappUserId = userId;
                    this.whatsappUserName = userName;
                    this.whatsappUserPhone = (userPhone && userPhone !== 'null' && userPhone !== 'undefined') ? String(userPhone).trim() : '';
                    this.whatsappMessage = '';
                    this.whatsappError = '';
                    this.whatsappSuccess = '';
                    this.whatsappModal = true;
                },
                closeWhatsAppModal() {
                    this.whatsappModal = false;
                },
                openRewardModal(user) {
                    this.rewardUser = {
                        id: user.id,
                        name: user.name || '',
                        email: user.email || '',
                        run_points: Number(user.run_points || 0),
                        wallet_balance: Number(user.wallet_balance || 0)
                    };
                    this.rewardWalletAmount = 50000;
                    this.rewardPoints = 100;
                    this.rewardNote = 'Apresiasi User Teraktif RuangLari';
                    this.rewardSendNotification = true;
                    this.rewardError = '';
                    this.rewardModal = true;
                },
                closeRewardModal() {
                    this.rewardModal = false;
                    this.rewardError = '';
                },
                async submitReward() {
                    if (!this.rewardUser || !this.rewardUser.id) return;
                    const walletVal = Number(this.rewardWalletAmount || 0);
                    const pointsVal = Number(this.rewardPoints || 0);
                    if (walletVal <= 0 && pointsVal <= 0) {
                        this.rewardError = 'Isi minimal nominal saldo dompet atau Run Points lebih dari 0.';
                        return;
                    }
                    if (!this.rewardNote || !this.rewardNote.trim()) {
                        this.rewardError = 'Catatan hadiah wajib diisi.';
                        return;
                    }

                    this.rewardLoading = true;
                    this.rewardError = '';
                    try {
                        const csrfMeta = document.querySelector('meta[name=csrf-token]');
                        const token = csrfMeta ? csrfMeta.getAttribute('content') : '';

                        const res = await fetch(`{{ url('admin/users') }}/${this.rewardUser.id}/reward`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                wallet_amount: walletVal,
                                points: pointsVal,
                                note: this.rewardNote.trim(),
                                send_notification: !!this.rewardSendNotification
                            })
                        });

                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.rewardError = (data && data.message) || 'Gagal mengirim hadiah.';
                            return;
                        }

                        this.rewardBanner = data.message || 'Hadiah berhasil dikirim.';
                        this.closeRewardModal();
                        await this.fetchUsers();
                    } catch (err) {
                        console.error(err);
                        this.rewardError = 'Terjadi kesalahan koneksi saat mengirim hadiah.';
                    } finally {
                        this.rewardLoading = false;
                    }
                },
                async submitWhatsApp() {
                    if (!this.whatsappMessage.trim()) {
                        this.whatsappError = 'Pesan tidak boleh kosong.';
                        return;
                    }

                    this.whatsappLoading = true;
                    this.whatsappError = '';
                    this.whatsappSuccess = '';

                    try {
                        const csrfMeta = document.querySelector('meta[name=csrf-token]');
                        const token = csrfMeta ? csrfMeta.getAttribute('content') : '';

                        const res = await fetch(
                            `/admin/users/${this.whatsappUserId}/send-whatsapp`,
                            {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': token,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    message: this.whatsappMessage
                                })
                            }
                        );

                        const data = await res.json();

                        if (res.ok && data.success) {
                            this.whatsappSuccess =
                                data.message || 'Pesan berhasil dikirim!';

                            setTimeout(() => {
                                this.closeWhatsAppModal();
                            }, 1500);
                        } else {
                            this.whatsappError =
                                data.message || 'Gagal mengirim pesan.';
                        }
                    } catch (err) {
                        console.error(err);
                        this.whatsappError = 'Terjadi kesalahan koneksi.';
                    } finally {
                        this.whatsappLoading = false;
                    }
                }
            };
        });
    });
    // Global Error Handling for better debugging
    window.addEventListener('unhandledrejection', function(event) {
        console.warn('Unhandled promise rejection:', event.reason);
        // Prevent silent failures in some browsers
        event.preventDefault(); 
    });

    window.addEventListener('error', function(event) {
        // Catch specific Alpine.js errors or other common JS errors
        console.error('Global error caught:', event.message, event.filename, event.lineno);
    });

    // WA Notify toggle (decoupled from Alpine; uses event delegation so it
    // keeps working after the table is re-rendered via fetchUsers()).
    (function () {
        function bindWaToggle() {
            var container = document.getElementById('users-table-container');
            if (!container || container.dataset.waBound === '1') return;
            container.dataset.waBound = '1';

            container.addEventListener('click', function (e) {
                var wlBtn = e.target.closest('.wa-whitelist-toggle');
                if (wlBtn && container.contains(wlBtn)) {
                    e.preventDefault();
                    if (wlBtn.dataset.busy === '1') return;
                    wlBtn.dataset.busy = '1';

                    var url = wlBtn.dataset.url;
                    var token = '';
                    var meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) token = meta.getAttribute('content') || '';

                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({})
                    })
                    .then(function (res) {
                        return res.json().then(function (data) {
                            if (!res.ok || !data.success) {
                                throw new Error((data && data.message) || 'Gagal mengubah status whitelist.');
                            }
                            window.location.reload();
                        });
                    })
                    .catch(function (err) {
                        console.error('WA whitelist error:', err);
                        alert(err.message || 'Terjadi kesalahan.');
                    })
                    .finally(function () {
                        wlBtn.dataset.busy = '0';
                    });
                    return;
                }

                var btn = e.target.closest('.wa-toggle');
                if (!btn || !container.contains(btn)) return;
                e.preventDefault();

                if (btn.dataset.busy === '1') return;
                btn.dataset.busy = '1';

                var url = btn.dataset.url;
                var token = '';
                var meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) token = meta.getAttribute('content') || '';

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({})
                })
                .then(function (res) {
                    return res.json().then(function (data) {
                        if (!res.ok || !data.success) {
                            throw new Error((data && data.message) || 'Gagal mengubah status WhatsApp.');
                        }
                        var on = !!data.is_receive_wa;
                        btn.dataset.state = on ? '1' : '0';
                        btn.classList.toggle('bg-lime-500', on);
                        btn.classList.toggle('bg-slate-600', !on);
                        btn.title = on ? 'Notifikasi WA Aktif' : 'Notifikasi WA Mati';
                        var knob = btn.querySelector('.wa-knob');
                        if (knob) {
                            knob.classList.toggle('translate-x-4', on);
                            knob.classList.toggle('translate-x-0.5', !on);
                        }
                    });
                })
                .catch(function (err) {
                    console.error('WA toggle error:', err);
                    alert(err.message || 'Terjadi kesalahan.');
                })
                .finally(function () {
                    btn.dataset.busy = '0';
                });
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindWaToggle);
        } else {
            bindWaToggle();
        }
    })();
</script>
@endpush
