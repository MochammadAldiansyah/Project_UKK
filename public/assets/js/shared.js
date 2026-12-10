/**
 * @file shared.js
 * @description Utilitas bersama lintas modul dashboard: escape HTML, penulisan teks,
 * token CSRF, kontrol paginasi bernomor, dan tab panel berbasis role ARIA.
 */

(() => {
    'use strict';

    const shared = (window.AppShared = window.AppShared || {});

    /**
     * Escape HTML untuk mencegah XSS saat merender data dinamis ke DOM.
     *
     * @param {string|number|null|undefined} value
     * @returns {string}
     */
    shared.escapeHtml = function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }

        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    /**
     * Mengatur textContent sebuah elemen berdasarkan selector.
     *
     * @param {string} selector
     * @param {string|number} value
     */
    shared.setText = function setText(selector, value) {
        const el = document.querySelector(selector);
        if (el) el.textContent = String(value);
    };

    /**
     * Mengambil token CSRF dari meta tag halaman.
     *
     * @returns {string}
     */
    shared.csrfToken = function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    /**
     * Memperbarui teks ringkasan, tombol angka halaman, dan tombol prev/next.
     *
     * Tombol angka di-render ulang di dalam `root`, sehingga pemanggil harus memakai
     * event delegation pada container tersebut.
     *
     * @param {{current_page?: number, last_page?: number, total?: number, from?: number, to?: number}} pagination
     * @param {{text?: HTMLElement|null, root?: HTMLElement|null, prev?: HTMLButtonElement|null, next?: HTMLButtonElement|null}} elements
     * @returns {{currentPage: number, lastPage: number}}
     */
    shared.renderPagination = function renderPagination(pagination, { text, root, prev, next } = {}) {
        const currentPage = Math.max(1, Number(pagination?.current_page || 1));
        const lastPage = Math.max(1, Number(pagination?.last_page || 1));
        const total = Number(pagination?.total || 0);

        if (text) {
            text.textContent =
                total > 0 ? `${pagination.from}-${pagination.to} dari ${total} data` : '0 dari 0 data';
        }

        if (root) {
            const windowSize = 5;
            const start = Math.max(1, Math.min(currentPage - 2, lastPage - windowSize + 1));
            const end = Math.min(lastPage, start + windowSize - 1);

            let html = '';
            for (let page = start; page <= end; page += 1) {
                const active = page === currentPage;
                const classes = active
                    ? 'border-[#2563eb] bg-[#2563eb] text-white'
                    : 'border-[#e0e7f0] bg-white text-[#34445f] hover:bg-[#f8fafd]';

                html += `<button type="button" data-page-number="${page}"${active ? ' aria-current="page"' : ''} class="flex size-9 items-center justify-center rounded-lg border text-[13px] font-semibold leading-[18px] transition-colors ${classes}">${page}</button>`;
            }

            root.querySelectorAll('[data-page-number]').forEach((el) => el.remove());
            prev?.insertAdjacentHTML('afterend', html);
        }

        if (prev) {
            const isFirst = currentPage <= 1;
            prev.disabled = isFirst;
            prev.classList.toggle('opacity-40', isFirst);
            prev.classList.toggle('cursor-not-allowed', isFirst);
        }

        if (next) {
            const isLast = currentPage >= lastPage;
            next.disabled = isLast;
            next.classList.toggle('opacity-40', isLast);
            next.classList.toggle('cursor-not-allowed', isLast);
        }

        return { currentPage, lastPage };
    };

    /**
     * Mencari elemen leluhur terdekat yang memuat seluruh panel tab.
     *
     * Tablist dan panel tidak selalu bersaudara langsung — misalnya saat tombol tab
     * dibungkus baris tersendiri bersama tombol aksi. Naik dari container tablist
     * sampai semua key ketemu dalam satu scope, supaya tablist lain di halaman
     * yang sama tidak ikut tertarik.
     *
     * @param {Element} list
     * @param {Set<string>} keys
     * @returns {Element|null}
     */
    shared.findPanelScope = function findPanelScope(list, keys) {
        let node = list.parentElement;
        while (node) {
            if (node.querySelector('[data-panel]')) {
                const found = new Set(
                    [...node.querySelectorAll('[data-panel]')].map((panel) => panel.dataset.panel)
                );
                if ([...keys].every((key) => found.has(key))) return node;
            }
            node = node.parentElement;
        }
        return null;
    };

    /**
     * Menyalakan seluruh tab panel di halaman. Kontrak markup:
     * container `[role="tablist"]` berisi tombol `[data-tab]`, tiap panel
     * `[data-panel][role="tabpanel"]` dengan `data-panel` yang sama.
     *
     * Gaya aktif/idle diatur CSS lewat `aria-selected` (lihat `.tab-pill` di style.css),
     * jadi JS hanya mengurus state, bukan warna.
     */
    shared.initTabs = function initTabs() {
        document.querySelectorAll('[role="tablist"]').forEach((list) => {
            const tabs = list.querySelectorAll('[data-tab]');
            const keys = new Set([...tabs].map((tab) => tab.dataset.tab));
            const scope = shared.findPanelScope(list, keys);
            const panels = scope
                ? [...scope.querySelectorAll('[data-panel]')].filter((panel) => keys.has(panel.dataset.panel))
                : [];
            if (!tabs.length || !panels.length) return;

            const activate = (key) => {
                tabs.forEach((tab) => {
                    tab.setAttribute('aria-selected', tab.dataset.tab === key ? 'true' : 'false');
                });

                panels.forEach((panel) => {
                    panel.hidden = panel.dataset.panel !== key;
                });
            };

            list.addEventListener('click', (event) => {
                const tab = event.target.closest('[data-tab]');
                if (tab) activate(tab.dataset.tab);
            });

            const initial = list.querySelector('[data-tab][aria-selected="true"]') || tabs[0];
            activate(initial.dataset.tab);
        });
    };

    /**
     * Kunci scroll halaman selama modal terbuka.
     *
     * Wajib dipanggil setiap modal dibuka dan `unlockScroll` saat ditutup, supaya
     * halaman di belakang tidak ikut bergeser. Scrollbar yang hilang diganti
     * padding-right selebar scrollbar agar konten tidak melompat ke kanan.
     * Memakai penghitung supaya modal bertumpuk tidak saling membuka kunci.
     */
    let jumlahKunciScroll = 0;
    let posisiScrollTerkunci = 0;

    shared.lockScroll = function lockScroll() {
        if (jumlahKunciScroll === 0) {
            posisiScrollTerkunci = window.scrollY;

            const lebarScrollbar = window.innerWidth - document.documentElement.clientWidth;
            document.body.style.overflow = 'hidden';
            if (lebarScrollbar > 0) {
                document.body.style.paddingRight = `${lebarScrollbar}px`;
            }
        }

        jumlahKunciScroll += 1;
    };

    /**
     * Buka kembali scroll halaman setelah modal terakhir ditutup, lalu pulihkan
     * posisi scroll sebelum modal dibuka.
     */
    shared.unlockScroll = function unlockScroll() {
        if (jumlahKunciScroll === 0) return;

        jumlahKunciScroll -= 1;
        if (jumlahKunciScroll > 0) return;

        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        window.scrollTo(0, posisiScrollTerkunci);
    };

    document.addEventListener('DOMContentLoaded', () => shared.initTabs());
})();