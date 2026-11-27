<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use App\Services\ReportService;
use App\Services\XlsxExporter;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        // Halaman tampilan memaafkan filter tidak valid (mis. rentang tanggal terbalik): tampilkan pesan, bukan memutar ulang.
        $filters = $this->filters($request, strict: false);
        $type = $filters['type'];

        return view('admin.reports.index', [
            'filters' => $filters,
            'types' => ReportService::TYPES,
            'headings' => $this->reports->headings($type),
            'rows' => $this->reports->paginate($filters, 20),
            'statuses' => BookingStatus::options(),
            'vehicles' => Vehicle::orderBy('brand')->orderBy('model')->get(),
            'users' => User::technicians()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Ekspor ke berkas Excel (.xlsx) asli. */
    public function export(Request $request, XlsxExporter $xlsx, AuditLogger $audit): BinaryFileResponse
    {
        // Pembuat berkas .xlsx memerlukan ekstensi PHP "zip". Tanpa itu, beri petunjuk yang jelas, bukan error teknis.
        abort_unless(
            class_exists(\ZipArchive::class),
            503,
            'Ekspor Excel belum bisa dipakai karena ekstensi PHP "zip" belum aktif di server. Aktifkan ekstensi zip pada php.ini (di Laragon: Menu → PHP → Ekstensi → zip), mulai ulang server, lalu coba lagi.'
        );

        $filters = $this->filters($request);
        $type = $filters['type'];
        $filename = 'asdrive-laporan-'.$type.'-'.now()->format('Ymd-His').'.xlsx';
        $tmp = tempnam(sys_get_temp_dir(), 'adi-xlsx-');

        $meta = [
            'Laporan' => ReportService::TYPES[$type],
            'Dibuat pada' => now()->format('d/m/Y H:i').' WIB',
            'Dibuat oleh' => $request->user()->name,
            'Periode' => ($filters['date_from'] ?? 'awal').' s/d '.($filters['date_to'] ?? 'sekarang'),
            'Status' => ! empty($filters['status']) ? (BookingStatus::tryFrom($filters['status'])?->label() ?? '-') : 'Semua',
        ];

        $count = $xlsx->write($tmp, ReportService::TYPES[$type], $this->reports->headings($type), $this->reports->export($filters), $meta);
        $audit->log('report.exported', null, null, ['type' => $type, 'rows' => $count, 'filters' => array_filter($filters)]);

        return response()->download($tmp, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request, bool $strict = true): array
    {
        $rules = [
            'type' => ['nullable', 'string'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'vehicle_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
        ];
        $messages = [
            'date_from.date' => 'Tanggal awal tidak valid.',
            'date_to.date' => 'Tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'vehicle_id.integer' => 'Kendaraan tidak valid.',
            'user_id.integer' => 'Karyawan tidak valid.',
        ];

        if ($strict) {
            $data = $request->validate($rules, $messages);
        } else {
            $v = validator($request->only(array_keys($rules)), $rules, $messages);
            $data = $v->valid();
            if ($v->fails()) {
                foreach (array_keys($v->errors()->messages()) as $bad) {
                    unset($data[$bad]);
                }
                session()->now('error', $v->errors()->first().' Filter tersebut diabaikan.');
            }
        }

        $data['type'] = $this->reports->normalizeType($data['type'] ?? null);

        return $data;
    }
}
