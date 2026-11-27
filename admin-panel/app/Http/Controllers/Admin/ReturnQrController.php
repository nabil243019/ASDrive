<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * QR pengembalian untuk dicetak dan ditempel di pos satpam. Peminjam wajib memindainya saat
 * mengembalikan kendaraan (bukti kendaraan benar-benar sudah kembali di kantor).
 */
class ReturnQrController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function show(): View
    {
        return view('admin.return-qr.show', [
            'payload' => 'ASDRIVE-KEMBALI:'.Settings::returnQrToken(),
            'office' => Settings::office(),
        ]);
    }

    public function regenerate(): RedirectResponse
    {
        Settings::regenerateReturnQrToken();
        $this->audit->log('settings.qr_regenerated');

        return redirect()->route('admin.return-qr.show')->with('success', 'Kode QR baru dibuat. Cetak ulang dan ganti QR lama di pos satpam; QR lama tidak berlaku lagi.');
    }
}
