/*
 * PAPI Kostick: input jawaban klien (angka 0-9, 20 butir dalam 4 kolom x 5 baris), tab PAPI Standar yang
 * ikut berubah saat diketik, reset, dan tombol Kembali pop-up. Dipakai laman penuh (skoring/{id}/papi)
 * dan pop-up dari daftar skor. Panggil papiInit(elemenRoot) setelah markup dipasang (root = [data-papi]).
 * Skrip inline tidak jalan bila markup dipasang lewat innerHTML.
 */
(function () {
    function papiInit(root) {
        if (!root || root.dataset.papiAktif) return;
        root.dataset.papiAktif = '1';

        const form = root.querySelector('#form-papi');
        // Urutan DOM sudah sesuai nomor (kolom 1 atas ke bawah, lalu kolom 2, dst.), jadi Tab juga berurutan.
        const semua = Array.from(form.querySelectorAll('.papi-jawab'));
        const peta = new Map(semua.map((el) => [`${el.dataset.baris}:${el.dataset.kolom}`, el]));
        const terisi = root.querySelector('#papi-terisi');
        const total = Number(root.dataset.total);
        // Tabel konversi dari server (App\Support\PapiStandar::TABEL): indeks = angka mentah, null = rumus belum ada.
        const tabel = JSON.parse(root.dataset.tabel || '{}');

        const adaAngka = (el) => /^[0-9]$/.test(el.value);

        // Skor standar per butir; kosong bila belum diisi, "–" bila rumusnya belum tersedia.
        const hitungStandar = (el) => {
            if (!adaAngka(el)) return '';
            const deret = tabel[el.dataset.kode];
            const nilai = deret ? deret[Number(el.value)] : null;
            return nilai === null || nilai === undefined ? '–' : String(nilai);
        };

        const perbaruiTerisi = () => {
            const isi = semua.filter(adaAngka).length;
            terisi.textContent = `Terisi ${isi} dari ${total} butir`;
            semua.forEach((el) => {
                const sel = root.querySelector(`[data-standar="${el.dataset.indeks}"]`);
                if (sel) sel.textContent = hitungStandar(el);
            });
        };

        const pindah = (el, dBaris, dKolom) => {
            const tujuan = peta.get(`${Number(el.dataset.baris) + dBaris}:${Number(el.dataset.kolom) + dKolom}`);
            if (tujuan) tujuan.focus();
        };

        // Butir berikutnya = posisi berikutnya di DOM.
        const berikutnya = (el) => {
            const i = semua.indexOf(el);
            if (i >= 0 && i < semua.length - 1) semua[i + 1].focus();
        };

        semua.forEach((el) => {
            el.addEventListener('keydown', (e) => {
                if (/^[0-9]$/.test(e.key)) {
                    e.preventDefault();
                    el.value = e.key;
                    el.closest('.papi-butir').classList.remove('is-kosong');
                    perbaruiTerisi();
                    berikutnya(el);
                } else if (e.key === 'Backspace' || e.key === 'Delete') {
                    e.preventDefault();
                    el.value = '';
                    perbaruiTerisi();
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault(); pindah(el, 0, 1);
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault(); pindah(el, 0, -1);
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault(); pindah(el, 1, 0);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault(); pindah(el, -1, 0);
                } else if (e.key === 'Enter') {
                    // Enter pindah ke butir berikutnya, bukan mengirim formulir.
                    e.preventDefault(); berikutnya(el);
                } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey) {
                    // Selain angka 0-9 tidak diterima.
                    e.preventDefault();
                }
            });

            // Tempelan (paste) yang berisi selain angka dibersihkan; hanya satu digit yang tersisa.
            el.addEventListener('input', () => {
                el.value = el.value.replace(/[^0-9]/g, '').slice(-1);
                perbaruiTerisi();
            });

            el.addEventListener('focus', () => el.select());
        });

        // Tab input jawaban dan PAPI Standar.
        const tombolTab = Array.from(root.querySelectorAll('[data-tab]'));
        tombolTab.forEach((tombol) => {
            tombol.addEventListener('click', () => {
                tombolTab.forEach((t) => {
                    const aktif = t === tombol;
                    t.classList.toggle('is-aktif', aktif);
                    t.setAttribute('aria-selected', aktif ? 'true' : 'false');
                    root.querySelector(`[data-panel="${t.dataset.tab}"]`).hidden = !aktif;
                });
            });
        });

        // Reset: kosongkan semua isian di formulir (belum tersimpan sampai "Simpan jawaban").
        root.querySelector('#papi-reset').addEventListener('click', () => {
            if (!window.confirm('Reset semua jawaban PAPI Kostick yang sedang diisi?')) return;
            semua.forEach((el) => { el.value = ''; });
            perbaruiTerisi();
            semua[0]?.focus();
        });

        // Tombol Kembali di pop-up menutup dialog induknya (partial cfit-kembali, dari daftar skor).
        root.querySelectorAll('[data-tutup-cfit]').forEach((tombol) => tombol.addEventListener('click', () => {
            root.closest('dialog')?.close();
        }));

        form.addEventListener('submit', perbaruiTerisi);
        perbaruiTerisi();
    }

    window.papiInit = papiInit;
})();
