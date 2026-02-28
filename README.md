- Login digunakan oleh:
- Chef
- Kasir
- Owner / Admin

---

### 3️⃣ Chef
Chef memiliki dua tanggung jawab utama:

#### 🔹 A. Setup Stok Harian
- Dilakukan setiap hari
- Menentukan jumlah stok per menu
- Contoh:
- Nasi Goreng → 50 porsi
- Ayam Goreng → 30 porsi

#### 🔹 B. Memproses Pesanan
- Menerima pesanan dari pelanggan
- Memasak menu
- Menandai pesanan sebagai **“Selesai Dimasak”**

---

### 4️⃣ Kasir
- Melihat pesanan yang sudah selesai dimasak
- Memproses transaksi / pembayaran
- Membantu alur penyajian pesanan

---

### 5️⃣ Owner / Admin (**Fitur Utama Tugas**)

#### ✅ CRUD Menu
- Tambah menu
- Edit menu
- Hapus menu
- Lihat daftar menu

#### ✅ CRUD Kategori Menu
- Contoh kategori:
- Makanan Berat
- Makanan Ringan
- Minuman

#### ✅ Laporan Keuangan
- Melihat ringkasan transaksi
- Total pemasukan
- Rekap penjualan berdasarkan periode tertentu

> CRUD Menu & Kategori merupakan **fokus utama penilaian tugas**.  
> Laporan keuangan merupakan **fitur pengembangan tambahan**.

---

## 🔄 Alur Sistem Singkat
1. Pelanggan memilih meja
2. Pelanggan memesan makanan
3. Pesanan masuk ke dashboard Chef dan Kasir
4. Chef memasak dan menyelesaikan pesanan
5. Kasir memproses transaksi
6. Owner dapat melihat laporan keuangan

---

## 👥 Role & Hak Akses

| Role        | Hak Akses |
|------------|----------|
| Guest      | Pilih meja, pesan makanan |
| Chef       | Setup stok harian, proses pesanan |
| Kasir      | Proses pesanan & transaksi |
| Owner/Admin| CRUD Menu, CRUD Kategori, Laporan Keuangan |

---

## 🛠️ Teknologi yang Digunakan
- Backend  : Laravel
- Frontend : Blade / Bootstrap
- Database : MySQL
- Tools    : Git, GitHub

---

## 📎 Catatan Tambahan
- Sistem menggunakan konsep **role-based access control**
- Login hanya ditujukan untuk staff internal
- Fitur di luar CRUD Owner dibuat sebagai pengembangan sistem
- Fitur tambahan dapat diabaikan jika di luar ruang lingkup penilaian

---

## 👨‍💻 Author
**Nama:** _Nabilah Cahya Soepardja_  
**Kelas:** XII PPLG 1
**Project:** Tugas Aplikasi Restoran (Laravel)  
**Tahun:** 2026
