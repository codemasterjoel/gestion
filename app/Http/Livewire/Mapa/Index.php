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
        // $comunas = DB::table('comunas')
        //     ->select('id', 'nombre', 'parroquia_id')
        //     ->selectRaw('ST_AsGeoJSON(geom) AS geometria')
        //     ->get();

        $comunas = DB::table('comunas')
            ->leftJoin('parroquias', 'comunas.parroquia_id', '=', 'parroquias.id')
            ->select(
                'comunas.id',
                'comunas.nombre',
                'parroquias.nombre as parroquia'
            )
            ->selectRaw('ST_AsGeoJSON(comunas.geom) AS geometria')
            ->get();

        $features = [];

        foreach ($comunas as $comuna) {
            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'id' => $comuna->id,
                    'nombre' => $comuna->nombre,
                    'parroquia' => $comuna->parroquia,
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