<?php

namespace App\Http\Livewire\Mapa;

use Livewire\Component;
use App\Models\Geopunto;
use Illuminate\Support\Facades\DB;


class Index extends Component
{
    public $estadoId, $divmapa = null;
    public array $geoJsonPoligonos = [];

    public function mount(): void
    {
        $this->cargarPoligonos();
    }

    public function render()
    {
        //$this->nbcs = NBC::where('latitud', "<>", "")->get();
        $geopuntos = Geopunto::where('latitud', "<>", "")->get();

        return view('livewire.mapa.index', [
            'geopuntos' => $geopuntos,
        ]);
    }

    public function cargarPoligonos(): void
    {
        $comunas = DB::table('comunas')
            ->select('id', 'nombre')
            ->selectRaw('ST_AsGeoJSON(geom) AS geometria')
            ->get();

        $features = [];

        foreach ($comunas as $comuna) {
            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'id' => $comuna->id,
                    'nombre' => $comuna->nombre,
                ],
                'geometry' => json_decode(
                    $comuna->geometria,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                ),
            ];
        }

        $this->geoJsonPoligonos = [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];

        $this->dispatch(
            'poligonos-actualizados',
            geojson: $this->geoJsonPoligonos
        );
    }
}