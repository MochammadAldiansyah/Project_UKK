/**
 * @file profil.js
 * @description Interaksi halaman Profil Perusahaan: pratinjau logo, dropdown
 * pencarian bidang industri, peta titik perusahaan (Leaflet + OpenStreetMap),
 * pengisian otomatis kota/provinsi/kode pos, serta modal ajukan ulang verifikasi.
 *
 * Tidak ada pengiriman form lewat AJAX: seluruh form memakai submit biasa,
 * sehingga validasi backend tetap menjadi penentu tunggal.
 *
 * Pencarian lokasi dikerjakan dari browser langsung ke Nominatim, bukan lewat
 * server: PHP bawaan XAMPP sering tidak punya CA bundle sehingga permintaan
 * HTTPS dari server gagal ("SSL certificate ... unable to get local issuer
 * certificate"), sedangkan browser memakai penyimpanan sertifikat sistem.
 */

(() => {
    'use strict';

    /** Titik tengah awal peta bila perusahaan belum punya koordinat. */
    const PUSAT_INDONESIA = [-7.2575, 112.7521];

    /** Endpoint pencarian OpenStreetMap. */
    const NOMINATIM = 'https://nominatim.openstreetmap.org/search';

    const root = document.getElementById('profil-perusahaan');
    if (!root) return;

    /**
     * Meminta hasil pencarian ke Nominatim.
     *
     * @param {Record<string, string|number>} parameter
     * @returns {Promise<Array<object>>}
     */
    const cariNominatim = async (parameter) => {
        const url = new URL(NOMINATIM);

        url.searchParams.set('format', 'jsonv2');
        url.searchParams.set('countrycodes', 'id');
        url.searchParams.set('addressdetails', '1');

        Object.entries(parameter).forEach(([kunci, nilai]) => url.searchParams.set(kunci, String(nilai)));

        const respons = await fetch(url, { headers: { Accept: 'application/json' } });

        if (!respons.ok) return [];

        const data = await respons.json();

        return Array.isArray(data) ? data : [];
    };

    /* ------------------------------------------------------------------ */
    /* Logo perusahaan                                                     */
    /* ------------------------------------------------------------------ */

    const siapkanLogo = () => {
        const input = root.querySelector('#logo');
        const label = root.querySelector('[data-logo-label]');
        const nama = root.querySelector('[data-logo-nama]');
        const pratinjau = root.querySelector('[data-logo-preview]');

        if (!input || !pratinjau) return;

        const awal = pratinjau.cloneNode(true);

        input.addEventListener('change', () => {
            const berkas = input.files?.[0];

            if (!berkas) return;

            const url = URL.createObjectURL(berkas);
            const gambar = document.createElement('img');

            gambar.src = url;
            gambar.alt = 'Pratinjau logo perusahaan';
            gambar.setAttribute('data-logo-preview', '');
            gambar.className = 'size-[100px] rounded-full object-cover';
            gambar.width = 100;
            gambar.height = 100;
            gambar.addEventListener('load', () => URL.revokeObjectURL(url), { once: true });

            pratinjau.replaceWith(gambar);

            if (label) label.textContent = 'Ganti Logo Perusahaan';
            if (nama) {
                nama.textContent = berkas.name;
                nama.classList.remove('hidden');
            }
        });

        // Tombol Batal mengembalikan logo ke keadaan tersimpan.
        input.form?.addEventListener('reset', () => {
            window.setTimeout(() => {
                root.querySelector('[data-logo-preview]')?.replaceWith(awal.cloneNode(true));

                if (label) label.textContent = awal.tagName === 'IMG' ? 'Ganti Logo Perusahaan' : 'Ubah Logo Perusahaan';
                if (nama) {
                    nama.textContent = '';
                    nama.classList.add('hidden');
                }
            }, 0);
        });
    };

    /* ------------------------------------------------------------------ */
    /* Dropdown pencarian bidang industri                                  */
    /* ------------------------------------------------------------------ */

    const siapkanIndustri = () => {
        root.querySelectorAll('[data-industri-picker]').forEach((picker) => {
            const panel = picker.querySelector('[data-industri-panel]');
            const nilai = picker.querySelector('[data-industri-value]');
            const cari = picker.querySelector('[data-industri-cari]');
            const kosong = picker.querySelector('[data-industri-kosong]');

            if (!panel || !cari) return;

            const buka = (terbuka) => {
                panel.classList.toggle('hidden', !terbuka);
                panel.classList.toggle('flex', terbuka);
                cari.setAttribute('aria-expanded', String(terbuka));
            };

            // Daftar terbuka saat kolom pencarian difokuskan atau diketik.
            cari.addEventListener('focus', () => buka(true));
            cari.addEventListener('click', () => buka(true));

            // Enter pada kolom pencarian tidak boleh mengirim form profil.
            cari.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') event.preventDefault();
                if (event.key === 'Escape') buka(false);
            });

            // Menutup saat klik di luar, tanpa mengganggu klik pada opsinya.
            document.addEventListener('click', (event) => {
                if (!picker.contains(event.target)) buka(false);
            });

            cari.addEventListener('input', () => {
                const kata = cari.value.trim().toLowerCase();
                let jumlah = 0;

                buka(true);

                picker.querySelectorAll('[data-industri-grup]').forEach((grup) => {
                    let terlihat = 0;

                    grup.querySelectorAll('[data-industri-opsi]').forEach((opsi) => {
                        const cocok = opsi.dataset.nilai.toLowerCase().includes(kata);
                        opsi.classList.toggle('hidden', !cocok);
                        if (cocok) terlihat += 1;
                    });

                    grup.classList.toggle('hidden', terlihat === 0);
                    jumlah += terlihat;
                });

                kosong?.classList.toggle('hidden', jumlah !== 0);
            });

            panel.querySelectorAll('[data-industri-opsi]').forEach((opsi) => {
                opsi.addEventListener('click', () => {
                    const terpilih = opsi.dataset.nilai;

                    if (nilai) nilai.value = terpilih;
                    // Kolom pencarian sekaligus menjadi tampilan nilai terpilih.
                    cari.value = terpilih;

                    panel.querySelectorAll('[data-industri-opsi]').forEach((item) => {
                        const aktif = item === opsi;
                        item.setAttribute('aria-selected', String(aktif));
                        item.classList.toggle('bg-[#e9effd]', aktif);
                        item.classList.toggle('font-medium', aktif);
                        item.classList.toggle('text-[#2563eb]', aktif);
                    });

                    buka(false);
                });
            });
        });
    };

    /* ------------------------------------------------------------------ */
    /* Peta titik perusahaan                                               */
    /* ------------------------------------------------------------------ */

    const siapkanPeta = () => {
        const wadah = root.querySelector('[data-peta-perusahaan]');
        if (!wadah || typeof window.L === 'undefined') return;

        const latitude = root.querySelector('[data-latitude-input]');
        const longitude = root.querySelector('[data-longitude-input]');
        const status = wadah.querySelector('[data-peta-status]');
        const provinsi = root.querySelector('[data-provinsi-input]');
        const kota = root.querySelector('[data-kota-input]');
        const kodePos = root.querySelector('[data-kode-pos-input]');
        const datalistKota = root.querySelector('[data-kota-datalist]');

        // Tombol & kolom pencarian alamat di bawah peta.
        const toggleCari = root.querySelector('[data-peta-tombol]');
        const wrapCari = root.querySelector('[data-peta-cari-wrap]');
        const kolomCari = root.querySelector('[data-peta-cari]');
        const tombolCari = root.querySelector('[data-peta-cari-aksi]');

        const awalLat = parseFloat(wadah.dataset.latitude);
        const awalLng = parseFloat(wadah.dataset.longitude);
        const punyaKoordinat = Number.isFinite(awalLat) && Number.isFinite(awalLng);

        const peta = L.map(wadah.querySelector('[data-peta-kanvas]')).setView(
            punyaKoordinat ? [awalLat, awalLng] : PUSAT_INDONESIA,
            punyaKoordinat ? 16 : 11
        );

        // Saran kota per provinsi, dibaca dari datalist yang dirender Blade.
        const saranKota = new Map();

        root.querySelectorAll('[data-kota-datalist] option').forEach((option) => {
            const kunci = option.dataset.provinsi ?? '';
            saranKota.set(kunci, [...(saranKota.get(kunci) ?? []), option.value]);
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(peta);

        // Penanda hanya dibuat setelah titik diketahui, supaya tidak muncul di
        // tengah laut saat perusahaan belum pernah mengatur lokasi.
        let penanda = punyaKoordinat ? L.marker([awalLat, awalLng], { draggable: true }).addTo(peta) : null;

        const keterangan = (teks) => {
            if (!status) return;

            status.textContent = teks;
            status.classList.toggle('hidden', teks === '');
        };

/** Menyalin koordinat penanda ke isian tersembunyi. */
        const simpanTitik = (lat, lng) => {
            if (latitude) latitude.value = lat.toFixed(7);
            if (longitude) longitude.value = lng.toFixed(7);
        };

        /**
         * Mengisi kota/provinsi/kode pos dari hasil pencarian.
         *
         * Nilai yang sudah diubah manual tidak ditimpa, supaya hasil deteksi
         * tidak menghapus koreksi pengguna.
         *
         * @param {object} bagianAlamat
         */
        const isiWilayah = (bagianAlamat) => {
            const isi = (field, nilai) => {
                if (!field || !nilai) return;
                if (field.value.trim() !== '' && field.value !== field.dataset.isiOtomatis) return;

                field.value = nilai;
                field.dataset.isiOtomatis = nilai;
            };

            isi(provinsi, bagianAlamat.state);
            isi(kodePos, bagianAlamat.postcode);
            isi(kota, bagianAlamat.city ?? bagianAlamat.town ?? bagianAlamat.municipality ?? bagianAlamat.county);
        };

        /**
         * Mencari wilayah dari sebuah titik di peta (pencarian balik).
         *
         * @param {number} lat
         * @param {number} lng
         */
        const deteksiWilayah = async (lat, lng) => {
            try {
                const url = new URL(NOMINATIM.replace('/search', '/reverse'));

                url.searchParams.set('format', 'jsonv2');
                url.searchParams.set('lat', String(lat));
                url.searchParams.set('lon', String(lng));

                const respons = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!respons.ok) return;

                const data = await respons.json();
                if (data?.address) isiWilayah(data.address);
            } catch {
                // Deteksi wilayah bersifat bantuan; kegagalan cukup diabaikan.
            }
        };

        /** Sinkronisasi titik penanda setelah dibuat atau digeser pengguna. */
        const ikatGeser = () => {
            penanda?.off('dragend').on('dragend', () => {
                const posisi = penanda.getLatLng();
                simpanTitik(posisi.lat, posisi.lng);
                deteksiWilayah(posisi.lat, posisi.lng);
            });
        };

        const pasangTitik = (lat, lng, zoom = 16, kenaliWilayah = false) => {
            simpanTitik(lat, lng);

            if (!penanda) {
                penanda = L.marker([lat, lng], { draggable: true }).addTo(peta);
                ikatGeser();
            } else {
                penanda.setLatLng([lat, lng]);
            }

            peta.setView([lat, lng], zoom);

            if (kenaliWilayah) deteksiWilayah(lat, lng);
        };

        ikatGeser();

        // Klik peta memindahkan penanda sekaligus mengenali wilayahnya.
        peta.on('click', (event) => pasangTitik(event.latlng.lat, event.latlng.lng, peta.getZoom(), true));

        /**
         * Mencari koordinat dari alamat yang diketik, lalu mengisi kota,
         * provinsi, dan kode pos dari hasil pencarian yang sama.
         */
        const cariDariAlamat = async () => {
            const teks = (kolomCari?.value ?? '').trim();

            if (teks.length < 4) {
                keterangan('Isi alamat yang ingin dicari terlebih dahulu.');
                kolomCari?.focus({ preventScroll: true });
                return;
            }

            keterangan('Mencari lokasi…');

            try {
                const hasil = await cariNominatim({ q: teks, limit: 1 });
                const lokasi = hasil[0];

                if (!lokasi) {
                    keterangan('Lokasi tidak ditemukan. Geser penanda secara manual.');
                    return;
                }

                pasangTitik(parseFloat(lokasi.lat), parseFloat(lokasi.lon));
                if (lokasi.address) isiWilayah(lokasi.address);
                keterangan('');
            } catch {
                keterangan('Pencarian lokasi gagal. Geser penanda secara manual.');
            }
        };

        // "Atur titik perusahaan" membuka kolom pencarian alamat di bawah peta.
        toggleCari?.addEventListener('click', () => {
            const tersembunyi = wrapCari?.classList.contains('hidden') ?? false;

            wrapCari?.classList.toggle('hidden', !tersembunyi);
            wrapCari?.classList.toggle('flex', tersembunyi);

            if (tersembunyi) kolomCari?.focus({ preventScroll: true });
        });

        tombolCari?.addEventListener('click', cariDariAlamat);

        // Enter di kolom pencarian alamat tidak boleh mengirim form profil.
        kolomCari?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                cariDariAlamat();
            }
        });

        // Provinsi berubah: saran kota ikut menyesuaikan.
        provinsi?.addEventListener('change', () => {
            const daftar = saranKota.get(provinsi.value) ?? [];

            if (!datalistKota) return;

            datalistKota.innerHTML = daftar
                .map((nama) => `<option value="${nama.replace(/"/g, '&quot;')}"></option>`)
                .join('');
        });

        // Leaflet menghitung ukuran container setelah font & layout selesai.
        window.setTimeout(() => peta.invalidateSize(), 200);
    };

    /* ------------------------------------------------------------------ */
    /* Modal ajukan ulang verifikasi                                       */
    /* ------------------------------------------------------------------ */

    const siapkanVerifikasiUlang = () => {
        const modal = document.getElementById('verifikasi-ulang-modal');
        if (!modal) return;

        const panel = modal.querySelector('[data-verifikasi-panel]');
        const pemicu = root.querySelector('[data-verifikasi-ulang]');
        const input = modal.querySelector('input[type="file"]');
        const nama = modal.querySelector('[data-nib-nama]');
        const tersimpan = modal.querySelector('[data-nib-tersimpan]');
        const kosong = modal.querySelector('[data-nib-kosong]');

        const buka = () => {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            window.AppShared?.lockScroll?.();
            panel?.focus({ preventScroll: true });
        };

        const tutup = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            window.AppShared?.unlockScroll?.();
            pemicu?.focus({ preventScroll: true });
        };

        pemicu?.addEventListener('click', buka);
        modal.querySelector('[data-verifikasi-tutup]')?.addEventListener('click', tutup);

        modal.addEventListener('click', (event) => {
            if (event.target === modal) tutup();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) tutup();
        });

        input?.addEventListener('change', () => {
            const berkas = input.files?.[0];

            if (!berkas) return;

            tersimpan?.classList.add('hidden');
            kosong?.classList.add('hidden');

            if (nama) {
                nama.textContent = `Berkas dipilih: ${berkas.name} — diunggah saat menekan Ajukan Verifikasi Ulang.`;
                nama.classList.remove('hidden');
            }
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        siapkanLogo();
        siapkanIndustri();
        siapkanPeta();
        siapkanVerifikasiUlang();
    });
})();