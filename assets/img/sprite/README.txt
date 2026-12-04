SPRITE KARAKTER

Taruh gambar (PNG transparan disarankan, rasio sekitar 360x560) di folder ini, beri nama:

  <id karakter>_<ekspresi>.png

id karakter = kunci di "karakter" pada data/story.json ("a", "b", "c", ...). Ekspresi: biasa, senang, sedih, kaget, malu.
Contoh:  a_biasa.png  a_senang.png  a_sedih.png  b_biasa.png

Cukup satu gambar untuk semua ekspresi? Namai  a.png  (tanpa ekspresi).
Ekstensi boleh png, webp, gif, jpg. Huruf besar/kecil pada nama bebas.
Karakter/ekspresi yang tidak ada filenya tidak ditampilkan (peringatan muncul di console browser dan cek-cerita.php).

Di cerita, sprite muncul lewat:
  "a(senang): Halo!"                          dialog + ekspresi (sosok a tampil otomatis)
  { "tampil": { "a": "sedih", "b": null } }   tampilkan a (sedih), sembunyikan b
