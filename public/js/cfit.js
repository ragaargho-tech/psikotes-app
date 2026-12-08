/*
 * CFIT 1 dan 2: pengisian ABC, hasil terhitung (mode +Pilihan), hasil manual (mode +Hasil), dan toast sekejap.
 * Dipakai laman penuh (skoring/{id}/cfit) dan pop-up dari daftar skor. Panggil cfitInit(elemenRoot)
 * setelah markup dipasang; toast diinisialisasi otomatis.
 */
(function () {
    function initToast(toast) {
        if (!toast || toast.dataset.toastAktif) return;
        toast.dataset.toastAktif = '1';

        // Muncul 300 ms, hilang setelah 5 detik, memudar 1 detik. Berhenti saat kursor di atasnya,
        // lalu hilang 1 detik setelah kursor pergi.
        let timer = null;
        const tutup = () => {
            clearTimeout(timer);
            toast.style.transition = 'opacity 1000ms linear';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 1000);
        };
        const mulai = (ms) => {
            clearTimeout(timer);
            timer = setTimeout(tutup, ms);
        };

        toast.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 300, easing: 'ease' });
        toast.addEventListener('mouseenter', () => clearTimeout(timer));
        toast.addEventListener('mouseleave', () => mulai(1000));
        toast.querySelector('[data-tutup-toast]')?.addEventListener('click', tutup);
        mulai(5000);
    }

    function cfitInit(root) {
        if (!root || root.dataset.cfitAktif) return;
        root.dataset.cfitAktif = '1';

        const DATA = JSON.parse(root.querySelector('[data-cfit-data]').textContent);
        const formPilihan = root.querySelector('#form-cfit');
        const formHasil = root.querySelector('#form-hasil');
        const semua = Array.from(formPilihan.querySelectorAll('.cfit-jawab'));
        const peta = new Map(semua.map((el) => [`${el.dataset.bagian}:${el.dataset.nomor}`, el]));
        const terisi = root.querySelector('[data-cfit-terisi]');
        const total = semua.length;
        const jenisSoal = root.querySelector('#cfit_jenis_soal');
        const hasilSel = (kunci) => root.querySelector(`[data-hasil="${kunci}"]`);
        const peringatanEl = root.querySelector('#hasil-peringatan');

        // Kategori IQ dari tab IQ (kategori_iq) sesuai nilai IQ.
        const kategoriUntuk = (iq) => {
            if (iq === null) return null;
            return DATA.kategori.find((k) => (k.min === null || iq >= k.min) && (k.max === null || iq <= k.max)) ?? null;
        };

        const hitungHasil = () => {
            const jenis = DATA.jenis[jenisSoal.value];
            const peringatan = [];
            const adaKunci = jenis.kunci.replace(/\./g, '').length > 0;
            if (!adaKunci) {
                peringatan.push(`Kunci ${jenis.label} belum diisi. Isi di Pengaturan Norma > CFIT > Kunci soal.`);
            }

            // Kunci per bagian: tiap butir memakai dua slot (kunci pertama dan kedua) di dalam string kunci.
            let offset = 0;
            let totalRs = 0;
            const rs = {};
            Object.keys(jenis.batas).forEach((bagian) => {
                const batasBagian = jenis.batas[bagian];
                const kunci = jenis.kunci.substr(offset, batasBagian * 2);
                offset += batasBagian * 2;
                const kunciButir = (i) => [kunci[i * 2] ?? '.', kunci[i * 2 + 1] ?? '.'];

                const jawab = semua.filter((el) => el.dataset.bagian === bagian);
                const jumlahJawab = jawab.filter((el) => /^[A-E]$/.test(el.value)).length;
                let jumlahKunci = 0;
                for (let i = 0; i < batasBagian; i++) {
                    if (kunciButir(i).some((h) => h !== '.')) jumlahKunci++;
                }

                if (adaKunci && jumlahKunci !== batasBagian) {
                    peringatan.push(`Bagian ${bagian}: kunci berisi ${jumlahKunci} soal, seharusnya ${batasBagian}.`);
                }
                if (jumlahJawab !== batasBagian) {
                    peringatan.push(`Bagian ${bagian}: jawaban terisi ${jumlahJawab} dari ${batasBagian} soal.`);
                }

                // Jawaban benar bila sama dengan salah satu dari dua kunci butirnya.
                let cocok = 0;
                jawab.forEach((el) => {
                    const [pertama, kedua] = kunciButir(Number(el.dataset.nomor) - 1);
                    if ((pertama !== '.' && el.value === pertama) || (kedua !== '.' && el.value === kedua)) cocok++;
                });
                rs[bagian] = adaKunci ? cocok : null;
                totalRs += cocok;
            });

            Object.keys(jenis.batas).forEach((bagian) => {
                hasilSel(`rs-${bagian}`).textContent = rs[bagian] === null ? '-' : String(rs[bagian]);
            });
            hasilSel('total').textContent = adaKunci ? String(totalRs) : '-';

            // IQ: Tabel B Skala 3 pada skor total dan kolom usia peserta.
            let iq = null;
            if (adaKunci) {
                if (DATA.kolom === null) {
                    peringatan.push('Tanggal lahir belum diisi, IQ belum bisa ditentukan.');
                } else {
                    const baris = DATA.tabelB.find((b) => b.skor_total === totalRs);
                    const nilai = baris?.iq[DATA.kolom];
                    iq = nilai && /^\d+$/.test(nilai) ? Number(nilai) : null;
                }
            }
            hasilSel('iq').textContent = iq === null ? '-' : String(iq);
            hasilSel('kategori').textContent = kategoriUntuk(iq)?.kategori ?? '-';

            peringatanEl.innerHTML = '';
            peringatanEl.classList.toggle('hidden', peringatan.length === 0);
            peringatan.forEach((teks) => {
                const p = document.createElement('p');
                p.className = 'm-0';
                p.textContent = teks;
                peringatanEl.appendChild(p);
            });
        };

        const perbaruiTerisi = () => {
            const isi = semua.filter((el) => /^[A-E]$/.test(el.value)).length;
            terisi.textContent = `Terisi ${isi} dari ${total} butir`;
            hitungHasil();
        };

        jenisSoal.addEventListener('change', hitungHasil);

        // Pindah ke sel lain: dBagian = kolom bagian, dNomor = baris nomor.
        const pindah = (el, dBagian, dNomor) => {
            const tujuan = peta.get(`${Number(el.dataset.bagian) + dBagian}:${Number(el.dataset.nomor) + dNomor}`);
            if (tujuan) tujuan.focus();
        };

        // Nomor berikutnya = posisi berikutnya di DOM (bagian 1 dari atas ke bawah, lalu bagian 2, dan seterusnya).
        const berikutnya = (el) => {
            const i = semua.indexOf(el);
            if (i >= 0 && i < semua.length - 1) semua[i + 1].focus();
        };

        // Tempel blok dari Excel: baris = nomor (ke bawah), kolom = bagian (ke kanan), mulai dari sel ini.
        const tempelBlok = (awal, teks) => {
            const baris = teks.replace(/\r/g, '').replace(/\n+$/, '').split('\n');
            baris.forEach((isiBaris, r) => {
                // Kolom nomor (angka) dilewati; hanya kolom jawaban yang dipakai.
                isiBaris.split('\t').filter((t) => !/^\s*\d+\s*$/.test(t)).forEach((t, c) => {
                    const tujuan = peta.get(`${Number(awal.dataset.bagian) + c}:${Number(awal.dataset.nomor) + r}`);
                    if (!tujuan) return;
                    const nilai = t.trim().toUpperCase();
                    if (nilai === '') {
                        tujuan.value = '';
                    } else if (/^[A-E]$/.test(nilai)) {
                        tujuan.value = nilai;
                    }
                    // Teks lain (bukan A sampai E) dilewati dan isian tidak berubah.
                });
            });
            perbaruiTerisi();
        };

        semua.forEach((el) => {
            el.addEventListener('keydown', (e) => {
                const huruf = e.key.toUpperCase();

                if (['A', 'B', 'C', 'D', 'E'].includes(huruf)) {
                    e.preventDefault();
                    el.value = huruf;
                    perbaruiTerisi();
                    berikutnya(el);
                } else if (e.key === 'Backspace' || e.key === 'Delete') {
                    e.preventDefault();
                    el.value = '';
                    perbaruiTerisi();
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault(); pindah(el, 0, 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault(); pindah(el, 0, -1);
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault(); pindah(el, 1, 0);
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault(); pindah(el, -1, 0);
                } else if (e.key === 'Enter') {
                    e.preventDefault(); berikutnya(el);
                } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey) {
                    // Karakter selain A sampai E tidak diterima.
                    e.preventDefault();
                }
            });

            el.addEventListener('focus', () => el.select());

            el.addEventListener('paste', (e) => {
                const teks = e.clipboardData?.getData('text/plain') ?? '';
                if (teks === '') return;
                e.preventDefault();
                tempelBlok(el, teks);
            });
        });

        // Mode +Hasil: RS per subtes dan IQ diketik; total dan kategori ikut terhitung.
        const subtesManual = Array.from(formHasil.querySelectorAll('[data-subtes]'));
        const iqManual = formHasil.querySelector('[data-iq-manual]');
        const hitungManual = () => {
            const totalManual = subtesManual.reduce((jumlah, el) => jumlah + (Number(el.value) || 0), 0);
            formHasil.querySelector('[data-hasil-manual="total"]').textContent = String(totalManual);
            const iq = iqManual.value === '' ? null : Number(iqManual.value);
            formHasil.querySelector('[data-hasil-manual="kategori"]').textContent = kategoriUntuk(iq)?.kategori ?? '-';
        };
        subtesManual.forEach((el) => el.addEventListener('input', hitungManual));
        iqManual.addEventListener('input', () => {
            iqInfo.classList.add('hidden');
            hitungManual();
        });

        // Ikon sinkron: IQ dihitung dari total RS lewat Tabel B Skala 3, kolom usia saat tes. Hasilnya bisa diubah manual.
        const iqInfo = formHasil.querySelector('[data-iq-info]');
        formHasil.querySelector('[data-hitung-iq]')?.addEventListener('click', () => {
            const total = subtesManual.reduce((jumlah, el) => jumlah + (Number(el.value) || 0), 0);
            let pesan = '';
            if (DATA.kolom === null) {
                pesan = 'Tanggal lahir belum diisi, IQ belum bisa dihitung.';
            } else {
                const nilai = DATA.tabelB.find((b) => b.skor_total === total)?.iq[DATA.kolom];
                if (nilai && /^\d+$/.test(nilai)) {
                    iqManual.value = nilai;
                } else {
                    pesan = `Total RS ${total} tidak ada di Tabel B untuk usia ini.`;
                }
            }
            iqInfo.textContent = pesan;
            iqInfo.classList.toggle('hidden', pesan === '');
            hitungManual();
        });

        // Pilihan mode: +Pilihan atau +Hasil. Hanya satu form yang tampil dan dikirim.
        // Awal: kedua panel tersembunyi. Mode null = tidak ada panel yang terbuka.
        // Dropdown mode: "Input Jawaban" menampilkan CFIT 2, "Input Hasil" menampilkan CFIT 2 Hasil.
        // Yang disimpan adalah data dari mode yang dipilih. Kosong = tidak ada panel yang terbuka.
        const pemilihMode = root.querySelector('[data-mode-pilih]');
        const setMode = (mode) => {
            formPilihan.classList.toggle('hidden', mode !== 'pilihan');
            formHasil.classList.toggle('hidden', mode !== 'hasil');
            if (mode === 'hasil') hitungManual();
        };
        pemilihMode.addEventListener('change', () => setMode(pemilihMode.value || null));

        // Reset: menghapus semua jawaban dan hasil yang tersimpan, setelah konfirmasi.
        root.querySelector('#form-reset')?.addEventListener('submit', (e) => {
            if (!window.confirm('Reset semua jawaban dan hasil CFIT peserta ini? Data yang sudah tersimpan akan dihapus.')) {
                e.preventDefault();
            }
        });

        // Tombol Kembali di pop-up menutup dialog induknya.
        root.querySelectorAll('[data-tutup-cfit]').forEach((tombol) => tombol.addEventListener('click', () => {
            root.closest('dialog')?.close();
        }));

        // Mode awal mengikuti pilihan dropdown dari server (mode terakhir yang disimpan).
        setMode(pemilihMode.value || null);
        perbaruiTerisi();
        hitungManual();
    }

    window.cfitInit = cfitInit;

    const mulaiToast = () => document.querySelectorAll('#toast-cfit').forEach(initToast);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulaiToast);
    } else {
        mulaiToast();
    }
})();
