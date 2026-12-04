CG / LATAR

Taruh gambar (JPG/PNG/WEBP, rasio 16:9, mis. 1600x900) di folder ini, beri nama sesuai isi "bg" atau "cg" di data/story.json:

  <nama>.jpg

Dua cara memakainya di cerita:
  { "bg": "ruang-musik", "teks": "..." }     LATAR: di belakang sprite karakter (berganti tiap pindah tempat)
  { "cg": "cg-pelukan",  "teks": "..." }     CG KEJADIAN: menutupi layar di atas sprite (adegan spesial)
  { "cg": null, "teks": "..." }              menutup CG, kembali ke latar + sprite

Contoh nama file:  ruang-musik.jpg  atap-salju.png  cg-ending-a.jpg
Nama file = isi "bg" atau "cg" di cerita, tanpa ekstensi ("cg-ending-a.jpg" dipanggil dengan "cg": "cg-ending-a").

File khusus:
  hitam.png   latar yang dipakai game kalau tidak ada latar yang dipilih (jangan dihapus)
  menu.jpg    ilustrasi menu utama di sisi kanan. Kalau tidak ada, menu memakai latar atap-salju + dua sprite pertama.

Huruf besar/kecil pada nama bebas. Nama yang tidak ada filenya = layar kosong.
Cek kesalahan nama lewat cek-cerita.php.
