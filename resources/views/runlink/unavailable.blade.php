<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RunLink Tidak Tersedia | RuangLari</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-200 flex items-center justify-center p-6">
    <div class="max-w-md w-full rounded-lg bg-slate-900 border border-slate-800 p-6 text-center space-y-4">
        <div class="text-xs font-mono text-slate-400">RUNLINK</div>
        <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
            Halaman Tidak Tersedia
        </h1>
        <p class="text-sm text-slate-300">
            Halaman RunLink ini sedang dinonaktifkan sementara oleh pemilik atau tim moderasi RuangLari.
        </p>
        <a href="{{ url('/') }}" class="inline-block px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition">
            Kembali ke RuangLari
        </a>
    </div>
</body>
</html>
