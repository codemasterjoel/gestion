<?php

namespace App\Http\Livewire\Mapa;

use Livewire\Component;
use App\Models\Geopunto;
use Illuminate\Support\Facades\DB;


class Index extends Component
{
    public $estadoId, $divmapa = null;
    public array $geoJsonPoligonos = [];
    public array $puntosMapa = [];
    public int $totalPoligonos = 0;
    public int $totalPuntos = 0;

    public function mount(): void
    {
        $this->cargarPoligonos();
    }

    public function cargarCapas(): void
    {
        $this->cargarPoligonos(emitirEvento: false);
        $this->cargarPuntos(emitirEvento: false);

        $this->dispatch(
            'capas-actualizadas',
            poligonos: $this->geoJsonPoligonos,
            puntos: $this->puntosMapa
        );
    }

    public function cargarPoligonos(bool $emitirEvento = true): void
    {
        $comunas = DB::table('comunas')
            ->leftJoin('parroquias', 'comunas.parroquia_id', '=', 'parroquias.id')
            ->whereNotNull('comunas.geom')
            ->select(
                'comunas.id',
                'comunas.nombre',
                'parroquias.nombre as parroquia'
            )
            ->selectRaw('ST_AsGeoJSON(comunas.geom) AS geometria')
            ->get();

        $features = [];

        foreach ($comunas as $comuna) {
            if (empty($comuna->geometria)) {
                continue;
            }

            $features[] = [
                'type' => 'Feature',
                'id' => $comuna->id,
                'properties' => [
                    'id' => $comuna->id,
                    'nombre' => $comuna->nombre,
                    'parroquia' => $comuna->parroquia ?? 'Sin asignar',
                ],
                'geometry' => json_decode(
                    $comuna->geometria,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                ),
            ];
        }

        $this->totalPoligonos = count($features);

        $this->geoJsonPoligonos = [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];

        if ($emitirEvento) {
            $this->dispatch('poligonos-actualizados', geojson: $this->geoJsonPoligonos);
        }
    }

    public function cargarPuntos(bool $emitirEvento = true): void
    {
        $puntos = Geopunto::with(['eje', 'parroquia', 'comuna', 'categoria'])
            ->whereNotNull('latitud')
            ->whereNotNull('longitud')
            ->where('latitud', '<>', '')
            ->where('longitud', '<>', '')
            ->get()
            ->filter(function ($punto) {
                return is_numeric($punto->latitud) && is_numeric($punto->longitud);
            })
            ->map(function ($punto) {
                return [
                    'id' => $punto->id,
                    'nombre' => $punto->nombre ?? 'Sin nombre',
                    'direccion' => $punto->direccion ?? 'No registrada',
                    'descripcion' => $punto->descripcion ?? 'Sin descripción',
                    'latitud' => (float) $punto->latitud,
                    'longitud' => (float) $punto->longitud,
                    'eje' => optional($punto->eje)->nombre ?? 'N/A',
                    'parroquia' => optional($punto->parroquia)->nombre ?? 'N/A',
                    'comuna' => optional($punto->comuna)->nombre ?? 'N/A',
                    'categoria' => optional($punto->categoria)->nombre ?? 'N/A',
                    'created_at' => optional($punto->created_at)->format('Y-m-d H:i:s') ?? 'No registrado',
                    'updated_at' => optional($punto->updated_at)->format('Y-m-d H:i:s') ?? 'No registrado',
                ];
            })
            ->values()
            ->all();

        $this->puntosMapa = $puntos;
        $this->totalPuntos = count($puntos);

        if ($emitirEvento) {
            $this->dispatch('puntos-actualizados', puntos: $this->puntosMapa);
        }
    }

    public function render()
    {
        return view('livewire.mapa.index');
    }
}