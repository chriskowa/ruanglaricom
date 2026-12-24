<!doctype html>
<html lang="id" data-rl-theme="{{ $theme['key'] }}" data-rl-mode="{{ $theme['mode'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Self Coaching · Ruang Lari</title>
    @vite('resources/css/app.css')
    <style>
        html, body { margin:0; padding:0; width:100%; height:100%; height:100dvh; overflow:hidden; }
        body { display:flex; flex-direction:column; background:var(--rl-bg); color:var(--rl-text); font-family:var(--rl-font-body, sans-serif) }
        header { flex:0 0 auto; display:flex; align-items:center; flex-wrap:wrap; gap:4px 16px; padding:6px clamp(12px,3vw,40px); border-bottom:1px solid var(--rl-border); font-size:14px }
        header a, header button { display:inline-flex; align-items:center; min-height:40px; color:inherit; text-decoration:underline; text-underline-offset:4px; touch-action:manipulation }
        header :focus-visible { outline:2px solid currentColor; outline-offset:3px }
        header strong { margin-right:auto; font-family:var(--rl-font-heading,sans-serif) }
        .lang-switch { display:inline-flex; align-items:center; border:1px solid var(--rl-border); border-radius:6px; overflow:hidden; flex:0 0 auto }
        .lang-switch a { min-height:32px; padding:0 10px; font-size:12px; font-weight:700; text-decoration:none; letter-spacing:.04em }
        .lang-switch a[aria-current="true"] { background:var(--rl-text); color:var(--rl-bg) }
        #status { font-size:13px }
        #retry[hidden] { display:none }
        .reader-wrap { position:relative; flex:1 1 auto; min-height:0; width:100%; overflow:auto; -webkit-overflow-scrolling:touch; background:white }
        iframe { display:block; border:0; width:100%; height:100%; background:white }
        @media (max-width:520px) { header { gap:0 10px } #status { flex-basis:100%; padding-bottom:4px } }
    </style>
</head>
<body>
<header>
    <a href="{{ route($dashboard) }}">← Dashboard</a>
    <strong>Self Coaching</strong>
    @if($hasEnglish ?? false)
    <nav class="lang-switch" aria-label="Bahasa buku">
        <a href="{{ route('self-coaching.index', ['lang' => 'id']) }}" @if(($lang ?? 'id') === 'id') aria-current="true" @endif>ID</a>
        <a href="{{ route('self-coaching.index', ['lang' => 'en']) }}" @if(($lang ?? 'id') === 'en') aria-current="true" @endif>EN</a>
    </nav>
    @endif
    <span id="status" role="status">{{ ($lang ?? 'id') === 'en' ? 'Opening book…' : 'Membuka buku…' }}</span>
    <button id="retry" type="button" hidden>{{ ($lang ?? 'id') === 'en' ? 'Retry' : 'Coba lagi' }}</button>
</header>
<div class="reader-wrap">
    <iframe id="reader" title="Buku dan program latihan pribadi"
            sandbox="allow-same-origin allow-scripts allow-forms allow-downloads allow-modals allow-popups allow-popups-to-escape-sandbox"></iframe>
</div>
<script>
(() => {
    const frame = document.querySelector('#reader');
    const status = document.querySelector('#status');
    const retry = document.querySelector('#retry');
    let revision = Number(@js($revision));
    let pending = null, saving = false, conflict = false, timer;
    let last = @js($snapshot);

    async function flush() {
        if (!pending || saving || conflict) return;
        const snapshot = pending;
        saving = true;
        retry.hidden = true;
        status.textContent = 'Menyimpan…';
        try {
            const response = await fetch(@js(route('self-coaching.update', [], false)), {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ revision, snapshot }),
                signal: AbortSignal.timeout(25000),
            });
            if (response.status === 409) {
                conflict = true;
                status.textContent = 'Data berubah di tab lain. Ekspor lewat Data sebelum memuat ulang.';
                return;
            }
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (result.revision !== revision + 1) throw new Error();
            revision = result.revision;
            last = snapshot;
            if (pending === snapshot) pending = null;
            status.textContent = 'Tersimpan di akun';
        } catch {
            status.textContent = 'Belum tersimpan. Periksa koneksi atau ekspor lewat Data.';
            retry.hidden = false;
        } finally {
            saving = false;
            if (pending && pending !== snapshot && retry.hidden && !conflict) flush();
        }
    }
    retry.onclick = flush;
    window.addEventListener('online', flush);
    window.addEventListener('beforeunload', event => {
        if (pending) { event.preventDefault(); event.returnValue = ''; }
    });
    document.addEventListener('visibilitychange', () => { if (document.hidden) flush(); });
    window.addEventListener('pageshow', e => { if (e.persisted && !pending) location.reload(); });

    // Only this private channel may send updates from the sandboxed reader.
    const channel = new MessageChannel();
    channel.port1.onmessage = ({data}) => {
        if (data === 'ready') {
            status.textContent = revision ? 'Tersimpan di akun' : 'Pribadi · Simpan otomatis';
            return;
        }
        if (typeof data !== 'string' || (data === last && !pending)) return;
        pending = data;
        if (conflict) return;
        status.textContent = 'Perubahan belum tersimpan';
        clearTimeout(timer);
        timer = setTimeout(flush, 450);
    };
    const html = @js($reader);
    const url = URL.createObjectURL(new Blob([html], {type:'text/html;charset=utf-8'}));
    frame.addEventListener('load', () => {
        frame.contentWindow.postMessage(last, window.location.origin, [channel.port2]);
    }, {once:true});
    window.addEventListener('pagehide', () => URL.revokeObjectURL(url), {once:true});
    frame.src = url;
})();
</script>
</body>
</html>

