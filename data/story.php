<?php
/**
 * ============================================================
 *  FILE CERITA  (SEMUA TEKS DI SINI ADALAH PLACEHOLDER)
 * ============================================================
 *  Ganti isinya dengan ceritamu sendiri. Tidak perlu mengubah kode lain.
 *
 *  Struktur:
 *   'karakter'  -> tokoh-tokoh (id singkat: a, b, c ... bebas, asal konsisten)
 *   'daftar_bab'-> daftar bab yang bisa dipilih di halaman Savedata
 *   'adegan'    -> kumpulan adegan. Tiap adegan punya 'baris' (urutan teks/perintah)
 *                  dan 'lanjut' (adegan berikutnya setelah baris terakhir).
 *
 *  Isi sebuah baris (semua kunci opsional, boleh digabung):
 *   'bg'         => latar: sekolah-salju | ruang-musik | jalan-malam | atap-salju | hitam
 *   'tampil'     => ['a' => 'senang', 'b' => null]   tampilkan karakter + ekspresi, null = sembunyikan
 *   'siapa'      => id karakter yang bicara (kosongkan untuk narasi)
 *   'ekspresi'   => biasa | senang | sedih | kaget | malu   (untuk karakter yang bicara)
 *   'teks'       => isi kalimat. {nama} akan diganti nama pemain. "\n" untuk baris baru
 *   'afeksi'     => ['a' => 5, 'b' => -2]            ubah nilai kedekatan
 *   'flag'       => ['pernah_bertemu' => true]       simpan kejadian untuk percabangan
 *   'pilihan'    => [ ['teks' => '...', 'afeksi' => [...], 'flag' => [...], 'ke' => 'id_adegan'], ... ]
 *   'ke'         => 'id_adegan'                      lompat langsung
 *   'cek_afeksi' => ['a' => 'id', 'b' => 'id', 'default' => 'id']  lompat ke karakter dengan afeksi tertinggi
 *                  (kalau semua afeksi masih 0, dipakai 'default')
 *   'akhir'      => 'Nama Ending'                    tamat
 *
 *  Tiap karakter: nama, inisial (huruf di lingkaran halaman Afeksi), warna (aksen), rambut/mata (warna ilustrasi bawaan),
 *  gaya (panjang | pendek | ekor), posisi (kiri | tengah | kanan).
 *
 *  Gambar karakter sendiri: isi 'img' => 'assets/img/nama.png' (kalau null, dipakai ilustrasi SVG bawaan).
 */

return [
    'judul' => APP_NAME,
    'mulai' => 'prolog',

    'karakter' => [
        'a' => [
            'nama' => 'Karakter A', 'inisial' => 'A', 'warna' => '#e58aa8', 'rambut' => '#2f2147', 'mata' => '#7b5cff',
            'gaya' => 'panjang', 'posisi' => 'kiri', 'img' => null,
            'deskripsi' => 'Placeholder: tulis deskripsi singkat karakter A.',
        ],
        'b' => [
            'nama' => 'Karakter B', 'inisial' => 'B', 'warna' => '#6fa8e8', 'rambut' => '#6b4a2f', 'mata' => '#2f9e8f',
            'gaya' => 'pendek', 'posisi' => 'kanan', 'img' => null,
            'deskripsi' => 'Placeholder: tulis deskripsi singkat karakter B.',
        ],
        'c' => [
            'nama' => 'Karakter C', 'inisial' => 'C', 'warna' => '#e8b45f', 'rambut' => '#c9d4ee', 'mata' => '#d9607a',
            'gaya' => 'ekor', 'posisi' => 'tengah', 'img' => null,
            'deskripsi' => 'Placeholder: tulis deskripsi singkat karakter C.',
        ],
    ],

    'daftar_bab' => [
        'Prolog'                     => 'prolog',
        'Bab 1 · Ruang Musik'        => 'bab1',
        'Bab 2 · Jalan Pulang'       => 'bab2',
        'Bab 3 · Penentuan Ending'   => 'bab3',
    ],

    'adegan' => [

        /* ---------------- PROLOG ---------------- */
        'prolog' => [
            'bab' => 'Prolog',
            'lanjut' => 'bab1',
            'baris' => [
                ['bg' => 'sekolah-salju', 'teks' => '[PLACEHOLDER] Salju pertama turun sore itu, menutupi halaman sekolah dengan warna putih yang sunyi.'],
                ['teks' => '[PLACEHOLDER] Halo, {nama}. Semua teks ini hanya contoh. Ganti dengan ceritamu di file data/story.php.'],
                ['siapa' => 'a', 'tampil' => ['a' => 'biasa'], 'teks' => '[PLACEHOLDER] Ini contoh dialog Karakter A. Nama pembicara tampil di kotak kecil di atas teks.'],
                ['siapa' => 'a', 'ekspresi' => 'senang', 'teks' => 'Ekspresi bisa diganti: biasa, senang, sedih, kaget, atau malu.'],
            ],
        ],

        /* ---------------- BAB 1 ---------------- */
        'bab1' => [
            'bab' => 'Bab 1 · Ruang Musik',
            'baris' => [
                ['bg' => 'ruang-musik', 'tampil' => ['a' => null], 'teks' => '[PLACEHOLDER] Suara piano samar terdengar dari ruang musik di ujung lorong.'],
                ['siapa' => 'b', 'tampil' => ['b' => 'biasa'], 'teks' => '[PLACEHOLDER] Karakter B menoleh. "Oh, kamu rupanya."'],
                ['siapa' => 'b', 'ekspresi' => 'malu', 'teks' => '[PLACEHOLDER] "Jangan bilang siapa-siapa kalau aku latihan di sini."'],
                ['pilihan' => [
                    ['teks' => 'Janji akan merahasiakannya.',      'afeksi' => ['b' => 8],  'ke' => 'bab1_x'],
                    ['teks' => 'Minta dimainkan satu lagu.',        'afeksi' => ['b' => 4, 'c' => 2], 'flag' => ['minta_lagu' => true], 'ke' => 'bab1_x'],
                    ['teks' => 'Pergi tanpa berkata apa-apa.',      'afeksi' => ['a' => 3],  'ke' => 'bab1_y'],
                ]],
            ],
        ],
        'bab1_x' => [
            'lanjut' => 'bab2',
            'baris' => [
                ['siapa' => 'b', 'ekspresi' => 'senang', 'teks' => '[PLACEHOLDER] Jalur A: Karakter B tersenyum. Teks ini muncul kalau kamu memilih pilihan 1 atau 2.'],
                ['tampil' => ['b' => null], 'teks' => '[PLACEHOLDER] Lagu itu bergema pelan sampai jendela mulai berembun.'],
            ],
        ],
        'bab1_y' => [
            'lanjut' => 'bab2',
            'baris' => [
                ['tampil' => ['b' => null], 'teks' => '[PLACEHOLDER] Jalur B: kamu meninggalkan ruang musik. Di lorong, seseorang sudah menunggu.'],
                ['siapa' => 'a', 'tampil' => ['a' => 'kaget'], 'teks' => '[PLACEHOLDER] "Eh! Sudah lama di situ?"'],
            ],
        ],

        /* ---------------- BAB 2 ---------------- */
        'bab2' => [
            'bab' => 'Bab 2 · Jalan Pulang',
            'baris' => [
                ['bg' => 'jalan-malam', 'tampil' => ['a' => null, 'b' => null], 'teks' => '[PLACEHOLDER] Lampu jalan menyala satu per satu. Napasmu berubah menjadi uap putih.'],
                ['siapa' => 'c', 'tampil' => ['c' => 'senang'], 'teks' => '[PLACEHOLDER] "Pulang bareng? Aku bawa dua payung. Eh, satu saja ternyata."'],
                ['pilihan' => [
                    ['teks' => 'Berbagi payung dengan Karakter C.', 'afeksi' => ['c' => 10], 'ke' => 'bab3'],
                    ['teks' => 'Menolak dengan sopan.',             'afeksi' => ['a' => 5],  'ke' => 'bab3'],
                    ['teks' => 'Ajak Karakter B yang kebetulan lewat.', 'afeksi' => ['b' => 6, 'c' => -2], 'ke' => 'bab3'],
                ]],
            ],
        ],

        /* ---------------- BAB 3 ---------------- */
        'bab3' => [
            'bab' => 'Bab 3 · Penentuan Ending',
            'baris' => [
                ['bg' => 'atap-salju', 'tampil' => ['c' => null], 'teks' => '[PLACEHOLDER] Malam festival. Dari atap, lampu-lampu kota tampak seperti bintang yang jatuh.'],
                ['teks' => '[PLACEHOLDER] Ending ditentukan otomatis dari nilai afeksi tertinggi (lihat halaman Afeksi).'],
                ['cek_afeksi' => ['a' => 'akhir_a', 'b' => 'akhir_b', 'c' => 'akhir_c', 'default' => 'akhir_netral']],
            ],
        ],

        'akhir_a' => ['baris' => [
            ['siapa' => 'a', 'tampil' => ['a' => 'malu'], 'teks' => '[PLACEHOLDER] Teks ending Karakter A.'],
            ['akhir' => 'Ending A (placeholder)'],
        ]],
        'akhir_b' => ['baris' => [
            ['siapa' => 'b', 'tampil' => ['b' => 'senang'], 'teks' => '[PLACEHOLDER] Teks ending Karakter B.'],
            ['akhir' => 'Ending B (placeholder)'],
        ]],
        'akhir_c' => ['baris' => [
            ['siapa' => 'c', 'tampil' => ['c' => 'senang'], 'teks' => '[PLACEHOLDER] Teks ending Karakter C.'],
            ['akhir' => 'Ending C (placeholder)'],
        ]],
        'akhir_netral' => ['baris' => [
            ['bg' => 'hitam', 'teks' => '[PLACEHOLDER] Ending netral: tidak ada yang cukup dekat denganmu.'],
            ['akhir' => 'Ending Netral (placeholder)'],
        ]],
    ],
];
