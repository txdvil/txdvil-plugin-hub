# TXDVIL Plugin Hub

Plugin WordPress untuk memasang dan memperbarui plugin TXDVIL langsung dari GitHub Releases, tanpa upload zip.

## Cara pakai

1. Pasang plugin ini sekali di setiap website (upload `txdvil-plugin-hub.zip` dari halaman Releases).
2. Buka **Plugins → Plugin Hub**.
3. Centang plugin yang dibutuhkan website itu, lalu klik **Pasang & aktifkan yang dicentang**.
4. Untuk satu plugin saja, klik **Cek update** di barisnya. Untuk semua sekaligus, klik **Cek update semua** di atas. Lalu klik **Perbarui** di baris yang ada update, atau **Perbarui semua yang ada update**.

Hub mengenali plugin yang sudah terpasang walau nama foldernya berbeda (cocok lewat nama file utama), dan menimpanya di folder yang sama. Plugin yang aktif tetap aktif setelah diperbarui.

## Menambah plugin ke katalog

Edit `catalog.json` di repo ini. Semua website membaca katalog terbaru dari GitHub (cache 12 jam, atau klik **Cek update semua**), jadi tidak perlu merilis ulang Hub.

```json
{
  "repo": "txdvil/nama-repo",
  "folder": "nama-folder-plugin",
  "file": "file-utama.php",
  "name": "Nama Plugin",
  "group": "Situs media",
  "description": "Keterangan singkat."
}
```

Syarat plugin: repo publik, punya GitHub Release dengan tag `vX.Y.Z` dan lampiran `.zip` yang berisi satu folder plugin. Kalau tidak ada lampiran zip, Hub memakai arsip source code rilis dan menamai foldernya sesuai `folder`.

## Batas GitHub API

Tanpa token, GitHub mengizinkan 60 permintaan per jam per IP server. Hub menyimpan info rilis selama 6 jam, jadi biasanya cukup. Kalau muncul pesan batas akses, isi token GitHub (fine-grained, akses baca repo publik) di bagian **Pengaturan** halaman Hub.

## Rilis

Naikkan `Version:` dan `TPH_VER` di `txdvil-plugin-hub.php`, lalu push ke `main`. GitHub Actions membuat rilis dan zip otomatis.
