# Sync Google Sheets ke Aplikasi

## Cara Setup

### 1. Buka Google Sheets
Buka spreadsheet Anda di browser.

### 2. Buka Apps Script
Klik menu `Extensions` → `Apps Script`

### 3. Paste Kode Ini
Hapus kode default, paste kode di bawah:

```javascript
// KONFIGURASI - Sesuaikan!
const API_URL = 'https://domain-anda.com/api/sync.php';
const API_KEY = 'YAYASAN2026';

function kirimPembayaran() {
  const sheet = SpreadsheetApp.getActiveSheet();
  const data = sheet.getDataRange().getValues();
  const rows = [];

  // Lewati baris header (baris 1)
  for (let i = 1; i < data.length; i++) {
    const row = data[i];
    if (!row[0]) continue; // skip baris kosong

    rows.push({
      nis: String(row[0]).trim(),
      nama: String(row[1]).trim(),
      jenis_bayar: String(row[4]).trim(),
      jumlah: Number(row[5]) || 0,
      bulan: row[6] || '',
      tanggal: row[7] || '',
      keterangan: String(row[8] || '').trim()
    });
  }

  if (rows.length === 0) {
    SpreadsheetApp.getUi().alert('Tidak ada data untuk dikirim');
    return;
  }

  const payload = {
    aksi: 'pembayaran',
    data: rows
  };

  const options = {
    method: 'post',
    contentType: 'application/json',
    headers: { 'X-API-Key': API_KEY },
    payload: JSON.stringify(payload)
  };

  try {
    const res = UrlFetchApp.fetch(API_URL, options);
    const result = JSON.parse(res);
    SpreadsheetApp.getUi().alert('Hasil: ' + result.pesan);
  } catch (e) {
    SpreadsheetApp.getUi().alert('Error: ' + e.toString());
  }
}

function kirimSiswa() {
  const sheet = SpreadsheetApp.getActiveSheet();
  const data = sheet.getDataRange().getValues();
  const rows = [];

  for (let i = 1; i < data.length; i++) {
    const row = data[i];
    if (!row[0]) continue;

    rows.push({
      nis: String(row[0]).trim(),
      nama: String(row[1]).trim(),
      unit: String(row[2]).trim(),
      kelas: String(row[3]).trim()
    });
  }

  if (rows.length === 0) return;

  const payload = { aksi: 'siswa', data: rows };
  const options = {
    method: 'post',
    contentType: 'application/json',
    headers: { 'X-API-Key': API_KEY },
    payload: JSON.stringify(payload)
  };

  UrlFetchApp.fetch(API_URL, options);
}

// Opsional: trigger otomatis saat edit
function onEdit(e) {
  // Uncomment baris di bawah untuk auto-sync setiap ada perubahan
  // kirimPembayaran();
}
```

### 4. Simpan & Beri Nama
Klik ikon 💾 `Save`, beri nama project (misal: "Sync Keuangan Yayasan").

### 5. Jalankan Izin
- Pilih fungsi `kirimPembayaran` di dropdown
- Klik `Run`
- Setujui izin (akan muncul popup)
- Pilih akun Google Anda
- Klik `Advanced` → `Go to ... (unsafe)` → `Allow`

### 6. Tes
Setelah izin diberikan, jalankan lagi `kirimPembayaran`. Cek dashboard aplikasi.

### 7. (Opsional) Auto-sync
Bisa atur trigger agar jalan otomatis tiap 5-15 menit:
- Klik icon ⏰ `Triggers` (jam) di sidebar
- `Add Trigger`
- Pilih fungsi: `kirimPembayaran`
- Time source: `Time-driven`
- Type: `Minutes timer` → `Every 5 minutes`

## Format Kolom Spreadsheet

### Untuk Pembayaran:
| NIS | Nama | Unit | Kelas | Jenis Bayar | Jumlah | Bulan | Tanggal | Keterangan |
|---|---|---|---|---|---|---|---|---|
| 2024001 | Andi | MTS | VII | SPP | 300000 | 2026-07 | 2026-07-15 | Lunas |

### Untuk Siswa:
| NIS | Nama | Unit | Kelas |
|---|---|---|---|
| 2024001 | Andi | MTS | VII |
