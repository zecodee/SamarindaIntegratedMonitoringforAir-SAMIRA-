<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    /**
     * Daftar lokasi pengujian beserta jumlah perangkatnya.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $locations = Location::withCount('devices')
            ->with('devices:location_id,device_code,device_name')
            ->orderBy('location_name');

        if ($search !== '') {
            $locations->where(function ($query) use ($search) {
                $query
                    ->where('location_name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        return view('admin.locations.index', [
            'locations' => $locations->paginate(12)->withQueryString(),
            'filters' => ['q' => $search],
        ]);
    }

    /**
     * Formulir lokasi baru.
     */
    public function create(): View
    {
        return view('admin.locations.form', [
            'location' => null,
            'gmapsKey' => (string) \App\Models\Setting::get('google_maps_api_key', ''),
        ]);
    }

    /**
     * Simpan lokasi pengujian.
     */
    public function store(LocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());

        return redirect()
            ->route('admin.locations.index')
            ->withFlashSuccess("Lokasi \"{$location->location_name}\" berhasil ditambahkan.");
    }

    /**
     * Formulir ubah lokasi.
     */
    public function edit(Location $location): View
    {
        return view('admin.locations.form', [
            'location' => $location->loadCount('devices'),
            'gmapsKey' => (string) \App\Models\Setting::get('google_maps_api_key', ''),
        ]);
    }

    /**
     * Perbarui lokasi.
     */
    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());

        return redirect()
            ->route('admin.locations.index')
            ->withFlashSuccess("Lokasi \"{$location->location_name}\" berhasil diperbarui.");
    }

    /**
     * Hapus lokasi (ditolak bila masih menampung perangkat).
     */
    public function destroy(Location $location): RedirectResponse
    {
        if ($location->devices()->exists()) {
            $count = $location->devices()->count();

            return back()->withFlashError(
                "Lokasi \"{$location->location_name}\" masih menampung {$count} perangkat. Pindahkan atau hapus perangkatnya terlebih dahulu."
            );
        }

        $name = $location->location_name;
        $location->delete();

        return redirect()
            ->route('admin.locations.index')
            ->withFlashSuccess("Lokasi \"{$name}\" berhasil dihapus.");
    }
}
