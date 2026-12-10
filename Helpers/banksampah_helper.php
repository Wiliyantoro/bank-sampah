<?php

/*
 *
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 *
 */

/*
 * CATATAN PENTING:
 * Jangan pernah mendefinisikan ulang helper global OpenSID seperti ci_route(),
 * site_url(), dsb. Helper modul ini dimuat lebih awal dari helper inti (donjo-app/helpers)
 * pada versi tertentu, sehingga bila mendefinisikan ulang ci_route(), seluruh halaman
 * inti OpenSID yang memanggil ci_route('controller.method') akan menghasilkan URL
 * bertitik (mis. surat_master.datatables) yang tidak dikenali router -> 404 ->
 * DataTables "Ajax error". Gunakan url()/route() milik Laravel di view modul.
 */

if (! function_exists('bank_sampah_format_rupiah')) {
    /**
     * Format angka ke Rupiah
     */
    function bank_sampah_format_rupiah($angka): string
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

if (! function_exists('bank_sampah_format_berat')) {
    /**
     * Format berat dengan satuan
     */
    function bank_sampah_format_berat($berat, $satuan = 'kg'): string
    {
        return number_format($berat, 2, ',', '.') . ' ' . $satuan;
    }
}

if (! function_exists('bank_sampah_safe_like')) {
    /**
     * Escape wildcard SQL untuk dipakai di klausa LIKE '%...%'.
     *
     * Tanpa ini input "%../_../\" dari user berperan sebagai wildcard bebas
     * dan backslash dapat merusak pola pencarian. Helper ini wajib ada —
     * fungsi yang hilang akan menyebabkan fatal error 500 di semua
     * halaman list dengan parameter cari.
     */
    function bank_sampah_safe_like(string $value): string
    {
        return addcslashes($value, "%_\\");
    }
}

if (! function_exists('bank_sampah_sanitize_csv_field')) {
    /**
     * Sanitasi sel CSV: cegah formula injection (OWASP WSTG).
     * Sel berawalan =, +, -, @, tab dieksekusi sebagai rumus di
     * Excel/LibreOffice — diberi prefix petik tunggal (OWASP WSTG).
     * Line-break dibuang agar baris CSV utuh.
     */
    function bank_sampah_sanitize_csv_field(?string $value): string
    {
        $value = (string) $value;
        $value = str_replace(["\r", "\n"], ' ', $value);

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}

if (! function_exists('bank_sampah_tipe_transaksi_label')) {
    /**
     * Label tipe transaksi
     */
    function bank_sampah_tipe_transaksi_label($tipe): string
    {
        $value = $tipe instanceof \Modules\BankSampah\Enums\TipeTransaksiEnum ? $tipe->value : (string) $tipe;

        return match ($value) {
            'setor' => '<span class="label label-success">SETOR</span>',
            'tarik' => '<span class="label label-danger">TARIK</span>',
            default => '<span class="label label-default">' . strtoupper($value) . '</span>',
        };
    }
}

if (! function_exists('bank_sampah_status_aktif_label')) {
    /**
     * Label status aktif
     */
    function bank_sampah_status_aktif_label($aktif): string
    {
        return $aktif
            ? '<span class="label label-success">Aktif</span>'
            : '<span class="label label-danger">Nonaktif</span>';
    }
}

if (! function_exists('bank_sampah_hari_indonesia')) {
    /**
     * Nama hari bahasa Indonesia untuk judul laporan cetak.
     * Delegasi ke helper inti hari() (date('l') inti tidak berlokalisasi).
     *
     * @param string $tanggal Format Y-m-d
     */
    function bank_sampah_hari_indonesia(string $tanggal): string
    {
        return hari($tanggal);
    }
}

if (! function_exists('bank_sampah_bulan_indonesia')) {
    /**
     * Nama bulan bahasa Indonesia untuk judul laporan cetak.
     * Delegasi ke helper inti getBulan().
     */
    function bank_sampah_bulan_indonesia(int $bulan): string
    {
        return getBulan($bulan);
    }
}

if (! function_exists('bank_sampah_request')) {
    /**
     * Buat FormRequest dari request saat ini, validasi, lalu kembalikan
     * dengan validator terpasang sehingga `validated()` berfungsi.
     *
     * Pola createFrom() manual diperlukan karena router hybrid inti
     * (Luthier/CI3) tidak melakukan dependency injection FormRequest ke
     * argumen method controller. Macro `validate()` bawaan inti TIDAK
     * mengisi instance validator — `validated()` tanpa helper ini melempar
     * "call to a member function on null".
     *
     * @template TRequest of \Illuminate\Foundation\Http\FormRequest
     *
     * @param  class-string<TRequest>  $requestClass
     * @param  string  $rulesMethod  method rules ('rules' atau 'updateRules')
     * @param  array  $rulesArgs  argumen method rules, mis. [$id] utk unique-per-row
     * @return TRequest
     */
    function bank_sampah_request(string $requestClass, string $rulesMethod = 'rules', array $rulesArgs = []): \Illuminate\Foundation\Http\FormRequest
    {
        /** @var \Illuminate\Foundation\Http\FormRequest $req */
        $req = $requestClass::createFrom(request());

        $validator = \Illuminate\Support\Facades\Validator::make(
            $req->all(),
            $req->{$rulesMethod}(...$rulesArgs),
            $req->messages()
        );
        $validator->validate();
        $req->setValidator($validator);

        return $req;
    }
}

if (! function_exists('bank_sampah_aksi_button')) {
    /**
     * Tombol aksi DataTables standar — partial HTML bersama antar
     * controller (issue #107 butir 5: "HTML aksi ke partial").
     */
    function bank_sampah_aksi_button(string $url, string $icon, string $title, string $class = 'btn-default'): string
    {
        // Spasi ekor: pemisah visual antar tombol dalam sel DataTables
        // (inline-block — spasi ekstra tidak berpengaruh secara layout).
        return '<a href="' . e($url) . '" class="btn ' . $class . ' btn-sm" title="' . e($title) . '">'
            . '<i class="' . $icon . '"></i></a> ';
    }
}

if (! function_exists('bank_sampah_aksi_hapus')) {
    /**
     * Tombol hapus → modal konfirmasi INTI (#confirm-delete, komponen
     * App\View\Components\HapusButton + konfirmasi_hapus). Markup di bawah
     * identik dengan varian confirmDelete komponen (method POST).
     *
     * View pemakai WAJIB @include('admin.layouts.components.konfirmasi_hapus')
     * di section content. CSRF: form POST same-origin dari halaman admin
     * lolos verifikasi origin Laravel (PreventRequestForgery::hasValidOrigin).
     */
    function bank_sampah_aksi_hapus(string $url, string $judul = 'Hapus'): string
    {
        return '<a href="#" data-href="' . e($url) . '" data-method="POST"'
            . ' class="btn bg-maroon btn-sm" title="' . e($judul . ' Data') . '"'
            . ' data-toggle="modal" data-target="#confirm-delete">'
            . '<i class="fa fa-trash-o"></i></a>';
    }
}
