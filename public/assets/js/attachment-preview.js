/**
 * @file attachment-preview.js
 * @description Penampil lampiran bersama (jurnal & izin): merender gambar, PDF,
 * atau tautan dokumen ke sebuah container.
 */

(() => {
    'use strict';

    const app = (window.AttachmentPreview = window.AttachmentPreview || {});

    const PDF_PATTERN = /\.pdf($|[?#])/i;
    const DOCUMENT_PATTERN = /\.(docx?|xlsx?|pptx?)($|[?#])/i;

    /**
     * Melakukan escape HTML untuk atribut.
     *
     * @param {string|null|undefined} value
     * @returns {string}
     */
    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    /**
     * Merender lampiran ke dalam container sesuai tipe berkasnya.
     *
     * @param {HTMLElement|null} container
     * @param {string|null} url
     * @param {{emptyMessage?: string, iframeClass?: string, imageClass?: string}} [options]
     */
    app.render = function renderAttachment(container, url, options = {}) {
        if (!container) {
            return;
        }

        const {
            emptyMessage = '',
            iframeClass = 'h-[420px] w-full rounded-xl border border-[#e7edf5]',
            imageClass = 'max-h-[240px] w-full rounded-xl object-cover',
        } = options;

        container.innerHTML = '';

        if (!url) {
            container.classList.add('hidden');
            if (emptyMessage) {
                container.innerHTML = `<p class="text-sm text-[#667182]">${escapeHtml(emptyMessage)}</p>`;
                container.classList.remove('hidden');
            }
            return;
        }

        container.classList.remove('hidden');

        if (PDF_PATTERN.test(url)) {
            container.innerHTML = `<iframe src="${escapeHtml(url)}" title="Lampiran PDF" class="${iframeClass}"></iframe>`;
            return;
        }

        if (DOCUMENT_PATTERN.test(url)) {
            container.innerHTML = `
                <a href="${escapeHtml(url)}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#e9effd] px-4 py-2 text-sm font-medium text-[#2563EB] transition-colors hover:bg-[#dee8fc]">
                    Buka lampiran dokumen
                </a>
            `;
            return;
        }

        container.innerHTML = `<img src="${escapeHtml(url)}" alt="Lampiran bukti" class="${imageClass}">`;
    };
})();