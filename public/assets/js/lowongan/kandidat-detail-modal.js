/**
 * @file kandidat-detail-modal.js
 * @description Buka/tutup modal Detail Kandidat PKL pada halaman Pengajuan PKL,
 * isi detail dari data pengajuan nyata, serta kirim keputusan Terima/Tolak ke backend.
 * Ikon mata di kolom Aksi jadi pemicunya, tombol Tutup/Kembali/backdrop jadi penutupnya.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('pengajuan-perusahaan');
        const modal = document.getElementById('kandidat-detail-modal');
        if (!root || !modal) return;

        const dataScript = document.getElementById('pengajuan-kandidat-data');
        const kandidatById = new Map();

        if (dataScript) {
            try {
                JSON.parse(dataScript.textContent || '[]').forEach((item) => {
                    kandidatById.set(String(item.id), item);
                });
            } catch {
                // Abaikan payload yang tidak valid; modal tetap bisa dibuka dengan data kosong.
            }
        }

        const processUrlTemplate = root.dataset.processUrlTemplate || '';
        const listUrl = root.dataset.listUrl || '';
        const catatanInput = document.getElementById('kandidat-catatan');
        const actionsBox = modal.querySelector('[data-kandidat-actions]');
        const terimaBtn = modal.querySelector('[data-kandidat-terima]');
        const tolakBtn = modal.querySelector('[data-kandidat-tolak]');

        // Posisi scroll sebelum modal dibuka & elemen pemicunya (untuk fokus balik).
        let pemicu = null;
        let kandidatAktif = null;

        const setText = (selector, value) => {
            const el = modal.querySelector(selector);
            if (el) el.textContent = value ?? '-';
        };

        /**
         * Mengisi seluruh bagian modal dari satu data kandidat.
         *
         * @param {Object} kandidat
         */
        const isiModal = (kandidat) => {
            const escape = window.AppShared.escapeHtml;

            setText('[data-kandidat-posisi]', kandidat.posisi);
            setText('[data-kandidat-inisial]', kandidat.inisial);
            setText('[data-kandidat-nama]', kandidat.nama);
            setText('[data-kandidat-sekolah]', kandidat.sekolah);
            setText('[data-kandidat-kelas]', kandidat.kelas);
            setText('[data-kandidat-diajukan]', `Diajukan : ${kandidat.diajukan_pada}`);

            const profil = [
                ['Nama Lengkap', kandidat.nama],
                ['NISN', kandidat.nisn],
                ['Kelas', kandidat.kelas],
                ['Sekolah', kandidat.sekolah],
                ['Kompetensi Keahlian', kandidat.kompetensi],
                ['Nomor HP', kandidat.hp],
                ['Email', kandidat.email],
                [
                    'Pembimbing Sekolah',
                    kandidat.pembimbing_sekolah +
                        (kandidat.pembimbing_sekolah_hp ? ` • ${escape(kandidat.pembimbing_sekolah_hp)}` : ''),
                ],
            ];

            const profilBox = modal.querySelector('[data-kandidat-profil]');
            if (profilBox) {
                profilBox.innerHTML = profil
                    .map(
                        ([label, nilai]) => `
                        <div class="flex flex-col gap-[10px]">
                            <dt class="text-sm font-bold leading-4 text-[#3d444e]">${escape(label)}</dt>
                            <dd class="text-sm leading-4 text-[#667182]">${escape(nilai) || '-'}</dd>
                        </div>
                    `
                    )
                    .join('');
            }

            const dokumenBox = modal.querySelector('[data-kandidat-dokumen]');
            if (dokumenBox) {
                const dokumen = kandidat.dokumen || [];
                dokumenBox.innerHTML = dokumen.length
                    ? dokumen
                          .map(
                              (nama) => `
                            <div class="flex items-center justify-between gap-4">
                                <span class="text-sm leading-4 text-[#667182]">${escape(nama)}</span>
                                <span class="text-sm leading-4 text-[#959fb0]">Belum diunggah</span>
                            </div>
                        `
                          )
                          .join('')
                    : '<p class="text-sm leading-4 text-[#959fb0]">Lowongan ini tidak mempersyaratkan dokumen tambahan.</p>';
            }

            const jawabanBox = modal.querySelector('[data-kandidat-jawaban]');
            if (jawabanBox) {
                const pertanyaan = kandidat.pertanyaan || [];
                const jawaban = kandidat.jawaban || [];

                if (!pertanyaan.length) {
                    jawabanBox.innerHTML =
                        '<p class="text-sm leading-4 text-[#959fb0]">Lowongan ini tidak menyertakan pertanyaan tambahan.</p>';
                } else {
                    jawabanBox.innerHTML = pertanyaan
                        .map((item, index) => {
                            const nilai = jawaban[index] || '-';

                            return `
                                <div class="flex flex-col gap-[12px]">
                                    <p class="text-sm font-medium leading-[16px] text-[#3d444e]">${escape(item.pertanyaan || '-')}</p>
                                    <p class="text-sm leading-[18px] text-[#667182]">${escape(nilai)}</p>
                                </div>
                            `;
                        })
                        .join('');
                }
            }

            if (catatanInput) {
                catatanInput.value = kandidat.catatan_perusahaan || '';
            }

            // Keputusan hanya tersedia selama pengajuan masih menunggu.
            const menunggu = kandidat.status_key === 'pending';

            if (actionsBox) {
                actionsBox.dataset.pengajuanId = String(kandidat.id);
            }

            [terimaBtn, tolakBtn].forEach((btn) => {
                if (btn) {
                    btn.disabled = !menunggu;
                    btn.title = menunggu ? '' : 'Pengajuan ini sudah diproses sebelumnya.';
                }
            });
        };

        const buka = (tombol) => {
            pemicu = tombol;
            kandidatAktif = kandidatById.get(String(tombol.dataset.pengajuanId)) || null;

            if (kandidatAktif) {
                isiModal(kandidatAktif);
            }

            // Modal selalu dibuka dari atas. Tanpa ini, posisi scroll modal dari
            // pembukaan sebelumnya ikut terbawa dan yang terlihat cuma badan
            // panel yang putih (judulnya sudah lewat di atas viewport).
            modal.scrollTop = 0;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            window.AppShared?.lockScroll?.();

            modal.querySelector('[data-close-kandidat-detail]')?.focus({ preventScroll: true });
        };

        const tutup = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            window.AppShared?.unlockScroll?.();

            // preventScroll: fokus tidak boleh menggeser halaman yang baru dipulihkan.
            pemicu?.focus({ preventScroll: true });
            pemicu = null;
            kandidatAktif = null;
        };

        /**
         * Menampilkan pesan galat keputusan di dalam modal.
         *
         * @param {string} message
         */
        const showError = (message) => {
            const box = modal.querySelector('[data-kandidat-error]');
            if (!box) return;

            box.textContent = message;
            box.classList.remove('hidden');
        };

        const clearError = () => {
            const box = modal.querySelector('[data-kandidat-error]');
            if (!box) return;

            box.textContent = '';
            box.classList.add('hidden');
        };

        /**
         * Mengirim keputusan (diterima/ditolak) ke backend, lalu menyegarkan halaman.
         *
         * @param {'diterima'|'ditolak'} status
         * @param {HTMLButtonElement} button
         */
        const kirimKeputusan = async (status, button) => {
            if (!kandidatAktif || !processUrlTemplate) return;

            clearError();

            const originalText = button.textContent.trim();
            button.disabled = true;
            button.textContent = 'Memproses...';

            try {
                const response = await fetch(processUrlTemplate.replace('__ID__', kandidatAktif.id), {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': window.AppShared.csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        status,
                        catatan_perusahaan: catatanInput?.value.trim() || null,
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    showError(
                        data?.message ||
                            (data?.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal memproses pengajuan.')
                    );
                    button.disabled = false;
                    button.textContent = originalText;
                    return;
                }

                // Muat ulang daftar agar status, kuota, dan statistik langsung sinkron.
                window.location.href = listUrl || window.location.href;
            } catch {
                showError('Terjadi gangguan jaringan saat memproses pengajuan.');
                button.disabled = false;
                button.textContent = originalText;
            }
        };

        root.querySelectorAll('[data-kandidat-detail]').forEach((tombol) => {
            tombol.addEventListener('click', () => buka(tombol));
        });

        modal.querySelectorAll('[data-close-kandidat-detail]').forEach((tombol) => {
            tombol.addEventListener('click', tutup);
        });

        terimaBtn?.addEventListener('click', () => kirimKeputusan('diterima', terimaBtn));
        tolakBtn?.addEventListener('click', () => kirimKeputusan('ditolak', tolakBtn));

        // Klik area gelap di luar panel menutup modal; klik di dalam panel tidak.
        modal.addEventListener('click', (event) => {
            if (event.target === modal) tutup();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) tutup();
        });
    });
})();
