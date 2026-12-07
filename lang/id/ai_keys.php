<?php

declare(strict_types=1);

return [
    'page_title' => 'AI',
    'description' => 'Pakai kunci AI sendiri untuk AI di aplikasi.',
    'your_provider' => 'penyedia AI kamu',
    'intro' => [
        'title' => 'Pakai kunci AI milikmu',
        'body' => 'AI di aplikasi (bantuan menulis, teks alternatif, ide, draf Brand Brain, dan Remix) berjalan dengan kuncimu. Kamu membayar langsung ke penyedia; PostSensei tidak menambahkan biaya.',
        'self_hosted' => 'Tanpa kunci, kunci AI instalasi ini yang dipakai.',
        'mcp' => 'Lebih suka langganan Claude atau ChatGPT? Hubungkan lewat MCP.',
        'mcp_link' => 'Atur MCP',
        'member' => 'Hanya admin workspace yang bisa mengubah kunci AI.',
    ],
    'provider' => [
        'add' => 'Tambah kunci',
        'replace' => 'Ganti kunci',
        'remove' => 'Hapus',
        'activate' => 'Pakai untuk AI',
        'get_key' => 'Dapatkan kunci',
        'model' => 'Model',
        'not_added' => 'Belum ada kunci',
        'last_used' => 'Terakhir dipakai :time',
        'never_used' => 'Belum dipakai',
    ],
    'status' => [
        'active' => 'Dipakai',
        'working' => 'Berfungsi',
        'rejected' => 'Ditolak',
        'out_of_credits' => 'Saldo habis',
    ],
    'status_help' => [
        'rejected' => ':provider menolak kunci ini. Ganti kuncinya untuk memakai AI lagi.',
        'out_of_credits' => 'Saldo kunci ini habis. Isi saldo di :provider; AI akan memakainya lagi pada percobaan berikutnya.',
    ],
    'add_dialog' => [
        'title' => 'Tambah kunci :provider',
        'description' => 'PostSensei memeriksa kunci ke :provider sebelum menyimpannya. Kunci disimpan terenkripsi dan hanya dikirim ke :provider.',
        'label' => 'Kunci API',
        'placeholder' => 'Tempel kunci API :provider',
        'get_key' => 'Dapatkan kunci dari :provider',
        'submit' => 'Periksa & simpan',
    ],
    'remove_dialog' => [
        'title' => 'Hapus kunci :provider?',
        'description' => 'AI di aplikasi tidak akan memakai kunci ini lagi.',
        'description_active' => 'AI di aplikasi berhenti sampai kunci lain dipakai.',
        'confirm' => 'Hapus kunci',
    ],
    'check' => [
        'missing' => 'Tambahkan kunci dulu.',
        'rejected' => ':provider menolak kunci ini. Pastikan kamu menyalin seluruhnya, lalu coba lagi.',
        'out_of_credits' => 'Saldo kunci :provider ini habis. Isi saldo di :provider, lalu coba lagi.',
        'rate_limited' => ':provider sedang membatasi permintaan. Coba lagi dalam semenit.',
        'model_unavailable' => 'Kunci :provider ini tidak bisa memakai model teks apa pun.',
        'unavailable' => 'Tidak bisa menghubungi :provider. Coba lagi sebentar lagi.',
    ],
    'errors' => [
        'key_spaces' => 'Tempel kunci tanpa spasi.',
    ],
    'flash' => [
        'saved' => 'Kunci :provider disimpan.',
        'updated' => 'Pengaturan AI disimpan.',
        'deleted' => 'Kunci :provider dihapus.',
    ],
    'problems' => [
        'missing' => [
            'title' => 'Kamu belum menambahkan kunci AI',
            'body' => 'Untuk memakai AI di sini, tambahkan kunci OpenAI, Anthropic, Gemini, atau OpenRouter. Atau menulis dengan Claude atau ChatGPT lewat MCP, dengan langgananmu sendiri.',
            'member_body' => 'Untuk memakai AI di sini, admin workspace perlu menambahkan kunci di Pengaturan > AI. Kamu tetap bisa menulis dengan Claude atau ChatGPT lewat MCP.',
        ],
        'rejected' => [
            'title' => ':provider menolak kunci AI workspace ini',
            'body' => 'Untuk memakai AI lagi, ganti kuncinya dengan kunci yang berfungsi dari :provider.',
            'member_body' => 'Untuk memakai AI lagi, admin workspace perlu mengganti kunci di Pengaturan > AI.',
        ],
        'out_of_credits' => [
            'title' => 'Saldo kunci :provider kamu habis',
            'body' => 'Untuk memakai AI lagi, isi saldo akun :provider atau beralih ke kunci lain.',
            'member_body' => 'Untuk memakai AI lagi, admin workspace perlu mengisi saldo di :provider atau mengganti kunci di Pengaturan > AI.',
        ],
        'rate_limited' => [
            'title' => ':provider membatasi permintaan kuncimu',
            'body' => 'Tunggu semenit, lalu coba lagi. Kalau terus terjadi, naikkan batasmu di :provider.',
            'member_body' => 'Tunggu semenit, lalu coba lagi.',
        ],
        'model_unavailable' => [
            'title' => 'Kunci :provider kamu tidak bisa memakai model yang dipilih',
            'body' => 'Untuk memakai AI lagi, pilih model lain untuk kunci ini.',
            'member_body' => 'Untuk memakai AI lagi, admin workspace perlu memilih model lain di Pengaturan > AI.',
        ],
        'unavailable' => [
            'title' => 'Tidak bisa menghubungi :provider',
            'body' => 'Coba lagi sebentar lagi.',
            'member_body' => 'Coba lagi sebentar lagi.',
        ],
    ],
    'actions' => [
        'add_key' => 'Tambah kunci AI',
        'replace_key' => 'Ganti kunci',
        'open_settings' => 'Pengaturan AI',
        'choose_model' => 'Pilih model',
        'use_mcp' => 'Pakai Claude atau ChatGPT',
        'not_now' => 'Nanti saja',
        'ok' => 'OK',
    ],
];
