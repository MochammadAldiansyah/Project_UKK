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
     * Gaya aktif/idle diatur CSS lewat `aria-selected` (lihat `.tab-pill` di base.css),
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
     * Menyalakan perilaku modal pada halaman: buka/tutup, Escape, klik area
     * gelap, kunci scroll, dan mengembalikan fokus ke tombol pemicu.
     *
     * Dipanggil halaman yang memakai kontrak markup ini (lihat
     * `assets/js/sekolah/detail-kelas.js`). Aman dipanggil berulang: pendengar
     * klik hanya dipasang sekali, sehingga halaman yang sudah punya penangan
     * modalnya sendiri tidak memproses satu klik dua kali.
     *
     * Kontrak markup:
     * - pemicu  : `[data-modal-open="<id modal>"]`
     * - penutup : `[data-modal-close]` di dalam modal
     * - modal   : `[role="dialog"]` dengan satu elemen `[tabindex="-1"]` sebagai
     *             titik fokus pertama
     *
     * Modal bertumpuk ditangani lewat tumpukan: Escape menutup yang paling atas.
     *
     * @param {{onOpen?: (modal: HTMLElement, pemicu: HTMLElement|null) => void}} [options]
     * @returns {{open: (modal: HTMLElement|null, pemicu?: HTMLElement|null) => void, close: (modal: HTMLElement|null) => void}}
     */
    shared.initModals = function initModals({ onOpen } = {}) {
        // Halaman boleh memanggil initModals() berulang (mis. untuk mengambil
        // `open`); pendengar klik hanya dipasang sekali supaya satu klik tidak
        // diproses dua kali.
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

            // Pindah modal: yang terbuka ditutup lebih dulu, lalu yang baru
            // dibuka. Modal tidak boleh bertumpuk, jadi tumpukan tetap satu.
            // Pemicunya tidak diingat karena ia ikut tersembunyi bersama modal
            // lama; fokus dikembalikan ke elemen pemicu modal pertama saja.
            const ganti = event.target.closest('[data-modal-ganti]');
            if (ganti) {
                const asal = ganti.closest('[role="dialog"]');
                const tujuan = document.getElementById(ganti.dataset.modalGanti);
                const pemicuAwal = asal?._pemicu ?? null;

                close(asal);
                open(tujuan, pemicuAwal);
            }
        });

        // Klik tepat pada area gelap — bukan pada panelnya — ikut menutup modal.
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

    /**
     * Menyalakan form pencarian dan penyaringan (`[data-kelas-filter]`).
     *
     * Dipakai halaman Kelola Kelas dan Detail Kelas, yang keduanya memakai form
     * GET dengan pola markup yang sama:
     * - memilih nilai pada dropdown penyaring langsung mengirim form;
     * - menekan Enter di kolom pencarian juga mengirim form.
     *
     * Nilai pencarian dan penyaring ikut terkirim bersamaan karena keduanya
     * berada pada form yang sama, jadi hasilnya selalu gabungan keduanya.
     */
    shared.initFilter = function initFilter() {
        const form = document.querySelector('[data-kelas-filter]');
        if (!form) return;

        // Dropdown memancarkan event `change` dari inputnya. Kolom pencarian
        // tidak, jadi ia tidak memicu pengiriman saat diketik.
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

    /**
     * Menyalakan seluruh dropdown pilihan bergaya desain pada halaman.
     *
     * Kontrak markup (lihat `components/dropdown-pilih.blade.php`):
     * - `[data-pilih]`         : pembungkus
     * - `[data-pilih-trigger]` : tombol yang membuka panel
     * - `[data-pilih-panel]`   : daftar pilihan
     * - `[data-pilih-opsi]`    : tiap baris, nilai pada `data-nilai`
     * - `[data-pilih-value]`   : input tersembunyi pengirim nilai (tidak ada
     *                            pada menu aksi)
     * - `[data-pilih-label]`   : teks nilai terpilih pada pemicu
     *
     * Dua pemakaian:
     * - Dropdown isian: baris yang diambil mengubah input tersembunyi lalu
     *   memancarkan `change` dari input itu, sehingga pemanggil cukup
     *   mendengarkan `change` seperti pada `<select>` biasa. Itulah yang dipakai
     *   filter untuk mengirim form.
     * - Menu aksi (tanpa input tersembunyi): tiap baris memancarkan `pilih` dari
     *   pemicunya, karena nilainya ditangani pemanggil sendiri.
     */
    shared.initPilih = function initPilih() {
        const dropdown = [...document.querySelectorAll('[data-pilih]')];
        if (!dropdown.length) return;

        /**
         * Menu aksi diposisikan `fixed` dari kotak pemicunya, sehingga tidak
         * dipotong pembungkus tabel yang bisa digulir. Panel dibuka ke bawah
         * bila muat, ke atas bila lebih baik.
         *
         * @param {HTMLElement} item
         */
        const aturPanel = (item) => {
            const trigger = item.querySelector('[data-pilih-trigger]');
            const panel = item.querySelector('[data-pilih-panel]');
            if (!trigger || !panel) return;

            // Tinggi panel tumbuh dari 0 saat dibuka, jadi diukur tanpa
            // `max-height: 0` — pakai tinggi isinya.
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

            // Rata kanan dengan pemicu, tapi jangan sampai keluar layar.
            const kiri = Math.max(8, Math.min(kotak.right - lebar, window.innerWidth - lebar - 8));

            item.toggleAttribute('data-pilih-atas', bukaAtas);
            panel.style.top = `${Math.round(atas)}px`;
            panel.style.left = `${Math.round(kiri)}px`;
            panel.style.width = `${Math.round(lebar)}px`;
        };

        /**
         * Saat tabel digulir ke samping, `fixed` tidak ikut bergeser. Panel
         * ditutup supaya tidak melayang di tempat yang salah.
         */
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

        /** Menutup seluruh panel; dipakai sebelum membuka yang lain. */
        const tutupSemua = () => dropdown.forEach(tutup);

        dropdown.forEach((item) => {
            const trigger = item.querySelector('[data-pilih-trigger]');
            const panel = item.querySelector('[data-pilih-panel]');
            const input = item.querySelector('[data-pilih-value]');
            const label = item.querySelector('[data-pilih-label]');
            const opsi = [...item.querySelectorAll('[data-pilih-opsi]')];
            const menuAksi = item.hasAttribute('data-pilih-aksi');

            if (!trigger || !panel) return;

            // Kotak pencarian di dalam panel (dipakai dropdown bertingkat
            // seperti Kompetensi/Jurusan): menyaring baris dan menyembunyikan
            // judul kelompok yang tidak punya baris tersisa.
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

                // Panel ditutup tanpa mengosongkan pencarian, jadi kotaknya
                // direset setiap kali dibuka agar daftarnya tampil utuh.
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

                    // Posisi dipasang lebih dulu, baru state terbuka dipasang.
                    // Bila urutannya terbalik, transisi mulai dari posisi lama
                    // dan Chromium tidak pernah melukis ulang teks panelnya
                    // (panel tampak kosong sampai ada yang memicu repaint).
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

                    // Kembali kelabu bila pilihannya dikosongkan lagi (mis.
                    // "Semua Tingkat" pada filter).
                    label.classList.toggle('text-[#8897ad]', nilai === '');
                    label.classList.toggle('text-[#3d444e]', nilai !== '');
                }

                opsi.forEach((lain) => lain.setAttribute('aria-selected', String(lain === baris)));

                buka(false);
                trigger.focus({ preventScroll: true });

                // Dropdown isian: pemanggil mendengarkannya seperti <select>.
                // Menu aksi: pemanggil mendengarkan `pilih` dari pemicunya.
                if (input) {
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                } else {
                    trigger.dispatchEvent(new CustomEvent('pilih', { detail: { nilai, baris }, bubbles: true }));
                }
            };

            // Klik pemicu membuka bila sedang tertutup, dan menutup bila terbuka.
            trigger.addEventListener('click', () => buka(item.dataset.pilihTerbuka === undefined));

            opsi.forEach((baris) => baris.addEventListener('click', () => pilih(baris)));

            trigger.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') buka(false);

                // Panah bawah dari pemicu langsung masuk ke baris pertama.
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    buka(true);
                    opsi[0]?.focus({ preventScroll: true });
                }
            });

            // Panah atas/bawah memindahkan sorotan antar baris.
            panel.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;

                event.preventDefault();

                const posisi = opsi.indexOf(document.activeElement);
                const tujuan = event.key === 'ArrowDown' ? posisi + 1 : posisi - 1;

                (opsi[tujuan] ?? opsi[posisi >= 0 ? posisi : 0])?.focus({ preventScroll: true });
            });
        });

        // Satu pendengar untuk seluruh halaman: klik di luar panel menutupnya.
        // Panel yang memuat elemen yang diklik dibiarkan — penanganan pada
        // tombolnya sendiri yang menutup.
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

    /**
     * Kunci scroll halaman selama modal terbuka.
     *
     * Wajib dipanggil setiap modal dibuka dan `unlockScroll` saat ditutup, supaya
     * halaman di belakang tidak ikut bergeser. Scrollbar yang hilang diganti
     * padding-right selebar scrollbar agar konten tidak melompat ke kanan.
     * Memakai penghitung supaya modal bertumpuk tidak saling membuka kunci.
     */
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

    document.addEventListener('DOMContentLoaded', () => {
        shared.initTabs();
        shared.initFilter();
        shared.initPilih();
    });
})();