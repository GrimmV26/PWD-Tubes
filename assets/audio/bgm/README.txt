BGM / MUSIK LATAR

Taruh lagu (MP3/OGG/WAV/M4A) di folder ini, beri nama bebas tanpa spasi (huruf, angka, - atau _):

  <nama>.mp3

Contoh:  judul.mp3  salju-turun.mp3  ending-a.ogg

Di data/story.json, pada baris cerita:
  { "bgm": "salju-turun", "teks": "..." }    putar lagu (berulang, pindah lagu dengan crossfade)
  { "bgm": "stop", "teks": "..." }           hentikan musik

Musik juga bisa dimulai bersama kartu judul bab:
  "bab": { "judul": "Bab 1", "bgm": "salju-turun" }

Volume mengikuti preset Konfigurasi. Browser baru mengizinkan suara setelah pemain klik/menekan tombol,
jadi lagu pertama mulai pada interaksi pertama.
