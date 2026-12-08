import {
    createIcons,
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Bell,
    BookOpen,
    Copy,
    Download,
    DoorOpen,
    Eye,
    Building2,
    ChevronDown,
    ClipboardList,
    FileText,
    Hash,
    Maximize,
    Menu,
    Moon,
    NotebookPen,
    LogOut,
    House,
    Scale,
    Search,
    Settings,
    Sun,
    UserRound,
    Users,
    Pencil,
    RotateCcw,
    School,
    Trash2,
    TriangleAlert,
    Upload,
    Sigma,
} from 'lucide';

const ikon = {
        ArrowDown,
        ArrowUp,
        ArrowUpDown,
        Copy,
        Download,
        Bell,
        BookOpen,
        Building2,
        ChevronDown,
        ClipboardList,
        Eye,
        FileText,
        Hash,
        Maximize,
        Menu,
        Moon,
        NotebookPen,
        LogOut,
        House,
        Scale,
        Search,
        Settings,
        Sun,
        UserRound,
        Users,
        Pencil,
        RotateCcw,
        School,
        Trash2,
        TriangleAlert,
        Upload,
        DoorOpen,
        Sigma,
};
const segarkanIkon = () => createIcons({ icons: ikon });
segarkanIkon();

const body = document.body;
const root = document.documentElement;

const closeDropdowns = () => {
    document.querySelectorAll('.app-dropdown.show').forEach((dropdown) => dropdown.classList.remove('show'));
};

document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
    if (window.innerWidth > 991) {
        body.classList.toggle('sidebar-collapsed');
    } else {
        body.classList.toggle('nav-open');
    }
});

document.getElementById('sidebar-mask')?.addEventListener('click', () => {
    body.classList.remove('nav-open');
});

document.querySelectorAll('[data-dropdown-toggle]').forEach((button) => {
    button.addEventListener('click', (event) => {
        event.stopPropagation();
        const dropdown = button.parentElement;
        const wasOpen = dropdown.classList.contains('show');
        closeDropdowns();

        if (!wasOpen) {
            dropdown.classList.add('show');
        }
    });
});

document.addEventListener('click', closeDropdowns);

document.getElementById('theme-toggle')?.addEventListener('click', () => {
    const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
});

// Tombol kode layout: menampilkan label area (mis. TLH-1) di tiap bagian layar. Pilihan diingat di browser.
const areaToggle = document.getElementById('area-toggle');

const terapkanKodeArea = (aktif) => {
    root.classList.toggle('show-area', aktif);
    areaToggle?.setAttribute('aria-pressed', String(aktif));
    areaToggle?.classList.toggle('is-active', aktif);
};

terapkanKodeArea(localStorage.getItem('showArea') === '1');

areaToggle?.addEventListener('click', () => {
    const aktif = !root.classList.contains('show-area');
    localStorage.setItem('showArea', aktif ? '1' : '0');
    terapkanKodeArea(aktif);
});

document.getElementById('fullscreen-toggle')?.addEventListener('click', () => {
    if (document.fullscreenElement) {
        document.exitFullscreen();
    } else {
        root.requestFullscreen?.();
    }
});

// Popup konfirmasi hapus (komponen x-konfirmasi-hapus). Tombol pemicu: data-hapus-url dan data-hapus-nama.
const dialogHapus = document.getElementById('dialog-hapus');

if (dialogHapus) {
    document.addEventListener('click', (event) => {
        const pemicu = event.target.closest('[data-hapus-url]');

        if (!pemicu) {
            return;
        }

        document.getElementById('dialog-hapus-form').action = pemicu.dataset.hapusUrl;
        document.getElementById('dialog-hapus-nama').textContent = pemicu.dataset.hapusNama || 'Data ini';
        dialogHapus.showModal();
    });

    dialogHapus.querySelector('[data-tutup-dialog]').addEventListener('click', () => dialogHapus.close());

    // Klik di luar kotak popup juga membatalkan.
    dialogHapus.addEventListener('click', (event) => {
        if (event.target === dialogHapus) {
            dialogHapus.close();
        }
    });
}


/*
 * Tabel data (atribut data-tabel-urut): menambah kolom centang di depan, memberi tombol urut di setiap judul kolom
 * (kecuali Aksi), dan mengurutkan baris yang tampil di halaman itu. Tabel Sesi tes punya urutan dan centang sendiri
 * dari server, jadi tidak diubah di sini.
 */
const urutanKolom = (a, b) => {
    const angka = /^-?\d+([.,]\d+)?$/;
    if (angka.test(a) && angka.test(b)) {
        return parseFloat(a.replace(',', '.')) - parseFloat(b.replace(',', '.'));
    }
    return a.localeCompare(b, 'id', { numeric: true, sensitivity: 'base' });
};

const perbaruiPanahKolom = (tabel, aktif, arah) => {
    tabel.querySelectorAll('thead th[data-kolom] .tabel-urut-ikon').forEach((span) => {
        const th = span.closest('th');
        const sedangAktif = th === aktif;
        span.innerHTML = `<i data-lucide="${sedangAktif ? (arah === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'}"></i>`;
        span.classList.toggle('tabel-urut-netral', !sedangAktif);
    });
    segarkanIkon();
};

const urutkanTabel = (tabel, th) => {
    const tbody = tabel.querySelector('tbody');
    const kolom = Number(th.dataset.kolom);
    const arah = th.dataset.arah === 'asc' ? 'desc' : 'asc';
    th.dataset.arah = arah;

    const baris = Array.from(tbody.rows);
    baris.sort((x, y) => {
        const a = x.cells[kolom]?.textContent.trim() ?? '';
        const b = y.cells[kolom]?.textContent.trim() ?? '';
        const hasil = urutanKolom(a, b);
        return arah === 'asc' ? hasil : -hasil;
    });
    baris.forEach((tr) => tbody.appendChild(tr));
    perbaruiPanahKolom(tabel, th, arah);
};

const bangunTabelData = (tabel) => {
    if (tabel.dataset.siap === '1') {
        return;
    }
    tabel.dataset.siap = '1';

    const barisJudul = tabel.querySelector('thead tr');
    const tbody = tabel.querySelector('tbody');
    if (!barisJudul || !tbody) {
        return;
    }

    // Kolom centang di depan.
    const thPilih = document.createElement('th');
    thPilih.className = 'kolom-pilih w-10';
    thPilih.innerHTML = '<input type="checkbox" class="pilih-semua h-4 w-4 cursor-pointer" aria-label="Pilih semua baris">';
    barisJudul.prepend(thPilih);

    // Judul kolom bisa diurutkan, kecuali kolom Aksi dan kolom kosong.
    Array.from(barisJudul.children).slice(1).forEach((th, indeks) => {
        const judul = th.textContent.trim();
        if (judul === '' || judul === 'Aksi') {
            return;
        }
        th.dataset.kolom = String(indeks + 1);
        th.dataset.arah = 'desc';
        th.innerHTML = '';
        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.className = 'siswa-urut';
        const teks = document.createElement('span');
        teks.textContent = judul;
        const ikonSpan = document.createElement('span');
        ikonSpan.className = 'tabel-urut-ikon tabel-urut-netral';
        ikonSpan.innerHTML = '<i data-lucide="arrow-up-down"></i>';
        tombol.append(teks, ikonSpan);
        tombol.addEventListener('click', () => urutkanTabel(tabel, th));
        th.appendChild(tombol);
    });

    // Centang di setiap baris.
    tbody.querySelectorAll('tr').forEach((tr) => {
        const td = document.createElement('td');
        td.className = 'kolom-pilih';
        td.innerHTML = '<input type="checkbox" class="pilih-baris h-4 w-4 cursor-pointer" aria-label="Pilih baris">';
        tr.prepend(td);
    });

    const semua = thPilih.querySelector('.pilih-semua');
    const perbaruiSemua = () => {
        const semuaBaris = Array.from(tbody.querySelectorAll('.pilih-baris'));
        const terpilih = semuaBaris.filter((c) => c.checked).length;
        semua.checked = semuaBaris.length > 0 && terpilih === semuaBaris.length;
        semua.indeterminate = terpilih > 0 && terpilih < semuaBaris.length;
    };
    semua.addEventListener('change', () => {
        tbody.querySelectorAll('.pilih-baris').forEach((c) => { c.checked = semua.checked; });
        perbaruiSemua();
    });
    tbody.addEventListener('change', (event) => {
        if (event.target.classList.contains('pilih-baris')) {
            perbaruiSemua();
        }
    });

    segarkanIkon();
};

document.querySelectorAll('table[data-tabel-urut]').forEach(bangunTabelData);
