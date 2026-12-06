# Referensi Skote React — Fitur, Rute & Cara Pakai

Dec 6, 2026 · @Biochemist

**Fungsi dokumen ini:** referensi layout untuk website yang sedang dibangun dengan gaya **Skote – React Admin & Dashboard (Themesbrand)**, mengacu ke demo https://skote-v-light.react.themesbrand.com. Simpan di folder dokumentasi proyek (mis. `docs/skote-layout-reference.md`) dan jadikan acuan setiap kali membuat halaman baru: **Bagian A** menjelaskan kerangka layout, ukuran, warna, dan pola halaman; **Bagian B (1–14)** menjelaskan cara memanggil fitur, rute, dan library. Data diambil dari dokumentasi resmi (https://themesbrand.com/skote-react/docs/reactjs/index.html) dan dicek langsung ke CSS/JS demo.

> Catatan: kode sumber Skote adalah produk berbayar (ThemeForest). Dokumen ini adalah referensi cara pakai, bukan salinan kodenya. Nama file/path yang ditandai *(cek di proyek)* bisa sedikit beda antar versi (CRA vs Vite, Hooks vs TypeScript).

## A. Referensi layout (pakai ini sebagai acuan desain)

### A1. Kerangka halaman (layout vertikal)

Semua halaman yang login memakai kerangka yang sama. Konten halaman Anda hanya mengisi bagian `page-content`.

```
body[data-layout="vertical" data-sidebar="dark" data-topbar="light" data-bs-theme="light"]
└── #layout-wrapper
    ├── header#page-topbar                 ← topbar, fixed, tinggi 70px
    │   └── .navbar-header
    │       ├── .navbar-brand-box          ← logo (.logo-lg saat lebar, .logo-sm saat sidebar diciutkan), lebar 250px
    │       ├── tombol hamburger + pencarian
    │       └── ikon kanan (.header-item, .noti-icon): bahasa, fullscreen, notifikasi, profil, settings
    ├── .vertical-menu                     ← sidebar, fixed, lebar 250px (diciutkan: 70px)
    │   └── SimpleBar > #sidebar-menu > ul.metismenu#side-menu
    │       ├── li.menu-title              ← judul grup menu
    │       ├── li > a (ikon + span)       ← menu biasa
    │       └── li > a.has-arrow + ul.sub-menu ← menu bertingkat
    ├── .main-content                      ← margin-left 250px (70px saat diciutkan)
    │   ├── .page-content                  ← padding 94px 18px 60px → TEMPAT KONTEN ANDA
    │   │   └── .container-fluid
    │   │       ├── .page-title-box        ← judul halaman (kiri) + breadcrumb (kanan)
    │   │       └── .row > .col-* > .card …
    │   └── footer.footer                  ← tinggi 60px, latar #f2f2f5
    └── .right-bar                         ← panel pengaturan tema (opsional)
```

- Layout horizontal: sidebar diganti menu atas `.topnav` di bawah topbar (`data-layout="horizontal"`).
- Sidebar diciutkan: class `vertical-collpsed` di `<body>` (ejaan memang begitu di Skote); di mobile: `sidebar-enable`.
- Halaman tanpa layout (login, register, 404): `<div class="account-pages my-5 pt-sm-5">` + `.container`, tanpa topbar/sidebar.

### A2. Ukuran & token desain

| Elemen | Nilai |
| --- | --- |
| Tinggi topbar | 70px |
| Lebar sidebar / diciutkan | 250px / 70px |
| Padding konten | 94px atas, 18px samping, 60px bawah |
| Tinggi footer | 60px |
| Jarak bawah judul halaman | 24px |
| Breakpoint | Bootstrap 5: 576 / 768 / 992 / 1200 / 1400px |
| Grid | `.row` + `.col-xl-*`, `.col-lg-*`, `.col-md-*` (12 kolom) |

**Warna tema Skote** (variabel `--bs-*` di CSS demo):

| Nama | Hex |
| --- | --- |
| primary | #556ee6 |
| secondary | #74788d |
| success | #34c38f |
| info | #50a5f1 |
| warning | #f1b44c |
| danger | #f46a6a |
| dark | #343a40 |
| latar footer | #f2f2f5 |

Warna pucat untuk latar ikon/badge: `bg-primary-subtle` + `text-primary` (versi lama: `bg-primary bg-soft`). Ukuran teks pakai utilitas `font-size-12` … `font-size-24` (contoh `font-size-18` untuk judul halaman, `font-size-15` untuk judul kartu kecil).

### A3. Pola judul halaman

```jsx
<div className="page-title-box d-sm-flex align-items-center justify-content-between">
  <h4 className="mb-sm-0 font-size-18">Data Pegawai</h4>
  <div className="page-title-right">
    <ol className="breadcrumb m-0">
      <li className="breadcrumb-item"><a href="#">Kepegawaian</a></li>
      <li className="breadcrumb-item active">Data Pegawai</li>
    </ol>
  </div>
</div>
```

Di React cukup panggil `<Breadcrumbs title="Kepegawaian" breadcrumbItem="Data Pegawai" />` — komponen ini menghasilkan markup di atas.

### A4. Pola kartu (card)

```jsx
<Card>
  <CardBody>
    <h4 className="card-title mb-4">Judul Kartu</h4>
    <p className="card-title-desc">Deskripsi singkat (opsional)</p>
    {/* isi: tabel, form, grafik */}
  </CardBody>
</Card>
```

- Semua konten dibungkus kartu putih; jarak antar kartu memakai margin bawah bawaan `.card`.
- Tombol aksi di pojok kanan judul: bungkus judul dengan `d-flex justify-content-between align-items-center`.

### A5. Pola kartu statistik (mini widget)

```jsx
<Card className="mini-stats-wid">
  <CardBody>
    <div className="d-flex">
      <div className="flex-grow-1">
        <p className="text-muted fw-medium">Total Pegawai</p>
        <h4 className="mb-0">1.235</h4>
      </div>
      <div className="avatar-sm rounded-circle bg-primary align-self-center mini-stat-icon">
        <span className="avatar-title rounded-circle bg-primary">
          <i className="bx bx-user font-size-24"></i>
        </span>
      </div>
    </div>
  </CardBody>
</Card>
```

Avatar/ikon bulat: `avatar-xs` · `avatar-sm` · `avatar-md` · `avatar-lg` + `avatar-title` di dalamnya.

### A6. Template susunan halaman yang sering dipakai

| Jenis halaman | Susunan grid | Contoh di demo |
| --- | --- | --- |
| Dashboard | baris 1: kartu sambutan `col-xl-4` + 3 mini stat `col-md-4` di dalam `col-xl-8`; baris 2: grafik `col-xl-8` + ringkasan `col-xl-4`; baris 3: tabel `col-12` | `/dashboard` |
| Daftar data (CRUD) | satu kartu `col-12` berisi `TableContainer` + tombol Tambah; form tambah/edit di `Modal` | `/contacts-list`, `/ecommerce-orders` |
| Detail / profil | kolom kiri `col-xl-4` (kartu profil + info), kolom kanan `col-xl-8` (tab/riwayat) | `/contacts-profile` |
| Form input | kartu `col-lg-12` atau dua kolom `col-lg-6`; label di atas input (`form-label` + `form-control`) | `/form-elements`, `/form-layouts` |
| Wizard / langkah | kartu dengan nav langkah + `TabContent` | `/form-wizard` |
| Grid kartu | `col-xl-3 col-sm-6` per item (4 per baris di layar besar) | `/projects-grid`, `/contacts-grid` |
| Kanban / kalender | kartu penuh `col-12` | `/tasks-kanban`, `/calendar` |
| Halaman kosong awal | hanya Breadcrumbs + satu kartu | `/pages-starter` |

### A7. Aturan konsistensi untuk halaman baru

1. Selalu mulai dari pola `page-content > Container fluid > Breadcrumbs > Row > Col > Card` (lihat Bagian B4).
2. Pakai warna lewat class Bootstrap (`btn-primary`, `text-success`, `badge bg-danger-subtle text-danger`), jangan hex langsung.
3. Pakai Boxicons (`bx bx-*`) sebagai ikon utama agar seragam dengan sidebar.
4. Ikon menu sidebar dan judul menu didaftarkan di `SidebarContent` (B4 langkah 3); teks menu lewat `props.t()`.
5. Tabel memakai `TableContainer` (B5), form memakai formik + yup, modal memakai `Modal` reactstrap.
6. Gaya tambahan ditaruh di file SCSS kustom sendiri, bukan mengubah file bawaan Skote.
7. Cek tampilan di mode gelap (`data-bs-theme="dark"`) bila mode gelap diaktifkan.

## B. Referensi fitur & kode

## 1. Teknologi yang dipakai

- **React 18** (versi CRA dan versi Vite), komponen berbasis Hooks, tanpa jQuery
- **Bootstrap 5** + **reactstrap** sebagai komponen UI utama
- **Redux + Redux-Saga** untuk state dan pemanggilan API
- **react-router-dom** untuk routing
- **i18next / react-i18next** untuk multi bahasa
- **axios** untuk HTTP, **axios-mock-adapter** untuk fake backend
- **Firebase** (opsional) untuk autentikasi
- Form: **formik** + **yup**; library lain yang terdeteksi di bundle demo: react-select, simplebar, swiper, ckeditor, react-input-mask, fullcalendar, echarts-for-react, recharts, react-color, moment, toastr, lightbox

## 2. Instalasi & perintah

- Prasyarat: Node.js LTS (18 ke atas), Yarn (disarankan), Git
- Pasang dependensi: `yarn install`
- Jalankan dev server:
  - CRA: `yarn start` → http://localhost:3000
  - Vite: `yarn run dev` → http://localhost:5173
- Build produksi:
  - CRA: `yarn build` → folder `/build`
  - Vite: `yarn build` → folder `/dist` *(standar Vite; tidak disebut di docs resmi)*
- Pilihan paket: folder **Admin** (lengkap, 110+ halaman) dan **Starter Kit** (hanya layout, halaman auth, halaman kosong). Untuk proyek baru, mulai dari Starter Kit lalu salin komponen yang dibutuhkan dari Admin.

## 3. Struktur folder `src/`

```
src/
├── assets/          # scss, fonts (ikon), images, lang
├── common/data/     # data JSON/array dummy untuk seluruh admin
├── components/      # layout (VerticalLayout, HorizontalLayout, CommonForBoth) + komponen umum (Common/)
├── constants/       # layout.js (enum tipe layout)
├── helpers/         # api_helper, url_helper, fakebackend_helper, firebase_helper, AuthType/, jwt-token-access/
├── locales/         # <kode>/translation.json
├── pages/           # setiap halaman, satu folder per fitur
├── routes/          # definisi rute (index.js / allRoutes.js) + middleware auth
├── store/           # Redux: reducer, saga, actions per modul
├── App.js(x)        # memasang rute + layout
├── index.js / main.jsx  # entry: Provider(store) + BrowserRouter + i18n
└── i18n.js(x)
```

File root: `.env`, `package.json`, `jsconfig.json` (CRA) atau `index.html` + `vite.config` (Vite).

## 4. Membuat halaman baru (alur standar)

**Langkah 1 — buat file halaman** di `src/pages/NamaFitur/index.js`:

```jsx
import React from "react";
import { Container, Row, Col, Card, CardBody } from "reactstrap";
import Breadcrumbs from "../../components/Common/Breadcrumb"; // (cek di proyek)

const NamaFitur = () => {
  document.title = "Nama Fitur | Aplikasi Saya";
  return (
    <div className="page-content">
      <Container fluid>
        <Breadcrumbs title="Menu Induk" breadcrumbItem="Nama Fitur" />
        <Row>
          <Col lg={12}>
            <Card>
              <CardBody>Isi halaman…</CardBody>
            </Card>
          </Col>
        </Row>
      </Container>
    </div>
  );
};
export default NamaFitur;
```

- Halaman **dengan** sidebar/header: bungkus konten dengan `<div className="page-content">`.
- Halaman **tanpa** layout (login, 404, landing): pakai `<div className="account-pages my-5 pt-sm-5">` + `<Container>`, tanpa Breadcrumbs.

**Langkah 2 — daftarkan rute** di `src/routes/index.js` (Vite: `index.jsx` / `allRoutes.jsx`):

```jsx
import NamaFitur from "../pages/NamaFitur";

const authProtectedRoutes = [
  // ...rute lain
  { path: "/nama-fitur", component: <NamaFitur /> },
];

const publicRoutes = [
  { path: "/login", component: <Login /> }, // halaman tanpa layout
];
```

- `authProtectedRoutes` → tampil di dalam layout (sidebar + topbar) dan wajib login.
- `publicRoutes` → tanpa layout dan tanpa login.

**Langkah 3 — tambah menu sidebar** di `src/components/VerticalLayout/SidebarContent.js` *(cek di proyek; untuk layout horizontal: `src/components/HorizontalLayout/Navbar.js`)*. Pola menunya kira-kira:

```jsx
<li>
  <Link to="/nama-fitur">
    <i className="bx bx-file"></i>
    <span>{props.t("Nama Fitur")}</span>
  </Link>
</li>
```

Judul grup memakai `<li className="menu-title">`, submenu memakai `<Link to="/#" className="has-arrow">` lalu `<ul className="sub-menu">`.

**Langkah 4 (opsional)** — tambah kunci teks menu di setiap `src/locales/<kode>/translation.json`.

## 5. Komponen umum Skote yang sering dipanggil

**Breadcrumbs** — props: `title` (judul induk) dan `breadcrumbItem` (halaman aktif). Docs resmi menulis import `Common/BreadCrumb`; di versi Hooks umumnya `components/Common/Breadcrumb` *(cek di proyek)*.

**TableContainer** (tabel dengan cari, urut, paging; dibangun di atas `@tanstack/react-table`). Path umumnya `components/Common/TableContainer` *(cek di proyek)*. Props yang terkonfirmasi dari bundle demo:

| Prop | Fungsi |
| --- | --- |
| `columns` | definisi kolom (format TanStack: `header`, `accessorKey`, `cell`, `enableSorting`…) |
| `data` | array data baris |
| `isGlobalFilter` | tampilkan kotak pencarian global |
| `isJobListGlobalFilter` | varian filter khusus halaman Job List |
| `SearchPlaceholder` | placeholder kotak cari |
| `isPagination` | aktifkan paginasi |
| `isCustomPageSize` | dropdown jumlah baris per halaman |
| `pagination` / `paginationWrapper` | class CSS paginasi & pembungkusnya |
| `isAddButton`, `buttonName`, `buttonClass`, `handleUserClick` | tombol "Tambah" di atas tabel + handler klik |
| `tableClass`, `theadClass`, `divClassName`, `isBordered` | styling tabel |

Contoh:

```jsx
const columns = useMemo(() => [
  { header: "Nama", accessorKey: "name", enableSorting: true },
  { header: "Email", accessorKey: "email" },
  { header: "Aksi", cell: (c) => <Button size="sm" onClick={() => edit(c.row.original)}>Edit</Button> },
], []);

<TableContainer
  columns={columns}
  data={rows || []}
  isGlobalFilter={true}
  SearchPlaceholder="Cari..."
  isPagination={true}
  isCustomPageSize={true}
  isAddButton={true}
  buttonName="Tambah Data"
  buttonClass="btn btn-success"
  handleUserClick={() => setModal(true)}
  tableClass="align-middle table-nowrap"
  theadClass="table-light"
  paginationWrapper="dataTables_paginate paging_simple_numbers pagination-rounded"
/>
```

Komponen umum lain yang biasanya ada di `components/Common/` *(cek di proyek)*: `DeleteModal`, `Spinners`/loader, `Paginations`.

## 6. Peta fitur → library → cara import

| Fitur | Package | Import |
| --- | --- | --- |
| Komponen UI Bootstrap | `reactstrap` | `import { Card, Button, Modal, Row, Col } from "reactstrap"` |
| Tabel | `@tanstack/react-table` | via `TableContainer` Skote |
| Grafik Apex | `react-apexcharts` | `import ReactApexChart from "react-apexcharts"` |
| Grafik Chart.js | `react-chartjs-2` + `chart.js` | `import { Line, Bar } from "react-chartjs-2"` |
| E-Charts | `echarts-for-react` | `import ReactEcharts from "echarts-for-react"` |
| Re-Charts | `recharts` | `import { LineChart, Line } from "recharts"` |
| Select / multi-select | `react-select` | `import Select from "react-select"` |
| Tanggal/waktu | `react-flatpickr` | `import Flatpickr from "react-flatpickr"` + `options={{ dateFormat: "d M, Y" }}` |
| Upload file | `react-dropzone` | `import Dropzone from "react-dropzone"` (render prop `getRootProps`/`getInputProps`) |
| Masking input | `react-input-mask` | `import InputMask from "react-input-mask"` |
| Validasi form | `formik` + `yup` | `useFormik({ initialValues, validationSchema: Yup.object({...}), onSubmit })` |
| Editor teks | CKEditor | `@ckeditor/ckeditor5-react` |
| Kalender | FullCalendar | `@fullcalendar/react` + plugin daygrid/interaction |
| Scroll kustom | `simplebar-react` | `import SimpleBar from "simplebar-react"` |
| Slider/carousel | `swiper` | `import { Swiper, SwiperSlide } from "swiper/react"` |
| Notifikasi | `toastr` / `react-toastify` | lihat halaman demo `/ui-notifications`, `/ui-toasts` |
| Lightbox gambar | lightbox | lihat demo `/ui-lightbox` |
| Peta | Google Maps | lihat demo `/maps-google` |

Cara tercepat: buka halaman demo fitur yang diinginkan (Bagian 12), lalu cari file halaman yang sama di folder `src/pages/` paket Admin dan salin pola kodenya.

## 7. Layout & tema

**Nilai default** diatur di `src/store/layout/reducer.js` (objek `INIT_STATE`). Konstanta ada di `src/constants/layout.js`.

| Pengaturan | Pilihan |
| --- | --- |
| `layoutType` | VERTICAL, HORIZONTAL |
| `layoutModeType` | LIGHT, DARK |
| `layoutWidth` | FLUID, BOXED, SCROLLABLE |
| `leftSideBarTheme` | LIGHT, DARK, COLORED, WINTER, LADYLIP, PLUMPLATE, STRONGBLISS, GREATWHALE |
| `leftSideBarThemeImage` | NONE, IMG1–IMG4 |
| `leftSidebarType` | DEFAULT, COMPACT, ICON |
| `topbarTheme` | LIGHT, DARK, COLORED |
| flag lain | `isPreloader`, `showRightSidebar`, `isMobile`, `showSidebar`, `leftMenu` |

**Mengubah saat runtime** — action type yang terkonfirmasi di bundle: `CHANGE_LAYOUT`, `CHANGE_LAYOUT_MODE`, `CHANGE_LAYOUT_WIDTH`, `CHANGE_SIDEBAR_THEME`, `CHANGE_SIDEBAR_THEME_IMAGE`, `CHANGE_SIDEBAR_TYPE`, `CHANGE_TOPBAR_THEME`, `TOGGLE_LEFTMENU`, `SHOW_RIGHT_SIDEBAR`, `SHOW_SIDEBAR`, `CHANGE_PRELOADER`. Action creator-nya diekspor dari `src/store/actions` *(nama persis cek di proyek, umumnya `changeLayout`, `changeLayoutMode`, `changeSidebarTheme`, dst.)*:

```jsx
import { useDispatch } from "react-redux";
import { changeLayoutMode } from "../../store/actions";
const dispatch = useDispatch();
dispatch(changeLayoutMode("dark"));
```

Pengaturan ini diterapkan sebagai atribut di `<body>`/`<html>`: `data-bs-theme`, `data-layout`, `data-layout-size`, `data-layout-scrollable`, `data-sidebar`, `data-sidebar-size`, `data-sidebar-image`, `data-topbar`, `data-keep-enlarged`. Berguna bila Anda menulis CSS kustom per mode.

## 8. Integrasi API (Redux-Saga)

Alur menambah data dari API baru:

1. **URL** — `src/helpers/url_helper.js`: `export const GET_PEGAWAI = "/pegawai";`
2. **Fungsi pemanggil** — `src/helpers/fakebackend_helper.js` (atau buat `backend_helper.js` sendiri): `export const getPegawai = () => get(url.GET_PEGAWAI);` — fungsi `get`, `post`, `put`, `del` diambil dari `api_helper.js` (axios + interceptor token).
3. **Store** — buat folder `src/store/pegawai/` berisi `actionTypes.js`, `actions.js`, `reducer.js`, `saga.js`:

```js
// actionTypes.js
export const GET_PEGAWAI = "GET_PEGAWAI";
export const GET_PEGAWAI_SUCCESS = "GET_PEGAWAI_SUCCESS";
export const GET_PEGAWAI_FAIL = "GET_PEGAWAI_FAIL";

// actions.js
export const getPegawaiList = () => ({ type: GET_PEGAWAI });
export const getPegawaiSuccess = (data) => ({ type: GET_PEGAWAI_SUCCESS, payload: data });
export const getPegawaiFail = (err) => ({ type: GET_PEGAWAI_FAIL, payload: err });

// saga.js
function* fetchPegawai() {
  try { const res = yield call(getPegawai); yield put(getPegawaiSuccess(res)); }
  catch (e) { yield put(getPegawaiFail(e)); }
}
export default function* pegawaiSaga() { yield takeEvery(GET_PEGAWAI, fetchPegawai); }

// reducer.js
const INIT = { list: [], loading: false, error: null };
export default (state = INIT, a) => {
  switch (a.type) {
    case GET_PEGAWAI: return { ...state, loading: true };
    case GET_PEGAWAI_SUCCESS: return { ...state, loading: false, list: a.payload };
    case GET_PEGAWAI_FAIL: return { ...state, loading: false, error: a.payload };
    default: return state;
  }
};
```

4. **Daftarkan** reducer di `src/store/reducers.js` (combineReducers) dan saga di `src/store/sagas.js` (`fork(pegawaiSaga)`), lalu ekspor action dari `src/store/actions.js`.
5. **Pakai di halaman**: `dispatch(getPegawaiList())` di `useEffect`, ambil data dengan `useSelector(state => state.pegawai.list)`. Versi demo memakai `createSelector` dari `reselect` untuk selector.

Jika memakai API sungguhan: matikan `fakeBackend()` di `App.js` dan arahkan base URL ke server Anda.

## 9. Autentikasi & file `.env`

Variabel yang dipakai demo (CRA memakai awalan `REACT_APP_`, Vite memakai `VITE_APP_`):

| Variabel | Fungsi |
| --- | --- |
| `REACT_APP_DEFAULTAUTH` | mode auth: `fake`, `jwt`, atau `firebase` |
| `REACT_APP_API_URL` / `VITE_APP_API_URL` | base URL API |
| `REACT_APP_APIKEY`, `REACT_APP_AUTHDOMAIN`, `REACT_APP_DATABASEURL`, `REACT_APP_PROJECTID`, `REACT_APP_STORAGEBUCKET`, `REACT_APP_MESSAGINGSENDERID`, `REACT_APP_APPID`, `REACT_APP_MEASUREMENTID` | konfigurasi Firebase |

- Mode **fake**: `App.js` memanggil `fakeBackend()` dari `src/helpers/AuthType/fakeBackend.js` (axios-mock-adapter).
- Mode **firebase**: `App.js` memanggil `initFirebaseBackend(firebaseConfig)` dari `helpers/firebase_helper.js` *(cek di proyek)*.
- Mode **jwt**: token disimpan di localStorage (`authUser`) dan dipasang ke header lewat `helpers/jwt-token-access/auth-token-header.js`.
- Jangan simpan secret di `.env` frontend; nilainya ikut ke hasil build.

## 10. Multi bahasa

- Konfigurasi: `src/i18n.js` (i18next + initReactI18next), bahasa aktif disimpan di localStorage kunci `I18N_LANGUAGE`, fallback `en`.
- File teks: `src/locales/<kode>/translation.json` (`{"Dashboard": "Dasbor"}`).
- Menambah bahasa (misal Indonesia): buat `src/locales/id/translation.json` → import di `i18n.js` dan tambahkan ke `resources` → tambahkan opsi di `src/components/CommonForBoth/TopbarDropdown/LanguageDropdown.js` (objek `languages`, berisi `label` dan `flag`).
- Dalam komponen: bungkus dengan `withTranslation()` lalu pakai `props.t("Kunci")`; atau versi hooks `const { t } = useTranslation();`.
- Ganti bahasa: `i18n.changeLanguage("id")` + simpan ke `I18N_LANGUAGE`.

## 11. Ikon & SCSS

**Set ikon bawaan** (class langsung di `<i>`):

- Boxicons: `<i className="bx bx-home"></i>` — daftar: https://boxicons.com
- Material Design Icons: `<i className="mdi mdi-account"></i>`
- Font Awesome: `<i className="fas fa-user"></i>` / `fab fa-github`
- Dripicons: `<i className="dripicons-home"></i>`

Galeri ikon di demo: `/icons-boxicons`, `/icons-materialdesign`, `/icons-fontawesome`, `/icons-dripicons`.

**SCSS** ada di `src/assets/scss/`:

- `_variables.scss` → warna tema (`$primary`, `$success`, dst.) dan variabel Bootstrap
- `_theme-dark.scss` / `_theme-light.scss` → variabel mode gelap/terang
- `custom/structure/` → layout (`_topbar.scss`, `_vertical.scss`, `_horizontal-nav.scss`, `_footer.scss`, `_page-head.scss`, `_layouts.scss`)
- `custom/components/`, `custom/pages/`, `custom/plugins/` → gaya komponen, halaman, plugin
- `app.scss` → mengimpor semuanya
- Font default: Inter. Taruh gaya Anda sendiri di file kustom terpisah agar tidak tertimpa saat update template.

## 12. Katalog halaman demo (rute)

Base URL demo: https://skote-v-light.react.themesbrand.com — buka `base + rute` (demo meminta login dulu; kredensial demo sudah terisi di form login). Rute dengan `:id` butuh parameter.

**Dashboard**: `/dashboard`, `/dashboard-saas`, `/dashboard-crypto`, `/blog`, `/dashboard-job`

**Aplikasi**

- Kalender & chat: `/calendar`, `/chat`, `/apps-filemanager`, `/profile`
- E-commerce: `/ecommerce-products`, `/ecommerce-product-detail/:id`, `/ecommerce-orders`, `/ecommerce-customers`, `/ecommerce-cart`, `/ecommerce-checkout`, `/ecommerce-shops`, `/ecommerce-add-product`
- Crypto: `/crypto-wallet`, `/crypto-buy-sell`, `/crypto-exchange`, `/crypto-lending`, `/crypto-orders`, `/crypto-kyc-application`, `/crypto-ico-landing`
- Email: `/email-inbox`, `/email-read/:id`, `/email-template-basic`, `/email-template-alert`, `/email-template-billing`
- Invoice: `/invoices-list`, `/invoices-detail/:id`
- Projects: `/projects-grid`, `/projects-list`, `/projects-overview/:id`, `/projects-create`
- Tasks: `/tasks-list`, `/tasks-create`, `/tasks-kanban`
- Blog: `/blog-list`, `/blog-grid`, `/blog-details`
- Jobs: `/job-list`, `/job-grid`, `/job-details`, `/job-categories`, `/job-apply`, `/candidate-list`, `/candidate-overview`
- Contacts: `/contacts-grid`, `/contacts-list`, `/contacts-profile`

**Halaman tambahan**: `/pages-starter` (halaman kosong — titik awal yang paling cocok), `/pages-timeline`, `/pages-faqs`, `/pages-pricing`, `/pages-maintenance`, `/pages-comingsoon`, `/pages-404`, `/pages-500`

**Autentikasi**: `/login`, `/register`, `/forgot-password`, `/logout`, `/pages-login`, `/pages-login-2`, `/pages-register`, `/pages-register-2`, `/page-recoverpw`, `/page-recoverpw-2`, `/pages-forgot-pwd`, `/auth-forgot-pwd-2`, `/auth-lock-screen`, `/auth-lock-screen-2`, `/page-confirm-mail`, `/page-confirm-mail-2`, `/auth-email-verification`, `/auth-email-verification-2`, `/auth-two-step-verification`, `/auth-two-step-verification-2`

**UI Elements**: `/ui-alerts`, `/ui-buttons`, `/ui-cards`, `/ui-carousel`, `/ui-colors`, `/ui-dropdowns`, `/ui-general`, `/ui-grid`, `/ui-images`, `/ui-lightbox`, `/ui-modals`, `/ui-offcanvas`, `/ui-progressbars`, `/ui-placeholders`, `/ui-tabs-accordions`, `/ui-typography`, `/ui-toasts`, `/ui-video`, `/ui-session-timeout`, `/ui-rating`, `/ui-rangeslider`, `/ui-notifications`, `/ui-utilities`

**Forms**: `/form-elements`, `/form-layouts`, `/form-validation`, `/form-advanced`, `/form-editors`, `/form-uploads`, `/form-wizard`, `/form-mask`, `/form-repeater`

**Tables**: `/tables-basic`, `/tables-datatable`

**Charts**: `/apex-charts`, `/chartjs-charts`, `/e-charts`, `/sparkline-charts`, `/charts-knob`, `/re-charts`

**Icons**: `/icons-boxicons`, `/icons-materialdesign`, `/icons-fontawesome`, `/icons-dripicons`

**Maps**: `/maps-google`

Pola nama folder di `src/pages/` biasanya mengikuti grup ini (mis. `pages/Ecommerce/`, `pages/Crypto/`, `pages/Forms/`, `pages/Ui/`, `pages/Tables/`, `pages/Charts/`) *(cek di proyek)*.

## 13. Catatan: ketidaksesuaian di dokumentasi resmi

Docs resmi cukup ringkas dan beberapa contohnya tidak konsisten — jadikan kode sumber di paket Anda sebagai acuan akhir:

- Path Breadcrumb ditulis `Common/BreadCrumb`, padahal di versi Hooks umumnya `components/Common/Breadcrumb`.
- Contoh saga & reducer di halaman API memakai lokasi folder berbeda (`src/slices/` vs `src/store/`) dan nama action yang tidak cocok; pakai pola di Bagian 8.
- Kode bahasa Jerman ditulis `gr` (seharusnya `de`), dan `detector` dipakai tanpa diimpor.
- Halaman React Table, Apexcharts, Reactstrap hanya menyebut nama package tanpa contoh; props `TableContainer` di Bagian 5 diambil dari bundle demo.

## 14. Cara memakai referensi ini dengan asisten AI

Saat meminta bantuan membuat halaman baru, sertakan dokumen ini (ekspor ke Markdown) lalu tulis permintaan seperti:

> "Proyek saya memakai Skote React (Hooks, Redux-Saga, reactstrap). Ikuti referensi terlampir. Buat halaman `/data-pegawai` berisi tabel `TableContainer` dengan pencarian dan tombol Tambah yang membuka modal form (formik + yup). Tambahkan rute di `authProtectedRoutes`, menu di `SidebarContent`, dan store `pegawai` dengan saga ke endpoint `/api/pegawai`."

Jika memungkinkan, lampirkan juga file asli dari proyek Anda (`routes/index.js`, `SidebarContent.js`, `components/Common/TableContainer.js`, `helpers/api_helper.js`) agar nama dan path-nya 100% cocok.

## Sumber

- Dokumentasi resmi: https://themesbrand.com/skote-react/docs/reactjs/index.html (Getting Started, Folder Structure, Create New Page, Layouts, Constants, API, Fakebackend, Multi Language, SCSS, Icons, komponen)
- Demo: https://skote-v-light.react.themesbrand.com (rute, props, action, variabel .env diambil dari bundle JS demo, 6 Des 2026)
- Halaman produk: https://themeforest.net/item/skote-react-admin-dashboard-template/26318700
