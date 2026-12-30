@php
    $toolLocale = session('locale', 'ro');
    $initWishlist = \App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_WISHLIST);
    $initCompare = \App\Http\Controllers\UserToolsController::getIds(\App\Http\Controllers\UserToolsController::COOKIE_COMPARE);
@endphp

<div id="compToolsToast" class="comp-tools-toast" aria-live="polite"></div>

<style>
.pcard-bottom-tools {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 10px;
    padding-top: 9px;
    border-top: 1px dashed #eef1f4;
}
.pcard-tool-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: transparent;
    border: none;
    padding: 3px 6px;
    border-radius: 6px;
    font-size: 0.76rem;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    transition: all 0.15s;
}
.pcard-tool-link:hover { background: #f8fafc; color: #1e293b; }
.pcard-tool-link.wish:hover,
.pcard-tool-link.wish.is-active { color: #ef4444; background: #fef2f2; }
.pcard-tool-link.cmp:hover,
.pcard-tool-link.cmp.is-active { color: #ff6b35; background: #fff7f4; }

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

.site-header-modern {
    background: #fff;
    border-bottom: 1px solid #f1f5f9;
}
.header-main-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 10px;
    padding-bottom: 10px;
}
.header-brand-wrap {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    min-width: 0;
}
.header-main-row .logo {
    margin: 0;
    flex-shrink: 0;
}
.header-tagline {
    font-size: 0.76rem;
    color: #64748b;
    margin-top: 2px;
    line-height: 1.2;
    font-weight: 500;
}
.header-search-form {
    flex: 1 1 auto;
    max-width: 460px;
    margin: 0 16px;
    display: flex;
    align-items: center;
}
.header-search-input {
    width: 100%;
    height: 40px;
    padding: 0 16px;
    border: 1.5px solid #e2e8f0;
    border-right: none;
    border-radius: 10px 0 0 10px;
    font-size: 0.88rem;
    color: #0f172a;
    background: #f8fafc;
    outline: none;
    transition: border-color 0.15s, background 0.15s;
}
.header-search-input:focus {
    background: #fff;
    border-color: #ff6b35;
}
.header-search-btn {
    height: 40px;
    padding: 0 16px;
    border: 1.5px solid #ff6b35;
    border-radius: 0 10px 10px 0;
    background: #ff6b35;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.15s;
}
.header-search-btn:hover {
    background: #ea580c;
    border-color: #ea580c;
}
.header-right-actions {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-left: auto;
    flex-shrink: 0;
}
.header-contact-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 8px;
    border-radius: 8px;
    color: #475569 !important;
    text-decoration: none !important;
    font-size: 0.85rem;
    font-weight: 600;
    transition: background 0.15s, color 0.15s;
}
.header-contact-link:hover {
    background: rgba(15, 23, 42, 0.05);
    color: #ff6b35 !important;
}
.header-lang-switch {
    display: inline-flex;
    align-items: center;
    background: #f1f5f9;
    border-radius: 8px;
    padding: 2px;
    gap: 2px;
}
.header-lang-opt {
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 700;
    color: #64748b !important;
    text-decoration: none !important;
    line-height: 1.1;
    transition: all 0.15s;
}
.header-lang-opt.active {
    background: #fff;
    color: #0f172a !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
}
.header-lang-opt:hover:not(.active) {
    color: #0f172a !important;
}
.header-tools-links {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
}
.header-tool-icon {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: transparent;
    color: #475569 !important;
    text-decoration: none !important;
    transition: background 0.15s, color 0.15s, transform 0.15s;
}
.header-tool-icon:hover {
    background: rgba(15, 23, 42, 0.06);
    color: #ff6b35 !important;
    transform: translateY(-1px);
}
.header-tool-icon.wish:hover {
    background: rgba(225, 29, 72, 0.08);
    color: #e11d48 !important;
}
.header-tool-badge {
    position: absolute;
    top: 3px;
    right: 2px;
    background: #ff6b35;
    color: #fff;
    border: 2px solid #fff;
    border-radius: 999px;
    padding: 0 4px;
    font-size: 0.66rem;
    font-weight: 700;
    min-width: 18px;
    height: 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}
.header-tool-icon.wish .header-tool-badge { background: #e11d48; }
.header-tool-badge.zero { display: none; }
@media (max-width: 767px) {
    .header-main-row {
        gap: 6px;
        padding-top: 8px;
        padding-bottom: 8px;
    }
    .header-main-row .logo img {
        max-height: 38px;
        width: auto;
    }
    .header-right-actions {
        gap: 4px;
    }
    .header-contact-link {
        padding: 6px;
    }
    .header-contact-link .hc-label {
        display: none;
    }
    .header-lang-opt {
        padding: 4px 6px;
        font-size: 0.72rem;
    }
    .header-tool-icon {
        width: 36px;
        height: 36px;
    }
}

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
                    var wishWrap = document.getElementById('wishlistPageWrap');
                    if (wishWrap && !data.active) {
                        var card = wBtn.closest('.pcard');
                        if (card) {
                            card.style.transition = 'opacity 0.2s, transform 0.2s';
                            card.style.opacity = '0';
                            card.style.transform = 'scale(0.95)';
                            setTimeout(function() {
                                card.remove();
                                var cntEl = document.getElementById('wishlistPageCount');
                                if (cntEl) cntEl.textContent = data.ids.length;
                                if (data.ids.length === 0) {
                                    window.location.reload();
                                }
                            }, 180);
                        } else if (data.ids.length === 0) {
                            window.location.reload();
                        }
                    }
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

    syncUI();
})();
</script>
