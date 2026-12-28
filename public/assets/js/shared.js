/**
 * @file shared.js
 * @description Utilitas bersama lintas modul dashboard: escape HTML, penulisan teks,
 */

(() => {
    'use strict';

    const shared = (window.AppShared = window.AppShared || {});

    /**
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
     * @param {string} selector
     * @param {string|number} value
     */
    shared.setText = function setText(selector, value) {
        const el = document.querySelector(selector);
        if (el) el.textContent = String(value);
    };

    /**
     * @returns {string}
     */
    shared.csrfToken = function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    /**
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
     * @param {{onOpen?: (modal: HTMLElement, pemicu: HTMLElement|null) => void}} [options]
     * @returns {{open: (modal: HTMLElement|null, pemicu?: HTMLElement|null) => void, close: (modal: HTMLElement|null) => void}}
     */
    shared.initModals = function initModals({ onOpen } = {}) {
        // Aman dipanggil berulang; pendengar klik hanya dipasang sekali.
        if (shared.modal) return shared.modal;

        const tumpukan = [];

        const open = (modal, pemicu = null) => {
            if (!modal || tumpukan.includes(modal)) return;

            onOpen?.(modal, pemicu);

            modal._pemicu = pemicu;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            shared.lockScroll();
            tumpukan.push(modal);

            modal.querySelector('[tabindex="-1"]')?.focus({ preventScroll: true });
        };

        const close = (modal) => {
            if (!modal) return;

            const posisi = tumpukan.lastIndexOf(modal);
            if (posisi !== -1) tumpukan.splice(posisi, 1);

            modal.classList.add('hidden');
            modal.classList.remove('flex');
            shared.unlockScroll();

            const pemicu = modal._pemicu;
            modal._pemicu = null;
            pemicu?.focus({ preventScroll: true });
        };

        document.addEventListener('click', (event) => {
            const pemicu = event.target.closest('[data-modal-open]');
            if (pemicu) {
                open(document.getElementById(pemicu.dataset.modalOpen), pemicu);
                return;
            }

            const penutup = event.target.closest('[data-modal-close]');
            if (penutup) {
                close(penutup.closest('[role="dialog"]'));
                return;
            }

            // Pindah modal: tutup yang lama dulu agar tumpukan tetap satu.
            const ganti = event.target.closest('[data-modal-ganti]');
            if (ganti) {
                const asal = ganti.closest('[role="dialog"]');
                const tujuan = document.getElementById(ganti.dataset.modalGanti);
                const pemicuAwal = asal?._pemicu ?? null;

                close(asal);
                open(tujuan, pemicuAwal);
            }
        });

        document.querySelectorAll('[role="dialog"]').forEach((modal) => {
            modal.addEventListener('click', (event) => {
                if (event.target === modal) close(modal);
            });
        });

        document.addEventListener('keydown', (event) => {
            const teratas = tumpukan.at(-1);
            if (event.key === 'Escape' && teratas) close(teratas);
        });

        shared.modal = { open, close };

        return shared.modal;
    };

    shared.initFilter = function initFilter() {
        const form = document.querySelector('[data-kelas-filter]');
        if (!form) return;

        form.addEventListener('change', (event) => {
            if (event.target.matches('select, [data-pilih-value]')) form.submit();
        });

        form.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target.matches('input[type="search"]')) {
                event.preventDefault();
                form.submit();
            }
        });
    };

    shared.initPilih = function initPilih() {
        const dropdown = [...document.querySelectorAll('[data-pilih]')];
        if (!dropdown.length) return;

        /**
         * @param {HTMLElement} item
         */
        const aturPanel = (item) => {
            const trigger = item.querySelector('[data-pilih-trigger]');
            const panel = item.querySelector('[data-pilih-panel]');
            if (!trigger || !panel) return;

            const isi = panel.firstElementChild;
            const tinggi = Math.min(isi?.scrollHeight || panel.scrollHeight, 400);
            const kotak = trigger.getBoundingClientRect();
            const lebar = panel.offsetWidth || kotak.width;
            const jarak = 4;

            const muatBawah = kotak.bottom + jarak + tinggi <= window.innerHeight - 8;
            const bukaAtas = !muatBawah && kotak.top - jarak - tinggi >= 8;

            const atas = bukaAtas
                ? kotak.top - jarak - tinggi
                : Math.min(kotak.bottom + jarak, window.innerHeight - tinggi - 8);

            const kiri = Math.max(8, Math.min(kotak.right - lebar, window.innerWidth - lebar - 8));

            item.toggleAttribute('data-pilih-atas', bukaAtas);
            panel.style.top = `${Math.round(atas)}px`;
            panel.style.left = `${Math.round(kiri)}px`;
            panel.style.width = `${Math.round(lebar)}px`;
        };

        const pantauGulir = (item) => {
            const gulir = item.closest('[data-tabel-gulir]');
            if (!gulir) return null;

            const tutupSaatGulir = () => tutup(item);
            gulir.addEventListener('scroll', tutupSaatGulir, { passive: true });

            return () => gulir.removeEventListener('scroll', tutupSaatGulir);
        };

        const tutup = (item) => {
            const sudahTertutup = item.dataset.pilihTerbuka === undefined;

            delete item.dataset.pilihTerbuka;
            item.querySelector('[data-pilih-trigger]')?.setAttribute('aria-expanded', 'false');

            if (sudahTertutup) return;
        };

        const tutupSemua = () => dropdown.forEach(tutup);

        dropdown.forEach((item) => {
            const trigger = item.querySelector('[data-pilih-trigger]');
            const panel = item.querySelector('[data-pilih-panel]');
            const input = item.querySelector('[data-pilih-value]');
            const label = item.querySelector('[data-pilih-label]');
            const opsi = [...item.querySelectorAll('[data-pilih-opsi]')];
            const menuAksi = item.hasAttribute('data-pilih-aksi');

            if (!trigger || !panel) return;

            // Pencarian tidak dikosongkan saat panel ditutup, reset setiap dibuka.
            const kotakCari = panel.querySelector('[data-pilih-cari]');
            if (kotakCari) {
                kotakCari.addEventListener('input', () => {
                    const kata = kotakCari.value.trim().toLowerCase();

                    panel.querySelectorAll('[data-pilih-grup]').forEach((grup) => {
                        let ada = false;

                        grup.querySelectorAll('[data-pilih-opsi]').forEach((baris) => {
                            const cocok = baris.textContent.toLowerCase().includes(kata);
                            baris.classList.toggle('hidden', !cocok);
                            ada = ada || cocok;
                        });

                        grup.classList.toggle('hidden', !ada);
                    });
                });

                trigger.addEventListener('click', () => {
                    if (item.dataset.pilihTerbuka === undefined) {
                        kotakCari.value = '';
                        kotakCari.dispatchEvent(new Event('input'));
                    }
                });
            }

            if (menuAksi) pantauGulir(item);

            const contoh = item.dataset.pilihPlaceholder ?? '';

            const buka = (terbuka) => {
                if (terbuka) {
                    tutupSemua();

                    // Posisi dipasang dulu: urutan terbalik bikin Chromium tak melukis teks panel.
                    if (menuAksi) aturPanel(item);

                    item.dataset.pilihTerbuka = '';
                } else {
                    tutup(item);
                    return;
                }

                trigger.setAttribute('aria-expanded', true);
            };

            const pilih = (baris) => {
                const nilai = baris.dataset.nilai ?? '';

                if (input) input.value = nilai;

                if (label) {
                    label.textContent = baris.textContent.trim() || contoh;

                    label.classList.toggle('text-[#8897ad]', nilai === '');
                    label.classList.toggle('text-[#3d444e]', nilai !== '');
                }

                opsi.forEach((lain) => lain.setAttribute('aria-selected', String(lain === baris)));

                buka(false);
                trigger.focus({ preventScroll: true });

                if (input) {
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                } else {
                    trigger.dispatchEvent(new CustomEvent('pilih', { detail: { nilai, baris }, bubbles: true }));
                }
            };

            trigger.addEventListener('click', () => buka(item.dataset.pilihTerbuka === undefined));

            opsi.forEach((baris) => baris.addEventListener('click', () => pilih(baris)));

            trigger.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') buka(false);

                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    buka(true);
                    opsi[0]?.focus({ preventScroll: true });
                }
            });

            panel.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;

                event.preventDefault();

                const posisi = opsi.indexOf(document.activeElement);
                const tujuan = event.key === 'ArrowDown' ? posisi + 1 : posisi - 1;

                (opsi[tujuan] ?? opsi[posisi >= 0 ? posisi : 0])?.focus({ preventScroll: true });
            });
        });

        document.addEventListener('click', (event) => {
            dropdown.forEach((item) => {
                if (!item.contains(event.target)) tutup(item);
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') tutupSemua();
        });
    };

    let jumlahKunciScroll = 0;
    let posisiScrollTerkunci = 0;

    // Penghitung agar modal bertumpuk tidak saling membuka kunci scroll.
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

    shared.unlockScroll = function unlockScroll() {
        if (jumlahKunciScroll === 0) return;

        jumlahKunciScroll -= 1;
        if (jumlahKunciScroll > 0) return;

        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        window.scrollTo(0, posisiScrollTerkunci);
    };

    document.addEventListener('DOMContentLoaded', () => {
        shared.initTabs();
        shared.initFilter();
        shared.initPilih();
    });
})();