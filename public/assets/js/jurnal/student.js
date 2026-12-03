/**
 * @file jurnal/student.js
 * @description Halaman jurnal siswa: card ringkasan, navigasi minggu, notifikasi,
 * dan tabel jurnal dengan polling real-time.
 */

(() => {
    'use strict';

    const app = (window.JurnalApp = window.JurnalApp || {});

    let studentState = null;

    /**
     * Menampilkan notifikasi pada halaman jurnal siswa (dibuat dinamis, tersembunyi bila kosong).
     *
     * @param {string} message
     * @param {'success'|'error'} type
     */
    app.showStudentAlert = function showStudentAlert(message, type = 'success') {
        const page = document.getElementById('jurnal-siswa-page');
        if (!page) return;

        let alertBox = document.getElementById('jurnal-siswa-alert');
        if (!alertBox) {
            alertBox = document.createElement('div');
            alertBox.id = 'jurnal-siswa-alert';
            page.insertBefore(alertBox, page.firstChild);
        }

        const isSuccess = type === 'success';
        alertBox.className = `rounded-xl border px-4 py-3 text-sm font-medium flex items-center justify-between gap-3 ${
            isSuccess ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-700'
        }`;
        alertBox.innerHTML = `
            <span>${app.escapeHtml(message)}</span>
            <button type="button" class="text-xs opacity-70 hover:opacity-100" aria-label="Tutup">&times;</button>
        `;
        alertBox.classList.remove('hidden');
        alertBox.querySelector('button')?.addEventListener('click', () => alertBox.classList.add('hidden'));
    };

    /** Menginisialisasi halaman jurnal siswa bila elemen root tersedia. */
    app.initStudentJurnalPage = function initStudentJurnalPage() {
        const root = document.getElementById('jurnal-siswa-page');
        if (!root || !root.dataset.fetchUrl) return;

        studentState = {
            fetchUrl: root.dataset.fetchUrl,
            exportUrl: root.dataset.exportUrl,
            tanggal: root.dataset.currentDate || '',
            prevDate: root.dataset.prevDate || '',
            nextDate: root.dataset.nextDate || '',
        };

        fetchStudentJournals(false);

        document.querySelector('[data-jurnal-period-prev]')?.addEventListener('click', () => {
            if (!studentState.prevDate) return;
            studentState.tanggal = studentState.prevDate;
            fetchStudentJournals();
        });

        document.querySelector('[data-jurnal-period-next]')?.addEventListener('click', () => {
            if (!studentState.nextDate) return;
            studentState.tanggal = studentState.nextDate;
            fetchStudentJournals();
        });

        // Polling ringan agar laporan baru langsung tampil tanpa reload
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchStudentJournals(false);
            }
        }, 8000);
    };

    /**
     * Mengambil data jurnal siswa terbaru.
     *
     * @param {boolean} pushHistory
     */
    async function fetchStudentJournals(pushHistory = true) {
        if (!studentState?.fetchUrl) return;

        const url = new URL(studentState.fetchUrl, window.location.origin);
        if (studentState.tanggal) url.searchParams.set('tanggal', studentState.tanggal);

        if (pushHistory) {
            window.history.replaceState(null, '', url.toString());
        }

        try {
            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) return;

            app.applyStudentPayload(await response.json());
        } catch {
            // Abaikan gangguan jaringan sementara
        }
    }

    /**
     * Menerapkan payload JSON terbaru ke card ringkasan, label periode, dan tabel siswa.
     *
     * @param {Object} data
     */
    app.applyStudentPayload = function applyStudentPayload(data) {
        if (!data) return;

        if (data.summary) {
            app.setText('[data-jurnal-stat="day_number"]', data.summary.day_number);
            app.setText('[data-jurnal-stat="total_filled"]', data.summary.total_filled);
            app.setText('[data-jurnal-stat="total_missed"]', data.summary.total_missed);
        }

        if (data.week_info) {
            const display = document.querySelector('[data-jurnal-period-display]');
            if (display) display.textContent = `Minggu Ke ${data.week_info.number}`;

            const monthDisplay = document.querySelector('[data-jurnal-month-display]');
            if (monthDisplay && data.week_info.month_label) {
                monthDisplay.textContent = data.week_info.month_label;
            }
            if (studentState) {
                studentState.prevDate = data.week_info.prev;
                studentState.nextDate = data.week_info.next;
                studentState.tanggal = data.week_info.value;
            }
            const exportLink = document.querySelector('[data-jurnal-export]');
            if (exportLink && studentState?.exportUrl) {
                exportLink.setAttribute('href', studentState.exportUrl);
            }
        }

        app.renderStudentTable(data.rows || []);
    };

    /**
     * Merender baris tabel jurnal siswa.
     *
     * @param {Array<Object>} rows
     */
    app.renderStudentTable = function renderStudentTable(rows) {
        const tbody = document.querySelector('#jurnal-siswa-page table tbody');
        if (!tbody) return;

        if (rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-[#667182]">Belum ada jurnal harian.</td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = rows.map((row, index) => {
            const bukti = row.bukti_url
                ? `<img src="${app.escapeHtml(row.bukti_url)}" alt="Bukti jurnal ${app.escapeHtml(row.kegiatan)}"
                        class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">`
                : '';

            return `
                <tr class="divide-x divide-[#e7edf5]">
                    <td class="px-4 py-4">${index + 1}</td>
                    <td class="whitespace-nowrap px-4 py-4">${app.escapeHtml(row.tanggal_formatted)}</td>
                    <td class="whitespace-nowrap px-4 py-4">${app.escapeHtml(row.waktu || '-')}</td>
                    <td class="whitespace-nowrap px-4 py-4">${app.escapeHtml(row.kegiatan)}</td>
                    <td class="px-4 py-4">${bukti}</td>
                    <td class="px-4 py-4">
                        <div class="flex justify-center">
                            <button type="button"
                                data-open-jurnal-detail
                                data-jurnal-id="${app.escapeHtml(row.id)}"
                                data-tanggal="${app.escapeHtml(row.tanggal_formatted)}"
                                data-nama="${app.escapeHtml(row.nama)}"
                                data-sekolah="${app.escapeHtml(row.sekolah)}"
                                data-kegiatan="${app.escapeHtml(row.kegiatan)}"
                                data-waktu="${app.escapeHtml(row.waktu)}"
                                data-deskripsi="${app.escapeHtml(row.deskripsi)}"
                                data-bukti="${app.escapeHtml(row.bukti_url || '')}"
                                class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                aria-label="Lihat jurnal ${app.escapeHtml(row.kegiatan)}">
                                <img src="/assets/image/jurnal/icon-eye.svg" alt="" class="h-5 w-[22px]" width="22" height="20">
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    };
})();
