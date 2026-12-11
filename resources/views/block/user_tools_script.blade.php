@php
    $toolLocale = session('locale', 'ro');
    $initWishlist = \App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_WISHLIST);
    $initCompare = \App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_COMPARE);
@endphp

<div id="compToolsToast" class="comp-tools-toast" aria-live="polite"></div>

<style>
.pcard-actions {
    position: absolute;
    top: 10px;
    right: 10px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    z-index: 3;
}
.pcard-act-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 1px solid #e6eaf0;
    background: rgba(255, 255, 255, 0.94);
    color: #64748b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    transition: all 0.15s;
    padding: 0;
}
.pcard-act-btn:hover { transform: scale(1.08); border-color: #ff6b35; color: #ff6b35; }
.pcard-act-btn.wish.is-active { background: #ef4444; border-color: #ef4444; color: #fff; }
.pcard-act-btn.cmp.is-active { background: #ff6b35; border-color: #ff6b35; color: #fff; }

.pcard-promo-badge {
    right: 48px !important;
}

.buy-tools-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-top: 10px;
}
.buy-tool-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 36px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #475569;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.buy-tool-btn:hover { border-color: #ff6b35; color: #ff6b35; }
.buy-tool-btn.wish.is-active { background: #fef2f2; border-color: #ef4444; color: #dc2626; }
.buy-tool-btn.cmp.is-active { background: #fff7f4; border-color: #ff6b35; color: #ff6b35; }

.header-tools-links {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-left: auto;
}
.header-tool-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.12);
    color: inherit !important;
    text-decoration: none !important;
    font-size: 0.82rem;
    font-weight: 600;
    transition: background 0.15s;
}
.header-tool-pill:hover { background: rgba(255, 107, 53, 0.2); }
.header-tool-badge {
    background: #ff6b35;
    color: #fff;
    border-radius: 999px;
    padding: 0 6px;
    font-size: 0.7rem;
    font-weight: 700;
    min-width: 18px;
    text-align: center;
    line-height: 17px;
}
.header-tool-badge.zero { background: rgba(148, 163, 184, 0.35); color: inherit; }

.comp-tools-toast {
    position: fixed;
    right: 20px;
    bottom: 22px;
    z-index: 10050;
    background: #1e293b;
    color: #fff;
    padding: 12px 16px;
    border-radius: 11px;
    font-size: 0.86rem;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.25);
    display: none;
    align-items: center;
    gap: 12px;
    max-width: 360px;
}
.comp-tools-toast.show { display: flex; }
.comp-tools-toast a {
    color: #ffb08f;
    font-weight: 700;
    text-decoration: underline;
    white-space: nowrap;
}
@media (max-width: 767px) {
    .comp-tools-toast { left: 14px; right: 14px; bottom: 72px; max-width: none; justify-content: space-between; }
    .header-tool-pill .ht-label { display: none; }
}
</style>

<script>
(function() {
    window.CompTools = {
        wishlist: @json($initWishlist),
        compare: @json($initCompare),
        csrf: @json(csrf_token()),
        urls: {
            wishToggle: @json(route('tools.wishlist.toggle')),
            cmpToggle: @json(route('tools.compare.toggle')),
            wishPage: @json(route('locale.wishlist', $toolLocale)),
            cmpPage: @json(route('locale.compare', $toolLocale)),
        },
        labels: {
            viewWish: @json(__('tools.view_wishlist')),
            viewCmp: @json(__('tools.view_compare')),
        }
    };

    var toastTimer = null;
    function showToast(msg, linkUrl, linkText) {
        var el = document.getElementById('compToolsToast');
        if (!el) return;
        el.innerHTML = '<span>' + msg.replace(/</g, '&lt;') + '</span>' +
            (linkUrl ? ' <a href="' + linkUrl + '">' + linkText + '</a>' : '');
        el.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function() { el.classList.remove('show'); }, 3200);
    }

    function syncUI() {
        var wBadge = document.getElementById('headerWishlistBadge');
        var cBadge = document.getElementById('headerCompareBadge');
        if (wBadge) {
            wBadge.textContent = window.CompTools.wishlist.length;
            wBadge.classList.toggle('zero', window.CompTools.wishlist.length === 0);
        }
        if (cBadge) {
            cBadge.textContent = window.CompTools.compare.length;
            cBadge.classList.toggle('zero', window.CompTools.compare.length === 0);
        }

        document.querySelectorAll('[data-wishlist-id]').forEach(function(btn) {
            var id = parseInt(btn.getAttribute('data-wishlist-id'), 10);
            btn.classList.toggle('is-active', window.CompTools.wishlist.indexOf(id) !== -1);
        });
        document.querySelectorAll('[data-compare-id]').forEach(function(btn) {
            var id = parseInt(btn.getAttribute('data-compare-id'), 10);
            btn.classList.toggle('is-active', window.CompTools.compare.indexOf(id) !== -1);
        });
    }

    window.syncCompToolsUI = syncUI;

    document.addEventListener('click', function(e) {
        var wBtn = e.target.closest('[data-wishlist-id]');
        if (wBtn) {
            e.preventDefault();
            e.stopPropagation();
            var id = parseInt(wBtn.getAttribute('data-wishlist-id'), 10);
            fetch(window.CompTools.urls.wishToggle, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.CompTools.csrf
                },
                body: JSON.stringify({ id: id })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.ids) {
                    window.CompTools.wishlist = data.ids;
                    syncUI();
                    showToast(data.message, data.active ? window.CompTools.urls.wishPage : null, window.CompTools.labels.viewWish);
                }
            });
            return;
        }

        var cBtn = e.target.closest('[data-compare-id]');
        if (cBtn) {
            e.preventDefault();
            e.stopPropagation();
            var cid = parseInt(cBtn.getAttribute('data-compare-id'), 10);
            fetch(window.CompTools.urls.cmpToggle, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.CompTools.csrf
                },
                body: JSON.stringify({ id: cid })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.ids) {
                    window.CompTools.compare = data.ids;
                    syncUI();
                    showToast(data.message, (data.active || data.full) ? window.CompTools.urls.cmpPage : null, window.CompTools.labels.viewCmp);
                }
            });
        }
    });

    // Re-sync whenever AJAX replaces product grid
    if (typeof MutationObserver !== 'undefined') {
        var obs = new MutationObserver(function() { syncUI(); });
        obs.observe(document.body, { childList: true, subtree: true });
    }

    syncUI();
})();
</script>
