SPLASH SCREEN BAB

Gambar layar penuh yang tampil bersama kartu judul bab (JPG/PNG/WEBP, rasio 16:9, mis. 1600x900).
Taruh di folder ini dengan nama bebas tanpa spasi:

  <nama>.jpg          mis. bab1.jpg  prolog.png

Pakai di data/story.json, pada kunci "bab" sebuah adegan:

  "bab1": {
    "bab": {
      "judul": "Bab 1 · Ruang Musik",   judul (juga dipakai di halaman Savedata)
      "label": "Chapter 1",             tulisan kecil di atas judul (bawaan: "Bab")
      "splash": "bab1",                 nama file di folder ini, tanpa ekstensi
      "bgm": "salju-turun",             musik yang mulai bersama kartu bab (opsional)
      "durasi": 3500,                   lama tampil dalam milidetik (bawaan 2500)
      "teks": false                     isi false kalau judul sudah ada di dalam gambar splash (opsional)
    },
    "baris": [ ... ]
  }

Tanpa "splash" (atau file-nya tidak ada) yang tampil kartu judul polos berlatar gelap.
