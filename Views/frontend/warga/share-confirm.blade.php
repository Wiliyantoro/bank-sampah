{{-- File ini bagian dari OpenSID - Modul Bank Sampah --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>{{ setting('bank_sampah_nama', 'Bank Sampah') }} - Konfirmasi Tautan</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f0f2f5; color: #243342; font-family: Arial, sans-serif; }
        main { max-width: 460px; margin: 8vh auto; padding: 24px; background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0, 0, 0, .1); }
        h1 { margin-top: 0; font-size: 22px; }
        p { line-height: 1.55; }
        .alert { padding: 12px; margin-bottom: 16px; border-radius: 6px; background: #f8d7da; color: #721c24; }
        button { width: 100%; padding: 12px; border: 0; border-radius: 7px; background: #198754; color: #fff; font-size: 16px; cursor: pointer; }
        .note { color: #66717d; font-size: 13px; }
    </style>
</head>
<body>
    <main>
        <h1>{{ setting('bank_sampah_nama', 'Bank Sampah Desa') }}</h1>
        <h2>Konfirmasi akses nasabah</h2>

        @if($error)
            <div class="alert" role="alert">{{ $error }}</div>
        @elseif($token)
            <p>Tekan tombol di bawah untuk membuka dashboard nasabah. Tautan hanya bisa digunakan sekali dan sesi akan berakhir setelah 30 menit tidak aktif.</p>
            {!! form_open(url('bank-sampah/warga/share')) !!}
                <input type="hidden" name="token" value="{{ $token }}">
                <button type="submit">Buka dashboard nasabah</button>
            {!! form_close() !!}
            <p class="note">Halaman ini tidak mengaktifkan tautan sampai tombol ditekan.</p>
        @else
            <p>Tidak ada tindakan yang dapat dilakukan dari halaman ini.</p>
        @endif
    </main>
</body>
</html>
