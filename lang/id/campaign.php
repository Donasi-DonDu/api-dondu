<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Campaign Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during campaign operations for
    | various messages that we need to display to the user. You are free to
    | modify these language lines according to your application's requirements.
    |
    */

    // General messages
    'not_found' => 'Campaign tidak ditemukan.',
    'unauthorized' => 'Anda tidak memiliki akses ke campaign ini.',
    'created' => 'Campaign berhasil dibuat.',
    'create_failed' => 'Gagal membuat campaign.',
    'updated' => 'Campaign berhasil diperbarui.',
    'update_failed' => 'Gagal memperbarui campaign.',
    'deleted' => 'Campaign berhasil dihapus.',
    'delete_failed' => 'Gagal menghapus campaign.',
    'list_success' => 'Daftar campaign berhasil diambil.',
    'list_failed' => 'Gagal mengambil daftar campaign.',
    'detail_success' => 'Detail campaign berhasil diambil.',
    'detail_failed' => 'Gagal mengambil detail campaign.',
    'submitted' => 'Campaign berhasil dikirim dan sedang ditinjau Admin.',
    'submit_failed' => 'Gagal mengirim campaign untuk ditinjau.',
    'not_submittable' => 'Campaign belum dapat dikirim untuk ditinjau.',
    'not_pending' => 'Campaign tidak sedang menunggu verifikasi.',
    'pending_list_retrieved' => 'Daftar campaign yang menunggu verifikasi berhasil diambil.',
    'aktif' => 'Campaign berhasil disetujui dan dipublikasikan.',
    'ditolak' => 'Campaign berhasil ditolak.',
    'perlu_perbaikan' => 'Campaign dikembalikan untuk diperbaiki.',
    'review_failed' => 'Gagal memproses verifikasi campaign.',
    'admin_notes_max' => 'Catatan Admin maksimal 1000 karakter.',

    // Validation messages
    'category_id_required' => 'Kategori campaign wajib dipilih.',
    'category_not_found' => 'Kategori campaign tidak ditemukan.',
    'title_required' => 'Judul campaign wajib diisi.',
    'title_max' => 'Judul campaign maksimal 200 karakter.',
    'description_required' => 'Deskripsi campaign wajib diisi.',
    'poster_url_invalid' => 'URL poster tidak valid.',
    'poster_url_max' => 'URL poster maksimal 500 karakter.',
    'donation_type_required' => 'Tipe donasi wajib dipilih.',
    'donation_type_invalid' => 'Tipe donasi tidak valid. Pilih: uang, barang, atau keduanya.',
    'target_amount_required' => 'Target donasi wajib diisi.',
    'target_amount_numeric' => 'Target donasi harus berupa angka.',
    'target_amount_min' => 'Target donasi minimal 0.',
    'start_date_required' => 'Tanggal mulai wajib diisi.',
    'start_date_invalid' => 'Format tanggal mulai tidak valid.',
    'start_date_future' => 'Tanggal mulai tidak boleh di masa lalu.',
    'end_date_required' => 'Tanggal selesai wajib diisi.',
    'end_date_invalid' => 'Format tanggal selesai tidak valid.',
    'end_date_after_start' => 'Tanggal selesai harus setelah tanggal mulai.',
    'status_invalid' => 'Status tidak valid. Pilih: draft, menunggu_verifikasi, aktif, selesai, atau ditolak.',
];
