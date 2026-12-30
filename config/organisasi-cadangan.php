<?php
/**
 * Data cadangan struktur organisasi (periode 2025/2026).
 *
 * Dipakai tentang.php HANYA bila database tidak bisa diakses, tabel
 * organisasi_* belum dibuat, atau isinya masih kosong, supaya halaman
 * tidak tampil kosong. Sumber utama tetap database: begitu tabel terisi,
 * file ini tidak dipakai lagi dan boleh dihapus.
 * Isinya sama persis dengan seed database/struktur-organisasi.sql.
 */
return [
    [
        'nama' => 'PRESIDIUM', 'deskripsi' => 'Badan Pengurus Harian MADANI', 'tipe' => 'presidium', 'periode' => '2025/2026',
        'pengurus' => [
            ['nama' => 'Syuhada Rantisi', 'nama_tampil' => null, 'jabatan' => 'Ketua Umum', 'tingkat' => 'ketua', 'program_studi' => 'Teknik Informatika', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'SR'],
            ['nama' => 'Hanifah Hamaasatul Adilah', 'nama_tampil' => 'Hanifah Hamaasatul \'Adilah', 'jabatan' => 'Wakil Ketua Umum', 'tingkat' => 'wakil', 'program_studi' => 'Teknik Lingkungan', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'HA'],
            ['nama' => 'M. Hirzan Al Ashri', 'nama_tampil' => null, 'jabatan' => 'Sekretaris 1', 'tingkat' => 'inti', 'program_studi' => 'Perencanaan Wilayah Kota', 'program_studi_tampil' => 'PWK', 'angkatan' => 2022, 'inisial' => 'MH'],
            ['nama' => 'Annisa Widya', 'nama_tampil' => null, 'jabatan' => 'Sekretaris 2', 'tingkat' => 'inti', 'program_studi' => 'Matematika', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'AW'],
            ['nama' => 'Fatan Assyidiqi', 'nama_tampil' => null, 'jabatan' => 'Bendahara 1', 'tingkat' => 'inti', 'program_studi' => 'Teknik Geologi', 'program_studi_tampil' => 'Teknik Geofisika', 'angkatan' => 2022, 'inisial' => 'FA'],
            ['nama' => 'Fayyaza Aqila Syafitri', 'nama_tampil' => 'Fayyaza Aqila', 'jabatan' => 'Bendahara 2', 'tingkat' => 'inti', 'program_studi' => 'Sains Data', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'FS'],
        ],
        'subdivisi' => [
        ],
    ],
    [
        'nama' => 'PSDM', 'deskripsi' => 'Pengembangan Sumber Daya MADANI', 'tipe' => 'divisi', 'periode' => '2025/2026',
        'pengurus' => [
            ['nama' => 'Isnina Aida Bahri', 'nama_tampil' => null, 'jabatan' => 'Kepala Divisi', 'tingkat' => 'kepala', 'program_studi' => 'Teknologi Pangan', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'IA'],
            ['nama' => 'Tria Putriani', 'nama_tampil' => null, 'jabatan' => 'Sekretaris', 'tingkat' => 'inti', 'program_studi' => 'Farmasi', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'TP'],
            ['nama' => 'Ahmad Nasrulloh Syafi MT', 'nama_tampil' => 'Ahmad Nasrulloh', 'jabatan' => 'Bendahara', 'tingkat' => 'inti', 'program_studi' => 'Desain Komunikasi Visual', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'AN'],
        ],
        'subdivisi' => [
            ['nama' => 'KADERISASI', 'ikon' => 'fa-user-graduate', 'pengurus' => [
                ['nama' => 'Achmad Syahdian Harahap', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknik Pertambangan', 'angkatan' => 2022],
                ['nama' => 'Rama Dhani Hairy', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Dewi Lindu', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Risma Widiastuti', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Muhammad Sanjaya Ardy Wibowo', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Halimah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'MENTORING', 'ikon' => 'fa-chalkboard-teacher', 'pengurus' => [
                ['nama' => 'Aisyah Musfirah', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Sains Data', 'angkatan' => 2023],
                ['nama' => 'Azka Tsabita', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Chairunnisa Umpuan Ratu', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Ali Rais Arifin', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'PIM', 'ikon' => 'fa-users', 'pengurus' => [
                ['nama' => 'Putri Azzahra', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknik Biomedis', 'angkatan' => 2022],
                ['nama' => 'Nadia Faraj Alyefaatin Simbolon', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Isa Azzuhrissyam', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Siti Muthia Choiril Anwa', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
        ],
    ],
    [
        'nama' => 'MPS', 'deskripsi' => 'Madani Public Services', 'tipe' => 'divisi', 'periode' => '2025/2026',
        'pengurus' => [
            ['nama' => 'Abdi Romadoni', 'nama_tampil' => null, 'jabatan' => 'Kepala Divisi', 'tingkat' => 'kepala', 'program_studi' => 'Teknik Mesin', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'AR'],
            ['nama' => 'Ajeng Kusuma Dewi', 'nama_tampil' => null, 'jabatan' => 'Sekretaris', 'tingkat' => 'inti', 'program_studi' => 'Matematika', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'AK'],
            ['nama' => 'Muhammad Abdul Hafiz', 'nama_tampil' => null, 'jabatan' => 'Bendahara', 'tingkat' => 'inti', 'program_studi' => 'Teknik Elektro', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'MH'],
        ],
        'subdivisi' => [
            ['nama' => 'INTERNAL', 'ikon' => 'fa-home', 'pengurus' => [
                ['nama' => 'Dinna Fitri Aryanti', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknik Kelautan', 'angkatan' => 2022],
                ['nama' => 'Rayhan Nur Aditya', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Maulladi Apriansyah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'INTRA KAMPUS', 'ikon' => 'fa-university', 'pengurus' => [
                ['nama' => 'Ugi Ardimin Hadi', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknik Kelautan', 'angkatan' => 2022],
                ['nama' => 'Azzam Thoriqul Haq', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Galuh Padma Andini', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Anggun Apriliana', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'EKSTRA KAMPUS', 'ikon' => 'fa-globe', 'pengurus' => [
                ['nama' => 'Ghozy Waliyuddin', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknologi Industri Pertanian', 'angkatan' => 2023],
                ['nama' => 'M Esa Fauzan Akbar', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Ahmad Heri Siswanto', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
        ],
    ],
    [
        'nama' => 'SYIAR', 'deskripsi' => 'Islamic Knowledge & Dakwah Strategis', 'tipe' => 'divisi', 'periode' => '2025/2026',
        'pengurus' => [
            ['nama' => 'Muhammad Kautsar Rahmatullah', 'nama_tampil' => null, 'jabatan' => 'Kepala Divisi', 'tingkat' => 'kepala', 'program_studi' => 'Rekayasan Minyak & Gas', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'MK'],
            ['nama' => 'Naufal Raidy Wahyuda', 'nama_tampil' => 'Naufal Raidy W', 'jabatan' => 'Sekretaris', 'tingkat' => 'inti', 'program_studi' => 'Teknik Elektro', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'NR'],
            ['nama' => 'Afrilia Khairunnisa', 'nama_tampil' => null, 'jabatan' => 'Bendahara', 'tingkat' => 'inti', 'program_studi' => 'Biomedical Engineering', 'program_studi_tampil' => 'Teknik Biomedis', 'angkatan' => 2022, 'inisial' => 'AK'],
        ],
        'subdivisi' => [
            ['nama' => 'ISLAMIC KNOWLEDGE', 'ikon' => 'fa-book-quran', 'pengurus' => [
                ['nama' => 'Delfi Imelia Pitri', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Rekayasan Minyak & Gas', 'angkatan' => 2022],
                ['nama' => 'Dinah Hisanah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Dwi Febriansyah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Ahmad Nurcholis', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'DAKWAH STRATEGIS', 'ikon' => 'fa-bullhorn', 'pengurus' => [
                ['nama' => 'Rahma Ramadhani Herliana', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Rekayasan Minyak & Gas', 'angkatan' => 2022],
                ['nama' => 'Rifda Indah Cahyani', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Nalsa Fathiya Rahman', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Najwa Fitra Hanifah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Muhammad Naufal Alghani', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
        ],
    ],
    [
        'nama' => 'BUMM', 'deskripsi' => 'Badan Usaha Milik MADANI', 'tipe' => 'divisi', 'periode' => '2025/2026',
        'pengurus' => [
            ['nama' => 'Dewi Hotimatur Romdoni', 'nama_tampil' => null, 'jabatan' => 'Kepala Divisi', 'tingkat' => 'kepala', 'program_studi' => 'Fisika', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'DH'],
            ['nama' => 'Ferytha Ocha Dinata Putri', 'nama_tampil' => 'Ferytha Ocha', 'jabatan' => 'Sekretaris', 'tingkat' => 'inti', 'program_studi' => 'Teknik Sipil', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'FO'],
            ['nama' => 'Dio Rizky Pratama', 'nama_tampil' => null, 'jabatan' => 'Bendahara', 'tingkat' => 'inti', 'program_studi' => 'Teknik Fisika', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'DR'],
        ],
        'subdivisi' => [
            ['nama' => 'MADANI STORE', 'ikon' => 'fa-store', 'pengurus' => [
                ['nama' => 'A. Ibnu Hajar', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknologi Industri Pertanian', 'angkatan' => 2023],
                ['nama' => 'Rifdah Dwi Nabillah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Muhammad Luthfi Aziz', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Anjeli Dwi Safitri', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'MADANI FINANCE', 'ikon' => 'fa-chart-line', 'pengurus' => [
                ['nama' => 'Erisa', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknik Geofisika', 'angkatan' => 2022],
                ['nama' => 'Rianda Khoirun Nisa', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Rahmat Arifin Ilham', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Urwah Abdul Manaf Panjaitan', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
        ],
    ],
    [
        'nama' => 'KRAMAD', 'deskripsi' => 'Kreasi Dakwah MADANI', 'tipe' => 'divisi', 'periode' => '2025/2026',
        'pengurus' => [
            ['nama' => 'Deffa Nurmalasari', 'nama_tampil' => null, 'jabatan' => 'Kepala Divisi', 'tingkat' => 'kepala', 'program_studi' => 'Desain Komunikasi Visual', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'DN'],
            ['nama' => 'Ayu Jannati Ali Putri', 'nama_tampil' => null, 'jabatan' => 'Sekretaris', 'tingkat' => 'inti', 'program_studi' => 'Teknik Informatika', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'AJ'],
            ['nama' => 'Hizba Jaisy Muhammad', 'nama_tampil' => null, 'jabatan' => 'Bendahara', 'tingkat' => 'inti', 'program_studi' => 'Teknik Informatika', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'HZ'],
        ],
        'subdivisi' => [
            ['nama' => 'WEBSITE', 'ikon' => 'fa-laptop-code', 'pengurus' => [
                ['nama' => 'Aditya Wahyu Suhendar', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknik Informatika', 'angkatan' => 2022],
                ['nama' => 'Sabda Arif', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Alvin Saputra', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'DESAIN', 'ikon' => 'fa-palette', 'pengurus' => [
                ['nama' => 'Nabilah Shafa Marsa', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Desain Komunikasi Visual', 'angkatan' => 2022],
                ['nama' => 'Nur Azizah Syahratul Jannah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Nia Amelia', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Yulia Safari', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'VIDEOGRAFI', 'ikon' => 'fa-video', 'pengurus' => [
                ['nama' => 'Rahmat Sidiq', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Teknologi Pangan', 'angkatan' => 2022],
                ['nama' => 'Hafizh Nabil Izzudin', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Marhayani', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Siti Khoirun Ni\'mah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
        ],
    ],
    [
        'nama' => 'AZZAHRA', 'deskripsi' => 'Divisi Kemuslimahan', 'tipe' => 'divisi', 'periode' => '2025/2026',
        'pengurus' => [
            ['nama' => 'Cindi Dara Mardika', 'nama_tampil' => null, 'jabatan' => 'Kepala Divisi', 'tingkat' => 'kepala', 'program_studi' => 'Kimia', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'CD'],
            ['nama' => 'Henni Lestari', 'nama_tampil' => null, 'jabatan' => 'Sekretaris', 'tingkat' => 'inti', 'program_studi' => 'Biologi', 'program_studi_tampil' => null, 'angkatan' => 2022, 'inisial' => 'HL'],
            ['nama' => 'Sela Fathimatuz Zahra', 'nama_tampil' => null, 'jabatan' => 'Bendahara', 'tingkat' => 'inti', 'program_studi' => 'Farmasi', 'program_studi_tampil' => null, 'angkatan' => 2023, 'inisial' => 'SF'],
        ],
        'subdivisi' => [
            ['nama' => 'KEKELUARGAAN', 'ikon' => 'fa-female', 'pengurus' => [
                ['nama' => 'Fardita Ode Josan', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Farmasi', 'angkatan' => 2022],
                ['nama' => 'Fatima Nayya Eldaini', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Alya Novita Sari', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Siti Nurqaidah', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
            ['nama' => 'MEDIA', 'ikon' => 'fa-broadcast-tower', 'pengurus' => [
                ['nama' => 'Siti Nur Fadillah', 'jabatan' => 'Koordinator', 'tingkat' => 'koordinator', 'program_studi' => 'Farmasi', 'angkatan' => 2022],
                ['nama' => 'Lutfiya Marsha Hudayani', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
                ['nama' => 'Lilis Ariska', 'jabatan' => 'Anggota', 'tingkat' => 'anggota'],
            ]],
        ],
    ],
];
