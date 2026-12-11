/**
 * @file lowongan-pengajuan.js
 * @description Wizard 3 langkah pada halaman Pengajuan PKL: ganti panel, tandai langkah aktif,
 *              ubah garis penghubung dari putus-putus jadi lurus, serta mengirim lamaran
 *              beserta jawaban pertanyaan ke endpoint pengajuan.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('pengajuan');
        if (!root) return;

        const panels = root.querySelectorAll('[data-panel]');
        const circles = root.querySelectorAll('[data-circle]');
        const labels = root.querySelectorAll('[data-label]');
        const lines = root.querySelectorAll('[data-line]');
        const errorBox = document.getElementById('pengajuan-form-error');

        /**
         * Menyimpan jawaban pilihan ganda yang dipilih untuk tiap pertanyaan.
         *
         * @returns {Object<string, string>}
         */
        const collectRadioAnswers = () => {
            const answers = {};

            root.querySelectorAll('input[type="radio"][name^="pertanyaan-"]:checked').forEach((input) => {
                answers[input.name.replace('pertanyaan-', '')] = input.value;
            });

            return answers;
        };

        /**
         * Mengumpulkan seluruh jawaban (esai & pilihan ganda) menjadi array terurut
         * sesuai urutan pertanyaan pada lowongan.
         *
         * @returns {string[]}
         */
        const collectAnswers = () => {
            const radios = collectRadioAnswers();
            const total = root.querySelectorAll('[data-jawaban-review]').length;
            const answers = [];

            for (let index = 0; index < total; index += 1) {
                const textarea = root.querySelector(`[data-jawaban-input][data-jawaban-index="${index}"]`);

                if (textarea) {
                    answers.push(textarea.value.trim());
                } else {
                    answers.push(radios[String(index)] || '');
                }
            }

            return answers;
        };

        /**
         * Menyalin jawaban langkah 2 ke kartu tinjauan pada langkah 3.
         */
        const syncReview = () => {
            const answers = collectAnswers();

            root.querySelectorAll('[data-jawaban-review]').forEach((el) => {
                const value = answers[Number(el.dataset.jawabanReview)] || '';
                el.textContent = value !== '' ? value : '-';
            });
        };

        /**
         * Menampilkan daftar pesan galat pada kotak galat form.
         *
         * @param {string[]} messages
         */
        const renderErrors = (messages) => {
            if (!errorBox) return;

            if (!messages.length) {
                errorBox.classList.add('hidden');
                errorBox.innerHTML = '';
                return;
            }

            errorBox.innerHTML = `<ul class="list-disc pl-5 space-y-1">${messages
                .map((message) => `<li>${window.AppShared.escapeHtml(message)}</li>`)
                .join('')}</ul>`;
            errorBox.classList.remove('hidden');
            errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        };

        /**
         * Memeriksa kelengkapan jawaban pada langkah 2. Seluruh pertanyaan lowongan
         * wajib dijawab sebelum siswa dapat melanjutkan ke langkah tinjau.
         *
         * @returns {string[]} daftar pesan galat (kosong bila lengkap)
         */
        const validateAnswers = () => {
            const errors = [];

            root.querySelectorAll('[data-jawaban-input]').forEach((textarea) => {
                const nomor = Number(textarea.dataset.jawabanIndex) + 1;
                if (textarea.value.trim() === '') {
                    errors.push(`Jawaban untuk Pertanyaan ${nomor} wajib diisi.`);
                }
            });

            root.querySelectorAll('[data-jawaban-radio-group]').forEach((group) => {
                const nomor = Number(group.dataset.jawabanRadioGroup) + 1;
                if (!group.querySelector('input[type="radio"]:checked')) {
                    errors.push(`Pilih salah satu jawaban untuk Pertanyaan ${nomor}.`);
                }
            });

            return errors;
        };

        const render = (step) => {
            root.dataset.step = step;

            panels.forEach((el) => {
                el.style.display = Number(el.dataset.panel) === step ? 'flex' : 'none';
            });

            // Warna di-set lewat inline style: dua utility arbitrary Tailwind (bg-[#2563eb] vs
            // bg-[#e9effd]) bertabrakan, pemenangnya ditentukan urutan stylesheet, bukan urutan class.
            circles.forEach((el) => {
                const aktif = Number(el.dataset.circle) === step;
                el.style.backgroundColor = aktif ? '#2563eb' : '#e9effd';
                el.style.color = aktif ? '#ffffff' : '#2563eb';
            });

            labels.forEach((el) => {
                el.style.fontWeight = Number(el.dataset.label) === step ? '500' : '400';
            });

            lines.forEach((el) => {
                el.style.borderStyle = Number(el.dataset.line) < step ? 'solid' : 'dashed';
            });

            if (step === 3) {
                syncReview();
            }
        };

        /**
         * Mengirim lamaran PKL ke backend beserta seluruh jawaban pertanyaan.
         *
         * @param {HTMLButtonElement} button
         */
        const submitApplication = async (button) => {
            const storeUrl = root.dataset.storeUrl;
            if (!storeUrl) return;

            renderErrors([]);

            const originalText = button.textContent.trim();
            button.disabled = true;
            button.textContent = 'Mengirim...';

            try {
                const response = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': window.AppShared.csrfToken(),
                    },
                    body: JSON.stringify({ jawaban: collectAnswers() }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const messages = data?.errors
                        ? Object.values(data.errors).flat().map(String)
                        : [data?.message || 'Gagal mengirim lamaran. Periksa kembali isian Anda.'];
                    renderErrors(messages);
                    button.disabled = false;
                    button.textContent = originalText;
                    return;
                }

                window.location.href = root.dataset.redirectUrl || '/dashboard/siswa/mitra-pkl';
            } catch {
                renderErrors(['Terjadi gangguan jaringan saat mengirim lamaran.']);
                button.disabled = false;
                button.textContent = originalText;
            }
        };

        root.addEventListener('click', (e) => {
            const next = e.target.closest('[data-next]');
            const back = e.target.closest('[data-back]');
            const submit = e.target.closest('[data-submit-pengajuan]');

            if (next) {
                const target = Number(next.dataset.next);

                // Langkah 2 -> 3 hanya boleh dilanjutkan bila seluruh pertanyaan terjawab.
                if (Number(root.dataset.step) === 2 && target === 3) {
                    const errors = validateAnswers();
                    if (errors.length) {
                        renderErrors(errors);
                        return;
                    }

                    renderErrors([]);
                }

                render(target);
            }

            if (back) render(Number(back.dataset.back));
            if (submit) submitApplication(submit);
        });

        render(Number(root.dataset.step));
    });
})();