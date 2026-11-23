---
name: Expense Approval Dashboard (Clean Green)
version: 1.0
reference: Screenshot "Expensely – Expense Approval Dashboard"
target: Laravel + Inertia.js + Vue 3 + Tailwind CSS
# Legenda keandalan nilai:
#   [S] = diukur/diamati langsung dari screenshot (struktur, urutan, proporsi)
#   [E] = estimasi dari screenshot yang buram, DIPERTEGAS kontras & kecerahannya
#   [D] = default yang disarankan karena tidak terlihat di screenshot
colors:
  # --- Brand (hijau) [E] : screenshot ±#1B7F46 dinaikkan kecerahan & kontrasnya ---
  primary-50:  "#EFFAF3"
  primary-100: "#D9F2E3"
  primary-200: "#B4E4C8"
  primary-300: "#82D0A4"
  primary-400: "#4DB77D"
  primary-500: "#25A05E"
  primary-600: "#12853F"     # PRIMARY: tombol, menu aktif, link (kontras putih 4.7:1)
  primary-700: "#0E6F34"     # hover
  primary-800: "#0B5A2A"     # active/pressed, teks di atas primary-100
  primary-900: "#08431F"
  chart-line:  "#16A34A"     # garis grafik & titik (lebih terang dari primary)
  # --- Netral [E] ---
  bg:            "#F6F8F9"   # latar halaman
  surface:       "#FFFFFF"   # kartu, sidebar, topbar
  surface-muted: "#F9FBFA"   # hover baris, header tabel
  border:        "#E6EAED"   # border kartu & divider
  border-strong: "#D5DBE0"   # border input
  text:          "#111A2B"   # judul, angka utama
  text-secondary: "#4B5667"  # teks isi, menu non-aktif
  text-muted:    "#6B7686"   # label, caption (kontras 4.7:1)
  text-placeholder: "#94A0AE"
  # --- Status [E] ---
  pending-bg:   "#FFF3D3"
  pending-fg:   "#A15C07"
  pending-dot:  "#F5B72E"    # irisan donut
  review-bg:    "#E3F6EA"
  review-fg:    "#12853F"
  review-dot:   "#4DB77D"    # dibedakan dari approved agar donut terbaca
  approved-bg:  "#D3F0DE"
  approved-fg:  "#0B5A2A"
  approved-dot: "#12853F"
  rejected-bg:  "#FDE8E8"
  rejected-fg:  "#C62828"
  rejected-dot: "#E5484D"
  processing-bg: "#E6F0FF"   # [D] status pencairan "Diproses"
  processing-fg: "#1D5FD1"
  draft-bg:     "#F1F3F5"
  draft-fg:     "#4B5667"
  # --- Chip tipe pengajuan [E] ---
  type-bg:      "#DDF3E5"
  type-fg:      "#0E6F34"
  # --- Tren ---
  trend-up:     "#12853F"
  trend-down:   "#D92D20"
typography:
  # Font di screenshot bergaya geometris humanis (mirip Plus Jakarta Sans) [E]
  font-family-sans: "'Plus Jakarta Sans', Inter, -apple-system, 'Segoe UI', Roboto, sans-serif"
  page-title:  { fontSize: 1.25rem,   fontWeight: 700, lineHeight: 1.75rem }   # 20px
  page-sub:    { fontSize: 0.8125rem, fontWeight: 400, lineHeight: 1.25rem }   # 13px
  card-title:  { fontSize: 0.9375rem, fontWeight: 600, lineHeight: 1.375rem }  # 15px
  stat-label:  { fontSize: 0.8125rem, fontWeight: 500, lineHeight: 1.125rem }
  stat-value:  { fontSize: 1.5rem,    fontWeight: 700, lineHeight: 2rem }      # 24px
  trend:       { fontSize: 0.75rem,   fontWeight: 500, lineHeight: 1rem }
  body:        { fontSize: 0.875rem,  fontWeight: 400, lineHeight: 1.375rem }  # 14px
  body-sm:     { fontSize: 0.8125rem, fontWeight: 400, lineHeight: 1.25rem }
  nav:         { fontSize: 0.875rem,  fontWeight: 500, lineHeight: 1.25rem }
  table-head:  { fontSize: 0.75rem,   fontWeight: 600, lineHeight: 1rem }
  table-cell:  { fontSize: 0.8125rem, fontWeight: 500, lineHeight: 1.25rem }
  request-id:  { fontSize: 0.8125rem, fontWeight: 700, lineHeight: 1.25rem }   # hijau
  badge:       { fontSize: 0.75rem,   fontWeight: 600, lineHeight: 1rem }
  button:      { fontSize: 0.875rem,  fontWeight: 600, lineHeight: 1.25rem }
rounded:
  sm: 6px        # chip tipe, checkbox
  md: 8px        # tombol, input, select, item menu
  lg: 12px       # kartu, modal kecil
  xl: 16px       # modal besar, ilustrasi
  pill: 9999px   # badge, avatar, ikon bulat
spacing:         # basis 4px
  1: 4px
  2: 8px
  3: 12px
  4: 16px
  5: 20px
  6: 24px
  8: 32px
layout:
  sidebar-width: 240px
  sidebar-width-collapsed: 72px      # [D]
  topbar-height: 72px
  content-padding: 20px
  grid-gap: 16px
  container-max-width: 1440px
  breakpoints: { sm: 640px, md: 768px, lg: 1024px, xl: 1280px, 2xl: 1536px }
elevation:
  card: "0 1px 2px rgba(17, 26, 43, 0.04)"
  card-hover: "0 4px 12px rgba(17, 26, 43, 0.06)"
  dropdown: "0 8px 24px rgba(17, 26, 43, 0.10), 0 2px 6px rgba(17, 26, 43, 0.04)"
  tooltip: "0 4px 16px rgba(17, 26, 43, 0.12)"
  modal: "0 20px 40px rgba(17, 26, 43, 0.16)"
  focus-ring: "0 0 0 3px rgba(18, 133, 63, 0.25)"
---

# Design System — Expense Approval Dashboard (Clean Green)

Dokumen ini menjadi standar tampilan sistem **pengajuan, persetujuan, pencairan,
dan pelaporan pengeluaran**, berbasis Vue 3 + Tailwind CSS. Acuannya adalah
screenshot dashboard "Expensely". Karena screenshot beresolusi rendah dan sedikit
buram, warna **sudah dikoreksi**: lebih terang, jenuh, dan kontras (target WCAG AA).

---

## 1. Design Direction

### 1.1 Karakter visual
Bersih, lapang, profesional, dan ramah. Kesan "fintech modern": permukaan putih,
satu warna aksen hijau, banyak ruang napas, dan informasi tertata dalam kartu
bersudut membulat. Warna kuat hanya muncul pada **aksi utama, menu aktif,
status, dan data grafik**.

### 1.2 Prinsip desain
1. **Satu aksen.** Hijau `primary-600` adalah satu-satunya warna merek. Warna lain (kuning, merah, biru) hanya untuk status.
2. **Kartu di atas latar abu sangat terang.** Hierarki dibentuk oleh *putih vs abu*, bukan bayangan tebal.
3. **Border tipis, bayangan nyaris tak terlihat.** Pemisah utama adalah garis 1px `border`.
4. **Ruang kosong itu fitur.** Padding longgar, jarak antar kartu konsisten 16px.
5. **Angka adalah bintang.** Nilai besar tebal, label kecil abu, tren kecil berwarna.
6. **Ikon outline halus** dalam lingkaran/kotak tint lembut, bukan ikon pekat.
7. **Status = badge lembut** (latar tint + teks gelap sewarna), bukan blok warna pekat.
8. **Aksi utama hanya satu per area.** Contoh: "Approve" hijau solid, "Reject" putih berborder.

### 1.3 Aturan gaya "Clean" (wajib)

| Aspek | Aturan |
|-------|--------|
| Latar | Halaman `bg`, kartu/sidebar/topbar `surface` putih |
| Border | 1px `border`; jangan 2px kecuali fokus/terpilih |
| Radius | Kartu 12px, kontrol 8px, badge pill; jangan campur radius sembarangan |
| Bayangan | Hanya `elevation.card` pada kartu; dropdown/modal/tooltip boleh lebih tebal |
| Gradien | Dilarang, kecuali isi area grafik (hijau → transparan) |
| Warna aksen | Maksimal 1 elemen "solid hijau besar" per viewport selain menu aktif |
| Densitas | Baris tabel 56px, kartu padding 20px; jangan memadatkan |
| Teks | Maksimal 2 bobot per kartu (600/700 untuk judul-angka, 400/500 sisanya) |
| Ikon | Satu keluarga (Lucide), stroke 1.75px, 20px di menu |
| Avatar | Bulat, foto asli; fallback inisial pada `primary-100` |
| Pemisah | Gunakan whitespace dulu, divider hanya jika perlu (tabel, daftar) |
| Animasi | 150–200ms, ease-out, hanya opacity/transform/warna |

---

## 2. Color Palette

### 2.1 Warna merek

| Token | Hex | Dipakai untuk |
|-------|-----|---------------|
| `primary-50` | `#EFFAF3` | Latar hover menu, latar ikon kartu |
| `primary-100` | `#D9F2E3` | Latar ikon stat, avatar fallback, chip tipe |
| `primary-300` | `#82D0A4` | Border fokus ringan, garis dekoratif |
| `primary-500` | `#25A05E` | Ikon aktif sekunder, progress |
| **`primary-600`** | **`#12853F`** | **Tombol utama, menu aktif, link, ID permintaan, langkah workflow selesai** |
| `primary-700` | `#0E6F34` | Hover tombol primary |
| `primary-800` | `#0B5A2A` | Pressed, teks di atas `primary-100` |
| `chart-line` | `#16A34A` | Garis grafik, titik data |

> Sidebar aktif di screenshot berwarna hijau tua solid dengan teks putih. Pertahankan, memakai `primary-600` (bukan lebih gelap) agar tetap segar.

### 2.2 Netral

| Token | Hex | Dipakai untuk |
|-------|-----|---------------|
| `bg` | `#F6F8F9` | Latar halaman |
| `surface` | `#FFFFFF` | Kartu, sidebar, topbar, dropdown, modal |
| `surface-muted` | `#F9FBFA` | Header tabel, hover baris, latar input disabled |
| `border` | `#E6EAED` | Border kartu, divider tabel, garis grafik |
| `border-strong` | `#D5DBE0` | Border input & select |
| `text` | `#111A2B` | Judul, angka utama, isi tabel |
| `text-secondary` | `#4B5667` | Menu non-aktif, teks isi |
| `text-muted` | `#6B7686` | Label stat, caption, sumbu grafik, jabatan |
| `text-placeholder` | `#94A0AE` | Placeholder input |

### 2.3 Warna status

| Status | Latar | Teks | Dot/Grafik | Dipakai untuk |
|--------|-------|------|------------|---------------|
| Pending / Menunggu | `#FFF3D3` | `#A15C07` | `#F5B72E` | Menunggu persetujuan |
| In Review / Ditinjau | `#E3F6EA` | `#12853F` | `#4DB77D` | Sedang ditinjau |
| Approved / Disetujui | `#D3F0DE` | `#0B5A2A` | `#12853F` | Sudah disetujui, dicairkan |
| Rejected / Ditolak | `#FDE8E8` | `#C62828` | `#E5484D` | Ditolak, gagal |
| Processing / Diproses | `#E6F0FF` | `#1D5FD1` | `#4C8DF6` | Pencairan sedang diproses |
| Draft | `#F1F3F5` | `#4B5667` | `#9AA5B1` | Belum dikirim |

Catatan: di screenshot, *In Review* dan *Approved* sama-sama hijau. Di sini
dibedakan (hijau muda vs hijau tua) supaya irisan donut dan badge tidak tertukar.
Status **tidak boleh hanya dibedakan warna**: selalu sertakan teks (dan dot/ikon).

### 2.4 Tren & indikator
- Naik: `#12853F` + ikon `trending-up` / panah ↑
- Turun: `#D92D20` + ikon `trending-down` / panah ↓
- Untuk metrik "turun itu baik" (mis. Rejected turun), tetap tampilkan arah panah apa adanya; warna mengikuti **makna** (baik = hijau).

### 2.5 Aturan kontras
- Teks isi minimal 4.5:1; teks besar/ikon minimal 3:1.
- Teks putih hanya di atas `primary-600` ke atas (gelap).
- Teks badge selalu gelap di atas latar tint, jangan memakai warna dot sebagai teks.

---

## 3. Typography

**Font:** Plus Jakarta Sans (cadangan Inter). Bobot dipakai: 400, 500, 600, 700.
Angka pada tabel/stat memakai `font-variant-numeric: tabular-nums`.

| Peran | Ukuran / Line-height | Bobot | Warna |
|-------|----------------------|-------|-------|
| Judul halaman ("Expense Approval Dashboard") | 20 / 28 | 700 | `text` |
| Subjudul ("Welcome back, Olivia Rhye") | 13 / 20 | 400 | `text-secondary` |
| Judul kartu ("Expense Overview") | 15 / 22 | 600 | `text` |
| Label stat ("Pending Approvals") | 13 / 18 | 500 | `text-muted` |
| Nilai stat ("$48,750.50") | 24 / 32 | 700 | `text` |
| Tren ("12% from last week") | 12 / 16 | 500 | tren / `text-muted` |
| Menu sidebar | 14 / 20 | 500 | `text-secondary` (aktif: putih) |
| Header tabel | 12 / 16 | 600 | `text-muted` |
| Isi tabel | 13 / 20 | 500 | `text` |
| ID permintaan (REQ-…) | 13 / 20 | 700 | `primary-600` |
| Badge | 12 / 16 | 600 | sesuai status |
| Tombol | 14 / 20 | 600 | sesuai varian |
| Caption/jabatan | 12 / 16 | 400 | `text-muted` |

Aturan:
- Hierarki dibentuk oleh **ukuran + bobot + warna**, bukan huruf kapital semua. Jangan `uppercase` pada header tabel.
- Angka uang rata kanan di tabel; format `id-ID` dengan awalan `Rp` (mis. `Rp 48.750.500`).
- Potong teks panjang dengan `truncate` + `title`; jangan memecah baris pada sel tabel.

---

## 4. Layout System

### 4.1 Sidebar [S]
- Lebar 240px, latar `surface`, border kanan 1px `border`. Padding 16px.
- Logo + nama aplikasi di atas (tinggi 72px, sejajar topbar).
- Item menu: tinggi 44px, radius 8px, ikon 20px + label, jarak ikon–teks 12px, jarak antar item 4px.
  - Default: teks `text-secondary`, ikon `text-muted`.
  - Hover: latar `primary-50`, teks `text`.
  - **Aktif: latar `primary-600`, teks & ikon putih, bobot 600.**
- Urutan menu: Dashboard, Pengajuan Saya, Semua Pengajuan, Perjalanan/Mileage, Pengeluaran, Persetujuan, Pencairan, Laporan, Analitik, Kebijakan & Aturan, Pengaturan, Pengguna. Item menu ditampilkan sesuai izin pengguna (`usePermissions`).
- **Kartu bantuan** menempel di bawah: ilustrasi kecil, judul "Butuh Bantuan?", teks 12px, tombol primary penuh lebar.
- Mode collapsed (≤1024px): 72px, hanya ikon + tooltip.

### 4.2 Topbar [S]
- Tinggi 72px, latar `surface`, border bawah 1px `border`, padding horizontal 24px.
- Kiri: judul halaman (20px/700) + sapaan di bawahnya.
- Kanan: **kolom pencarian** (lebar 340px, radius 8px, ikon kaca pembesar), **lonceng** dengan badge hijau angka, **profil** (avatar 40px, nama 600, jabatan 12px muted, chevron).

### 4.3 Area konten & grid
- Latar `bg`; padding 20px; gap antar kartu **16px**.
- Grid 12 kolom (`grid grid-cols-12 gap-4`).
- Pola Dashboard (≥1280px):

```
Baris 1 : 5 stat card sama lebar                         (col-span 12 → 5 × auto)
Baris 2 : Grafik tren (≈ 5/12) │ Donut status (≈ 3/12) │ Kolom kanan (≈ 3/12)
Baris 3 : Tabel pending approvals (≈ 9/12)               │ ↑ lanjutan kolom kanan
```
Kolom kanan memuat **Recent Requests** lalu **Approval Workflow**, membentang dua baris.

### 4.4 Skala spasi
4 / 8 / 12 / 16 / 20 / 24 / 32px. Padding kartu 20px; jarak judul kartu ke isi 16px;
jarak antar kartu 16px; jarak antar field form 16px; jarak label–input 6px.

---

## 5. Reusable Components

### 5.1 Button

| Varian | Gaya |
|--------|------|
| Primary | Latar `primary-600`, teks putih, radius 8, tinggi 40, padding 0 16; hover `primary-700`; active `primary-800` |
| Secondary | Latar putih, border `border-strong`, teks `text`; hover `surface-muted` |
| Ghost / link | Tanpa latar, teks `primary-600`; hover `primary-50` ("View All") |
| Danger | Latar `#D92D20`, teks putih (hapus permanen) |
| Icon button | 36×36, radius 8, `aria-label` wajib |
| Ukuran | sm 32px · md 40px (default) · lg 44px |

Disabled: opacity 50%, `cursor-not-allowed`. Loading: spinner 16px + teks tetap, tombol tidak bisa diklik.

### 5.2 Input, Select, Search
- Tinggi 40px (sm: 36px), radius 8, border 1px `border-strong`, latar putih, teks 14px, placeholder `text-placeholder`.
- Fokus: border `primary-600` + `focus-ring`.
- Error: border `#D92D20` + pesan 12px merah di bawah + ikon.
- Select/filter dropdown (mis. "All Types"): sama seperti input + chevron kanan; versi kecil tinggi 36px.
- Search: ikon kiri 16px `text-muted`, padding kiri 40px.
- Label di atas input: 13px/500 `text`; tanda wajib `*` merah.

### 5.3 Card
Latar `surface`, border 1px `border`, radius 12, padding 20, `elevation.card`.
Header kartu: judul 15px/600 di kiri, aksi (dropdown/link) di kanan, jarak ke isi 16px.

### 5.4 Stat card [S]
- Ikon dalam **lingkaran 40px** berlatar `primary-100` (merah `rejected-bg` untuk Rejected), ikon 20px outline.
- Di sebelah ikon: label (13px muted) di atas, **nilai** 24px/700 di bawah.
- Baris tren paling bawah: ikon panah kecil + `12%` berwarna + "from last week" muted.
- Tinggi ±116px. Lima kartu sejajar dengan lebar sama.

### 5.5 Tabel data [S]
- Dibungkus kartu. Header: latar `surface-muted`, teks 12px/600 `text-muted`, tinggi 44px, border bawah `border`.
- Baris: tinggi 56px, border bawah `border`, hover `surface-muted`.
- Kolom khas: Request ID (hijau tebal) · Karyawan (avatar 28px + nama) · Tipe (chip) · Tanggal · Jumlah · Departemen · Dikirim · Aksi (ikon mata + titik tiga).
- Toolbar di atas tabel: judul kiri; filter (select) + tombol filter ikon kanan.
- Footer: "Showing 1 to 5 of 32 results" (muted) kiri; **pagination** kanan: kotak 32×32 radius 8, halaman aktif `primary-600` putih, elipsis, tombol prev/next.
- Angka uang rata kanan; teks rata kiri; aksi rata tengah.
- Wajib: *skeleton rows* saat memuat, *empty state* saat kosong.

### 5.6 Badge status
Pill, tinggi 24, padding 0 10, teks 12/600, dot 6px di kiri (opsional) — warna lihat 2.3.
Contoh: `Pending` kuning, `In Review` hijau muda, `Approved` hijau tua, `Rejected` merah.

### 5.7 Chip tipe pengajuan [S]
Radius 6, latar `type-bg`, teks `type-fg`, ikon 14px (mobil = Mileage, dokumen = Expense) + label, tinggi 26.

### 5.8 Avatar
Bulat, 28px (tabel), 40px (daftar & topbar), 48px+ (profil). Fallback inisial di `primary-100`/`primary-800`.

### 5.9 Modal
Overlay `rgba(17,26,43,0.45)`; panel putih radius 16, padding 24, `elevation.modal`, lebar 480 (kecil) / 640 (form).
Header: judul 18/700 + tombol tutup. Footer: **Batal** (secondary) kiri-kanan bersama aksi utama di kanan.
Modal konfirmasi Tolak wajib memuat textarea alasan.

### 5.10 Dropdown / menu aksi
Panel putih, border `border`, radius 8, `elevation.dropdown`, lebar min 180, item tinggi 36, hover `surface-muted`, aksi destruktif berwarna merah di bawah pemisah.

### 5.11 Tooltip data grafik [S]
Kartu putih kecil, radius 8, `elevation.tooltip`, tanggal 12px muted + nilai 14px/700. Titik aktif pada garis: lingkaran 8px `chart-line` dengan ring putih.

### 5.12 Timeline "Approval Workflow" [S]
Vertikal. Setiap langkah: lingkaran 20px + garis penghubung 2px.
- Selesai: lingkaran `primary-600` + ikon centang putih, garis `primary-600`.
- Menunggu/belum: lingkaran putih border `border-strong`, garis `border`.
- Isi: judul 13/600, tanggal-waktu 12 muted (kiri), nama penyetuju 12 muted (kanan).
- Di bawah: tombol **Reject** (secondary) dan **Approve** (primary), masing-masing 50% lebar.

### 5.13 Komponen lain
- **Empty state:** ilustrasi 96px, judul 15/600, teks muted, tombol aksi.
- **Toast:** kanan atas, kartu putih + ikon status, hilang 4 detik.
- **Skeleton:** blok `#EEF1F3` radius 6, animasi pulse.
- **Tabs:** garis bawah 2px `primary-600` pada tab aktif, teks `text` 600.
- **Date range picker, file upload (drag & drop), progress bar:** isi `primary-600`, track `primary-100`.

---

## 6. Page Design

### 6.1 Dashboard (acuan utama screenshot)
1. **5 stat card:** Menunggu Persetujuan · Total Pengajuan · Total Nominal · Nominal Disetujui · Nominal Ditolak (ikon merah).
2. **Expense Overview:** area/line chart bulanan, dropdown rentang ("Bulan Ini"), grid horizontal putus-putus `border`, sumbu 12px muted, area di bawah garis gradien `chart-line` 16% → 0%.
3. **Requests by Status:** donut dengan **total di tengah** (angka 24/700 + "Total"), legenda di kanan (dot · label · jumlah · persen).
4. **Recent Requests:** 4 item, tiap item: ID hijau + badge kanan, avatar + nama + jabatan, nominal & tanggal rata kanan. Link "View All" di header.
5. **Pending Approvals:** tabel 5 baris + pagination (5.5).
6. **Approval Workflow:** timeline permintaan terpilih + Reject/Approve.

### 6.2 Pengajuan
- **Daftar:** header halaman + tombol primary "Buat Pengajuan"; tab status (Semua, Draft, Menunggu, Disetujui, Ditolak); toolbar filter + pencarian; tabel (5.5) dengan kolom ID, Judul, Tipe, Tanggal, Jumlah, Status (badge), Aksi.
- **Form pengajuan** (halaman penuh atau modal lebar): kartu 2 kolom — kiri data utama (tipe, tanggal, kategori, departemen, nominal, deskripsi), kanan unggah bukti (drag & drop, pratinjau, maks 5 file). Footer sticky: Simpan Draft (secondary) + Kirim (primary).
- Mileage: field jarak, asal, tujuan, tarif per km; nominal dihitung otomatis dan tampil read-only.
- Validasi inline per field, ringkasan error di atas bila gagal kirim.

### 6.3 Persetujuan
- Stat ringkas (menunggu, ditinjau hari ini, disetujui, ditolak).
- Tabel **Pending Approvals** dengan filter tipe/departemen/rentang tanggal; aksi cepat ikon mata (detail) dan menu titik tiga.
- **Detail** sebagai drawer kanan (lebar 480) atau halaman: ringkasan, bukti (galeri), riwayat komentar, **Approval Workflow** (5.12), tombol Approve/Reject. Reject memunculkan modal alasan wajib.
- Aksi massal: pilih beberapa baris → bar aksi melayang di bawah (Setujui terpilih).

### 6.4 Pencairan
- Stat: Menunggu Pencairan · Diproses · Dicairkan Bulan Ini · Gagal.
- Tabel permintaan **sudah disetujui**: kolom ID, Karyawan, Rekening/Metode, Jumlah, Disetujui pada, Status pencairan (Menunggu / Diproses / Dicairkan / Gagal), Aksi.
- Aksi: "Cairkan" (primary) per baris, **"Cairkan Terpilih"** (batch) dengan modal konfirmasi yang menampilkan total nominal & jumlah penerima.
- Detail pencairan: nomor referensi, tanggal, metode, catatan, bukti transfer (unggah/unduh).
- Status Gagal menampilkan alasan + tombol "Coba Lagi".

### 6.5 Laporan
- Filter di atas dalam satu kartu: rentang tanggal, departemen, tipe, status, tombol "Terapkan" (primary) dan "Reset".
- Stat ringkas hasil filter.
- Grafik: tren pengeluaran (line/area), pengeluaran per departemen (bar horizontal), komposisi per kategori/status (donut).
- Tabel rincian dengan total baris di bawah (tebal).
- Aksi ekspor (PDF/Excel/CSV) lewat dropdown di kanan atas kartu; tombol hijau hanya "Ekspor" utama.

### 6.6 Standar umum semua halaman
Judul + deskripsi singkat di topbar; satu aksi utama di kanan atas konten; konten dalam kartu; empty/loading/error state tersedia untuk setiap tabel dan grafik.

---

## 7. Interaction & Responsive

### 7.1 State interaktif

| Elemen | Hover | Active | Focus | Disabled |
|--------|-------|--------|-------|----------|
| Button primary | `primary-700` | `primary-800` | `focus-ring` | opacity 50% |
| Button secondary | latar `surface-muted` | `#EEF1F3` | `focus-ring` | opacity 50% |
| Menu sidebar | `primary-50` | `primary-600` putih | `focus-ring` | — |
| Baris tabel | `surface-muted` | — | outline `primary-300` | — |
| Kartu klik | `elevation.card-hover`, border `primary-200` | translateY(0) | `focus-ring` | — |
| Input | border `text-muted` | — | border `primary-600` + ring | latar `surface-muted` |

Transisi `150ms ease-out` pada warna/bayangan. Pastikan fokus keyboard selalu terlihat.

### 7.2 Loading
- Tabel: 5 baris skeleton. Kartu stat: skeleton untuk nilai. Grafik: placeholder abu dengan pulse.
- Tombol aksi (Approve, Kirim, Cairkan): spinner + disabled sampai selesai.
- Hindari spinner layar penuh kecuali muat awal.

### 7.3 Validasi form
- Validasi saat `blur`, ulang saat `input` setelah pernah error.
- Pesan spesifik ("Nominal harus lebih dari 0"), bukan "Invalid".
- Field wajib bertanda `*`; tombol Kirim tetap aktif, error ditampilkan saat dicoba; fokus berpindah ke field error pertama.
- Aksi destruktif (Tolak, Hapus) wajib konfirmasi; Tolak wajib alasan minimal 10 karakter.

### 7.4 Toast & umpan balik
Sukses (hijau), error (merah), info (netral); judul singkat + deskripsi. Tombol "Urungkan" untuk aksi yang bisa dibatalkan.

### 7.5 Responsive

| Lebar | Perilaku |
|-------|----------|
| ≥1280px | Layout penuh (sidebar 240px, grid 12 kolom seperti 4.3) |
| 1024–1279px | Sidebar collapsed 72px; kolom kanan Dashboard pindah ke bawah (full width) |
| 768–1023px | Sidebar jadi **drawer** (tombol hamburger di topbar); stat card 2 kolom; grafik & donut bertumpuk |
| <768px | 1 kolom; stat card 1–2 kolom; search topbar jadi ikon; padding 12px |

- Tabel: bungkus `overflow-x-auto`; di mobile ubah baris jadi **kartu daftar** (ID + status di atas, detail di bawah) untuk tabel utama.
- Target sentuh minimal 40×40px. Modal jadi bottom sheet penuh lebar di mobile.
- Grafik: `height` responsif, legenda pindah ke bawah bila sempit.

---

## 8. Vue Component Guidelines

Stack: **Laravel + Inertia.js + Vue 3 + Tailwind CSS** (Vite). Komponen memakai
`<script setup>` dengan JavaScript (sesuai struktur proyek: `.vue` dan `.js`).

### 8.1 Struktur folder

```
resources/
├── js/
│   ├── Components/
│   │   ├── UI/                      # komponen dasar, tanpa logika bisnis
│   │   │   ├── BaseButton.vue
│   │   │   ├── BaseInput.vue
│   │   │   ├── BaseSelect.vue
│   │   │   ├── BaseModal.vue
│   │   │   ├── StatusBadge.vue
│   │   │   └── DataTable.vue        # termasuk toolbar filter + pagination
│   │   └── Layout/                  # potongan kerangka aplikasi
│   │       ├── AppSidebar.vue
│   │       ├── AppHeader.vue
│   │       └── PageHeader.vue
│   ├── Composables/
│   │   ├── usePermissions.js
│   │   ├── useCurrency.js
│   │   └── useNotification.js
│   ├── Layouts/                     # pembungkus halaman (persistent layout Inertia)
│   │   ├── AuthLayout.vue
│   │   └── AppLayout.vue
│   └── Pages/                       # satu folder per modul, dirender controller Laravel
│       ├── Dashboard/
│       ├── PaymentRequests/         # Pengajuan
│       ├── Approvals/               # Persetujuan
│       ├── Disbursements/           # Pencairan
│       ├── Reports/                 # Laporan
│       └── Users/                   # Pengguna
└── css/
    └── app.css                      # @tailwind + font + gaya dasar body
```

**Konvensi isi folder `Pages/<Modul>/`**

```
PaymentRequests/
├── Index.vue        # daftar (DataTable + filter)
├── Create.vue       # form baru
├── Edit.vue
├── Show.vue         # detail + ApprovalTimeline
└── Partials/        # bagian khusus modul ini (FilterBar.vue, RequestForm.vue, dst.)
```

**Komponen yang belum ada di struktur, ditambahkan bila dibutuhkan**

| Komponen | Lokasi | Keterangan |
|----------|--------|------------|
| `BaseCard`, `BaseDropdown`, `BaseAvatar`, `BaseTabs`, `BaseSkeleton`, `EmptyState` | `Components/UI/` | Dasar generik |
| `StatCard`, `TypeChip`, `ApprovalTimeline`, `ChartCard` | `Components/Shared/` (folder baru) | Dipakai lebih dari satu modul, berisi tampilan khusus domain |
| Toast | dirender di `AppLayout.vue` | Datanya dari `useNotification` |

### 8.2 Aturan pemisahan komponen
1. **Alur ketergantungan:** `Pages` → `Layouts` & `Components`. `Components/UI` tidak boleh mengimpor `Shared`, `Layout`, atau `Pages`.
2. Komponen `UI` **murni presentasi**: tanpa `router`, `usePage`, atau panggilan API. Semua lewat props, slot, dan emit.
3. Komponen `Layout/` boleh memakai `usePage()` (data user, menu, flash) dan `usePermissions()`.
4. `Pages/*` hanya **menyusun** komponen. Data datang dari controller sebagai props; jangan fetch ulang dengan axios saat `onMounted`.
5. Navigasi memakai `<Link>` dan `router` dari `@inertiajs/vue3`; form memakai `useForm`. Error validasi server (`form.errors.field`) dioper ke prop `error` pada `BaseInput` / `BaseSelect`.
6. Tabel besar memakai **paginasi server-side**: `DataTable` menerima paginator Laravel (`data`, `links`, `from`, `to`, `total`) dan memicu `router.get(..., { preserveState: true })` saat filter/halaman berubah.
7. Satu komponen = satu tanggung jawab; pecah bila > ±200 baris atau punya lebih dari satu alasan berubah.
8. Penamaan PascalCase; prefiks `Base` untuk dasar UI, `App` untuk bagian layout. Satu file satu komponen.
9. Props dideklarasikan dengan tipe dan nilai default; jangan memutasi props. Variasi konten lewat **slot** (`#actions`, `#empty`), bukan banyak prop boolean.
10. Persistent layout: halaman memilih layout lewat `defineOptions({ layout: AppLayout })`, atau default di `resolve` pada `app.js`; halaman login memakai `AuthLayout`.

### 8.3 Composable
- Awali `use…`; kembalikan `ref` / `computed` + fungsi.
- `usePermissions()`: membaca `usePage().props.auth` dan menyediakan `can('approve-request')` dan `hasRole('finance')`. Dipakai untuk **menyembunyikan** menu/tombol; otorisasi sebenarnya tetap di server (Policy/Gate), bukan hanya di UI.
- `useCurrency()`: `formatRupiah(value)` (`Rp 48.750.500`, locale `id-ID`) dan `formatNumber`. Dipakai di semua tabel, stat card, dan grafik, jangan format manual.
- `useNotification()`: `success()`, `error()`, `info()`; sekaligus menampilkan flash message dari `usePage().props.flash` sebagai toast.
- Logika pemakaian ulang yang lain (mis. filter tabel) dibuat sebagai composable baru di folder yang sama.

### 8.4 Penggunaan Tailwind
1. **Token di `tailwind.config.js`**, bukan hex mentah di template.
2. Gunakan kelas utilitas langsung; pola berulang ≥3 kali dijadikan **komponen Vue**, bukan `@apply` berlebihan.
3. Urutan kelas konsisten: layout → ukuran → spasi → tipografi → warna → border/radius → bayangan → state (`prettier-plugin-tailwindcss`).
4. Varian dikelola lewat objek/`computed` yang berisi **string kelas utuh**. Jangan menyusun nama kelas dinamis (`bg-${x}` tidak akan ter-generate).
5. Tidak ada `style=""` inline kecuali nilai dinamis (lebar progress, posisi).
6. Pakai `focus-visible:` untuk cincin fokus dan `motion-reduce:` untuk animasi.

```js
// tailwind.config.js
import defaultTheme from 'tailwindcss/defaultTheme'

export default {
  content: [
    './resources/views/**/*.blade.php',
    './resources/js/**/*.vue',
    './resources/js/**/*.js',
  ],
  theme: {
    extend: {
      fontFamily: { sans: ['Plus Jakarta Sans', 'Inter', ...defaultTheme.fontFamily.sans] },
      colors: {
        primary: {
          50: '#EFFAF3', 100: '#D9F2E3', 200: '#B4E4C8', 300: '#82D0A4', 400: '#4DB77D',
          500: '#25A05E', 600: '#12853F', 700: '#0E6F34', 800: '#0B5A2A', 900: '#08431F',
        },
        page: '#F6F8F9',
        line: { DEFAULT: '#E6EAED', strong: '#D5DBE0' },
        ink: { DEFAULT: '#111A2B', secondary: '#4B5667', muted: '#6B7686', placeholder: '#94A0AE' },
        status: {
          pending:    { bg: '#FFF3D3', fg: '#A15C07', dot: '#F5B72E' },
          review:     { bg: '#E3F6EA', fg: '#12853F', dot: '#4DB77D' },
          approved:   { bg: '#D3F0DE', fg: '#0B5A2A', dot: '#12853F' },
          rejected:   { bg: '#FDE8E8', fg: '#C62828', dot: '#E5484D' },
          processing: { bg: '#E6F0FF', fg: '#1D5FD1', dot: '#4C8DF6' },
          draft:      { bg: '#F1F3F5', fg: '#4B5667', dot: '#9AA5B1' },
        },
      },
      borderRadius: { md: '8px', lg: '12px', xl: '16px' },
      boxShadow: {
        card: '0 1px 2px rgba(17,26,43,0.04)',
        'card-hover': '0 4px 12px rgba(17,26,43,0.06)',
        dropdown: '0 8px 24px rgba(17,26,43,0.10), 0 2px 6px rgba(17,26,43,0.04)',
        modal: '0 20px 40px rgba(17,26,43,0.16)',
        focus: '0 0 0 3px rgba(18,133,63,0.25)',
      },
      width: { sidebar: '240px' },
      height: { topbar: '72px' },
    },
  },
}
```

```css
/* resources/css/app.css */
@tailwind base;
@tailwind components;
@tailwind utilities;

@layer base {
  body { @apply bg-page font-sans text-sm text-ink antialiased; }
  .tabular { font-variant-numeric: tabular-nums; }
}
```

### 8.5 Contoh komponen

```vue
<!-- resources/js/Components/UI/StatusBadge.vue -->
<script setup>
import { computed } from 'vue'

const props = defineProps({
  // pending | review | approved | rejected | processing | draft
  status: { type: String, required: true },
  label: { type: String, default: null },
})

const labels = {
  pending: 'Menunggu', review: 'Ditinjau', approved: 'Disetujui',
  rejected: 'Ditolak', processing: 'Diproses', draft: 'Draft',
}
const badge = {
  pending:    'bg-status-pending-bg text-status-pending-fg',
  review:     'bg-status-review-bg text-status-review-fg',
  approved:   'bg-status-approved-bg text-status-approved-fg',
  rejected:   'bg-status-rejected-bg text-status-rejected-fg',
  processing: 'bg-status-processing-bg text-status-processing-fg',
  draft:      'bg-status-draft-bg text-status-draft-fg',
}
const dot = {
  pending: 'bg-status-pending-dot', review: 'bg-status-review-dot',
  approved: 'bg-status-approved-dot', rejected: 'bg-status-rejected-dot',
  processing: 'bg-status-processing-dot', draft: 'bg-status-draft-dot',
}

const text = computed(() => props.label ?? labels[props.status] ?? props.status)
</script>

<template>
  <span
    class="inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-semibold"
    :class="badge[props.status]"
  >
    <span class="size-1.5 rounded-full" :class="dot[props.status]" />
    {{ text }}
  </span>
</template>
```

**Kontrak `DataTable.vue`** (acuan saat membangunnya)

| Prop / slot | Keterangan |
|-------------|------------|
| `columns` | `[{ key, label, align?, width? }]` |
| `rows` | paginator Laravel (`data`, `links`, `from`, `to`, `total`) |
| `loading` | menampilkan 5 baris skeleton |
| slot `#cell-{key}` | isi sel kustom (mis. `#cell-status` → `StatusBadge`) |
| slot `#toolbar` | filter select + tombol filter di kanan judul |
| slot `#actions` | ikon mata + menu titik tiga per baris |
| slot `#empty` | empty state |
| emit `change` | saat halaman atau filter berubah |

### 8.6 Grafik
**Library:** `vue3-apexcharts` (alternatif: Chart.js). Dibungkus `Components/Shared/ChartCard.vue`.

```js
const areaOptions = {
  chart: { type: 'area', height: 240, fontFamily: 'Plus Jakarta Sans, sans-serif',
           toolbar: { show: false }, zoom: { enabled: false } },
  colors: ['#16A34A'],
  stroke: { width: 2, curve: 'smooth' },
  fill: { type: 'gradient', gradient: { opacityFrom: 0.16, opacityTo: 0, stops: [0, 100] } },
  markers: { size: 0, hover: { size: 5 }, colors: ['#fff'], strokeColors: '#16A34A', strokeWidth: 2 },
  dataLabels: { enabled: false },
  grid: { strokeDashArray: 4, borderColor: '#E6EAED' },
  xaxis: { axisBorder: { show: false }, axisTicks: { show: false },
           labels: { style: { colors: '#6B7686', fontSize: '12px' } } },
  yaxis: { labels: { style: { colors: '#6B7686', fontSize: '12px' } } },
}

const donutColors = ['#F5B72E', '#4DB77D', '#12853F', '#E5484D'] // Pending, In Review, Approved, Rejected
```
Donut: `plotOptions.pie.donut.size = '72%'`, total di tengah, legenda dibuat sendiri (HTML) di kanan agar sejajar dengan jumlah dan persen. Format nilai di tooltip/sumbu memakai `useCurrency`.

### 8.7 Ikon
**Lucide** (`lucide-vue-next`), outline, `stroke-width` 1.75. Ukuran 20px (menu), 16px (inline/tren), 24px (ilustrasi kecil). Satu keluarga ikon saja; ikon tanpa teks wajib `aria-label`.

---

## 9. Do's and Don'ts

### Do
- Pakai **token Tailwind**, bukan hex mentah.
- Pertahankan **satu aksen hijau**; warna lain hanya untuk status & grafik.
- Beri **ruang napas** (padding 20px, gap 16px) dan selaraskan tepi antar kartu.
- Tampilkan **label + angka + tren** pada setiap stat card.
- Pakai badge status lembut dengan teks gelap; tambahkan teks, bukan hanya warna.
- Format angka `id-ID`, rata kanan, `tabular-nums`.
- Sediakan skeleton, empty state, dan error state di setiap tabel/grafik.
- Uji kontras dan navigasi keyboard.

### Don't
- Jangan memakai bayangan tebal, gradien selain area grafik, atau border 2px.
- Jangan membuat lebih dari satu tombol primary dalam satu area.
- Jangan mencampur radius, ikon, atau font secara acak.
- Jangan membedakan status hanya dengan warna merah vs hijau.
- Jangan menaruh teks putih di atas warna terang (kuning, `primary-300` ke bawah).
- Jangan memadatkan tabel (<48px per baris) atau memasukkan >6 irisan donut.
- Jangan menyembunyikan aksi penting di balik ikon tanpa label/tooltip.
- Jangan menaruh logika bisnis di dalam komponen `UI`.

---

## 10. Catatan keandalan nilai

- **[S]** struktur, urutan elemen, proporsi relatif: diambil dari screenshot.
- **[E]** warna, ukuran font, radius: estimasi dari gambar buram, sengaja **dipertegas** (hijau dicerahkan ±8% dan dinaikkan kontrasnya; teks sekunder digelapkan agar lulus AA).
- **[D]** mode collapsed sidebar, status Processing, ukuran modal/drawer, breakpoint: tidak terlihat di screenshot, ditetapkan sebagai standar.
- Jika Anda memiliki file desain asli (Figma), cocokkan hex & ukuran font di sana sebelum dijadikan standar tim.
