{{-- Share Modal Component (RuangLari 2027 Solid Modal) --}}
<div id="mp-share-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 hidden" onclick="if(event.target===this) closeShareModal();">
    <div class="rl27-tool-card max-w-sm w-full mx-4 relative">
        <button type="button"
                onclick="closeShareModal()"
                aria-label="Tutup"
                class="absolute top-4 right-4 w-8 h-8 rounded-md border border-[var(--rl27-line)] flex items-center justify-center text-base font-bold cursor-pointer"
                style="background: var(--rl27-card-2); color: var(--rl27-secondary);">
            &times;
        </button>

        <div class="pr-8 mb-4">
            <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Share Listing</span>
            <h3 class="text-base font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">Bagikan Tautan</h3>
            <p id="mp-share-title" class="text-xs truncate mt-0.5" style="color: var(--rl27-muted);">Produk Marketplace</p>
        </div>

        <div class="grid grid-cols-4 gap-2 my-4">
            <a id="mp-share-wa" href="#" target="_blank" rel="noopener noreferrer" class="rl27-surface-sub flex flex-col items-center gap-1.5 p-3 hover:border-[var(--rl27-accent-text)] transition">
                <i class="fa-brands fa-whatsapp text-xl rl27-wa-icon"></i>
                <span class="text-[10px] font-bold" style="color: var(--rl27-text);">WhatsApp</span>
            </a>
            <a id="mp-share-fb" href="#" target="_blank" rel="noopener noreferrer" class="rl27-surface-sub flex flex-col items-center gap-1.5 p-3 hover:border-[var(--rl27-accent-text)] transition">
                <i class="fa-brands fa-facebook text-xl rl27-fb-icon"></i>
                <span class="text-[10px] font-bold" style="color: var(--rl27-text);">Facebook</span>
            </a>
            <a id="mp-share-tw" href="#" target="_blank" rel="noopener noreferrer" class="rl27-surface-sub flex flex-col items-center gap-1.5 p-3 hover:border-[var(--rl27-accent-text)] transition">
                <i class="fa-brands fa-x-twitter text-xl" style="color: var(--rl27-text);"></i>
                <span class="text-[10px] font-bold" style="color: var(--rl27-text);">X</span>
            </a>
            <button type="button" onclick="copyShareLink()" class="rl27-surface-sub flex flex-col items-center gap-1.5 p-3 hover:border-[var(--rl27-accent-text)] transition cursor-pointer">
                <i class="fa-solid fa-link text-xl" style="color: var(--rl27-accent-text);"></i>
                <span class="text-[10px] font-bold" style="color: var(--rl27-text);">Salin</span>
            </button>
        </div>

        <div class="flex gap-2 mt-2">
            <input id="mp-share-url-input" type="text" readonly class="rl27-tool-field font-mono text-xs flex-1 select-all" style="min-height: 40px;">
            <button type="button" onclick="copyShareLink()" class="rl27-btn rl27-btn-primary shrink-0" style="min-height: 40px; padding: 0 14px; font-size: 12px;">
                <span id="mp-copy-btn-text">Salin</span>
            </button>
        </div>
    </div>
</div>

<script>
if (typeof window.openShareModal !== 'function') {
    window.openShareModal = function(a, b) {
        var isFirstUrl = typeof a === 'string' && (a.indexOf('http://') === 0 || a.indexOf('https://') === 0);
        var title = isFirstUrl ? (b || 'RuangLari Market') : a;
        var url = isFirstUrl ? a : b;

        if (navigator.share && /mobile|android|iphone/i.test(navigator.userAgent)) {
            navigator.share({ title: title, url: url }).catch(function() {});
            return;
        }

        var modal = document.getElementById('mp-share-modal');
        if (!modal) return;
        document.getElementById('mp-share-title').textContent = title;
        document.getElementById('mp-share-url-input').value = url;
        document.getElementById('mp-share-wa').href = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(title + ' ' + url);
        document.getElementById('mp-share-fb').href = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
        document.getElementById('mp-share-tw').href = 'https://twitter.com/intent/tweet?text=' + encodeURIComponent(title) + '&url=' + encodeURIComponent(url);
        modal.classList.remove('hidden');
    };
}

if (typeof window.closeShareModal !== 'function') {
    window.closeShareModal = function() {
        var modal = document.getElementById('mp-share-modal');
        if (modal) modal.classList.add('hidden');
    };
}

if (typeof window.copyShareLink !== 'function') {
    window.copyShareLink = function() {
        var input = document.getElementById('mp-share-url-input');
        if (!input) return;
        input.select();
        input.setSelectionRange(0, 99999);
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(input.value);
        } else {
            document.execCommand('copy');
        }
        var btnText = document.getElementById('mp-copy-btn-text');
        if (btnText) {
            btnText.textContent = 'Tersalin';
            setTimeout(function() { btnText.textContent = 'Salin'; }, 2000);
        }
    };
}
</script>
