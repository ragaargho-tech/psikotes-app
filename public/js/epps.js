/*
 * EPPS: input jawaban A/B (225 butir), tab Input Jawaban dan Hasil, reset, dan tombol Kembali pop-up.
 * Dipakai laman penuh (skoring/{id}/epps) dan pop-up dari daftar skor. Panggil eppsInit(elemenRoot)
 * setelah markup dipasang (root = [data-epps]). Skrip inline tidak jalan bila markup dipasang lewat innerHTML.
 */
(function () {
    function eppsInit(root) {
        if (!root || root.dataset.eppsAktif) return;
        root.dataset.eppsAktif = '1';

        const form = root.querySelector('#form-epps');
        const semua = Array.from(form.querySelectorAll('.epps-jawab'));
        const peta = new Map(semua.map((el) => [`${el.dataset.baris}:${el.dataset.kolom}`, el]));
        const terisi = root.querySelector('#epps-terisi');
        const total = Number(root.dataset.total);

        const perbaruiTerisi = () => {
            const isi = semua.filter((el) => el.value === 'A' || el.value === 'B').length;
            terisi.textContent = `Terisi ${isi} dari ${total} butir`;
        };

        const pindah = (el, dBaris, dKolom) => {
            const tujuan = peta.get(`${Number(el.dataset.baris) + dBaris}:${Number(el.dataset.kolom) + dKolom}`);
            if (tujuan) tujuan.focus();
        };

        // Nomor berikutnya = posisi berikutnya di DOM (sudah berurutan 1, 2, 3, ...).
        const berikutnya = (el) => {
            const i = semua.indexOf(el);
            if (i >= 0 && i < semua.length - 1) semua[i + 1].focus();
        };

        // Butir yang tadinya ditandai kosong kembali normal setelah diisi.
        const tandaiTerisi = (el) => {
            el.closest('.epps-butir').classList.remove('is-kosong');
            el.closest('.epps-butir').querySelector('.epps-ikon-kosong')?.remove();
        };

        semua.forEach((el) => {
            el.addEventListener('keydown', (e) => {
                const huruf = e.key.toUpperCase();

                if (huruf === 'A' || huruf === 'B') {
                    e.preventDefault();
                    el.value = huruf;
                    tandaiTerisi(el);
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
                    // Karakter selain A/B tidak diterima.
                    e.preventDefault();
                }
            });

            el.addEventListener('focus', () => el.select());
        });

        // Tab input jawaban dan hasil.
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
        root.querySelector('#epps-reset').addEventListener('click', () => {
            if (!window.confirm('Reset semua jawaban EPPS yang sedang diisi?')) return;
            semua.forEach((el) => {
                el.value = '';
                tandaiTerisi(el);
            });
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

    window.eppsInit = eppsInit;
})();
