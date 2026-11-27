<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VehicleRequest;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    private const SORTABLE = ['brand', 'model', 'license_plate', 'status', 'created_at'];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $sort = in_array($request->input('sort'), self::SORTABLE, true) ? $request->input('sort') : 'brand';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';

        $vehicles = Vehicle::query()
            ->withLiveFlags()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($w) => $w->where('brand', 'like', $term)->orWhere('model', 'like', $term)->orWhere('license_plate', 'like', $term));
            })
            ->when($request->filled('status') && VehicleStatus::tryFrom($request->string('status')->toString()), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderBy($sort, $dir)
            ->paginate(15)
            ->withQueryString();

        return view('admin.vehicles.index', ['vehicles' => $vehicles, 'statuses' => VehicleStatus::options()]);
    }

    public function create(): View
    {
        return view('admin.vehicles.form', ['vehicle' => new Vehicle(['status' => 'available']), 'statuses' => VehicleStatus::options()]);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        $vehicle = new Vehicle($request->validated());
        $vehicle->save();

        $this->audit->log('vehicle.created', $vehicle, null, $vehicle->only(['brand', 'model', 'license_plate', 'status']));

        return redirect()->route('admin.vehicles.index')->with('success', "Kendaraan {$vehicle->display_name} berhasil ditambahkan.");
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('admin.vehicles.form', ['vehicle' => $vehicle, 'statuses' => VehicleStatus::options()]);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $fields = ['brand', 'model', 'license_plate', 'year', 'color', 'seats', 'fuel_type', 'description', 'status'];
        $old = $vehicle->only($fields);
        $vehicle->fill($request->validated())->save();

        // Perubahan nomor polisi/merek hanya berlaku untuk pesanan baru; pesanan lama menyimpan salinan identitas.
        $this->audit->log('vehicle.updated', $vehicle, $old, $vehicle->only($fields));

        return redirect()->route('admin.vehicles.index')->with('success', 'Data kendaraan berhasil diperbarui.');
    }

    /** Aktifkan / nonaktifkan kendaraan (tidak ada penghapusan agar riwayat tetap utuh). */
    public function toggle(Vehicle $vehicle): RedirectResponse
    {
        $old = $vehicle->status;
        $vehicle->status = $old === VehicleStatus::Inactive ? VehicleStatus::Available : VehicleStatus::Inactive;
        $vehicle->save();

        $this->audit->log('vehicle.updated', $vehicle, ['status' => $old->value], ['status' => $vehicle->status->value]);

        return back()->with('success', $vehicle->status === VehicleStatus::Inactive ? 'Kendaraan dinonaktifkan.' : 'Kendaraan diaktifkan kembali.');
    }
}
