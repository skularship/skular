{{-- Admin "Ukuran tampilan" (revisi 2026-12-06): Kecil (default) = smaller text and a wider page so the panel feels
     roomy instead of zoomed in; Sedang and Besar step up. Set before paint from localStorage (per browser); the switch
     lives in the topbar (filament/partials/display-size-switch). Filament sizes in rem, so the root size scales all. --}}
<script>
    (function () {
        var KEY = 'skular.admin.size', SIZES = ['kecil', 'sedang', 'besar'], root = document.documentElement, size = 'kecil';
        try { var saved = localStorage.getItem(KEY); if (SIZES.indexOf(saved) >= 0) size = saved; } catch (e) { /* private mode */ }
        root.dataset.adminSize = size;
        window.skAdminSize = function (next) {
            if (SIZES.indexOf(next) < 0) return;
            root.dataset.adminSize = next;
            try { localStorage.setItem(KEY, next); } catch (e) { /* private mode */ }
            window.dispatchEvent(new CustomEvent('sk-admin-size', { detail: next }));
        };
    })();
</script>
<style>
    html[data-admin-size="kecil"] { font-size: 14px; }
    html[data-admin-size="sedang"] { font-size: 15px; }
    html[data-admin-size="besar"] { font-size: 16px; }
    html[data-admin-size="kecil"] main.fi-main { max-width: 112rem; }
    html[data-admin-size="sedang"] main.fi-main { max-width: 96rem; }
    html[data-admin-size="besar"] main.fi-main { max-width: 80rem; }
    .sk-size { display: inline-flex; gap: 2px; padding: 2px; border-radius: .6rem; background: #f4f4f5; margin-inline-end: .5rem; }
    .sk-size button { font-size: .75rem; font-weight: 500; padding: .25rem .55rem; border: 0; border-radius: .45rem; background: none; color: #52525b; cursor: pointer; }
    .sk-size button[aria-pressed="true"] { background: #fff; color: #18181b; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
    @media (max-width: 640px) { .sk-size { display: none; } }
</style>
