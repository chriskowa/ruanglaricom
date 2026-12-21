@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Daftar Coach')

@section('content')
<div class="pt-0 pb-10 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6 font-sans">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-800 pb-6">
        <div>
            <p class="text-xs text-slate-400 mb-1">Komunitas Pelatih</p>
            <h1 class="text-2xl font-bold text-white">Daftar Coach</h1>
            <p class="text-xs text-slate-300 mt-1">Jelajahi pelatih terdaftar dan program latihan mereka di RuangLari.</p>
        </div>
    </div>

    @if($users->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach($users as $user)
                <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between text-center space-y-4">
                    <div class="space-y-2.5">
                        <img src="{{ $user->avatar ? (str_starts_with($user->avatar, 'http') ? $user->avatar : (str_starts_with($user->avatar, '/storage') ? asset(ltrim($user->avatar, '/')) : asset('storage/' . $user->avatar))) : asset('images/profile/17.jpg') }}"
                             class="w-20 h-20 rounded-full object-cover border border-slate-700 mx-auto"
                             alt="{{ $user->name }}">
                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-white truncate">{{ $user->name }}</h2>
                            <p class="text-xs text-slate-400 truncate mt-0.5">{{ $user->email }}</p>
                            @if($user->city)
                                <p class="text-xs text-slate-300 mt-1 truncate">{{ $user->city->name }}, {{ $user->city->province->name }}</p>
                            @endif
                        </div>

                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-medium uppercase bg-slate-800 border border-slate-700 text-slate-200">
                                {{ ucfirst($user->role) }}
                            </span>
                            @if($user->package_tier)
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium uppercase bg-lime-950 border border-lime-800 text-lime-300">
                                    {{ ucfirst($user->package_tier) }}
                                </span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-300 font-mono tabular-nums">
                            <strong class="text-white">{{ $user->programs->count() }}</strong> Program
                        </p>
                    </div>

                    <div class="flex items-center justify-center gap-1.5 flex-wrap pt-3 border-t border-slate-800">
                        @if(auth()->id() !== $user->id)
                            @if(auth()->user()->isFollowing($user))
                                <form action="{{ route('unfollow', $user) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-medium transition">
                                        Unfollow
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('follow', $user) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-md bg-neon text-dark hover:brightness-110 text-xs font-bold transition">
                                        Follow
                                    </button>
                                </form>
                            @endif

                            @if(auth()->user()->role !== 'eo')
                                <a href="{{ route('chat.show', $user) }}" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 hover:text-white text-xs font-medium transition">
                                    Chat
                                </a>
                            @endif
                        @endif

                        <a href="{{ route('profile.show') }}?user={{ $user->id }}" class="px-2.5 py-1.5 rounded-md bg-slate-950 hover:bg-slate-800 border border-slate-800 text-slate-200 hover:text-white text-xs font-medium transition">
                            Profil
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        @if($users->hasPages())
            <div class="pt-4 border-t border-slate-800">
                {{ $users->links() }}
            </div>
        @endif
    @else
        <div class="bg-slate-900 border border-dashed border-slate-800 rounded-lg p-10 text-center">
            <p class="text-xs text-slate-400">Tidak ada coach ditemukan.</p>
        </div>
    @endif
</div>
@endsection
