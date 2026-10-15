<?php

namespace Meliconnect\Meliconnect\Core\Services\SizeChartSources;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Tabla de referencia de medidas del cuerpo (cm) por género y talle.
 *
 * Mercado Libre exige medidas del cuerpo (ej: contorno de pecho) en la guía
 * de talles de muchas categorías y las tiendas suelen tener solo medidas de
 * la prenda. Esta tabla completa lo que falta. Trae valores típicos y se
 * edita en Ajustes > Guía de talles.
 */
class BodyReferenceSource
{
    const OPTION_ENABLED = 'meliconnect_size_chart_use_body_reference';
    const OPTION_TABLE   = 'meliconnect_size_chart_body_reference';

    const MEASURES = [
        'CHEST_CIRCUMFERENCE',
        'WAIST_CIRCUMFERENCE',
        'HIP_CIRCUMFERENCE',
    ];

    const SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

    const GENDERS = ['women', 'men'];

    /**
     * [género][talle][medida] = [desde, hasta]
     */
    public static function getDefaultTable(): array
    {
        return [
            'women' => [
                'XS'   => ['CHEST_CIRCUMFERENCE' => [78, 82],   'WAIST_CIRCUMFERENCE' => [60, 64],  'HIP_CIRCUMFERENCE' => [86, 90]],
                'S'    => ['CHEST_CIRCUMFERENCE' => [82, 86],   'WAIST_CIRCUMFERENCE' => [64, 68],  'HIP_CIRCUMFERENCE' => [90, 94]],
                'M'    => ['CHEST_CIRCUMFERENCE' => [86, 90],   'WAIST_CIRCUMFERENCE' => [68, 72],  'HIP_CIRCUMFERENCE' => [94, 98]],
                'L'    => ['CHEST_CIRCUMFERENCE' => [90, 96],   'WAIST_CIRCUMFERENCE' => [72, 78],  'HIP_CIRCUMFERENCE' => [98, 104]],
                'XL'   => ['CHEST_CIRCUMFERENCE' => [96, 102],  'WAIST_CIRCUMFERENCE' => [78, 84],  'HIP_CIRCUMFERENCE' => [104, 110]],
                'XXL'  => ['CHEST_CIRCUMFERENCE' => [102, 108], 'WAIST_CIRCUMFERENCE' => [84, 90],  'HIP_CIRCUMFERENCE' => [110, 116]],
                'XXXL' => ['CHEST_CIRCUMFERENCE' => [108, 114], 'WAIST_CIRCUMFERENCE' => [90, 96],  'HIP_CIRCUMFERENCE' => [116, 122]],
            ],
            'men' => [
                'XS'   => ['CHEST_CIRCUMFERENCE' => [82, 86],   'WAIST_CIRCUMFERENCE' => [68, 72],  'HIP_CIRCUMFERENCE' => [84, 88]],
                'S'    => ['CHEST_CIRCUMFERENCE' => [86, 92],   'WAIST_CIRCUMFERENCE' => [72, 78],  'HIP_CIRCUMFERENCE' => [88, 94]],
                'M'    => ['CHEST_CIRCUMFERENCE' => [92, 98],   'WAIST_CIRCUMFERENCE' => [78, 84],  'HIP_CIRCUMFERENCE' => [94, 100]],
                'L'    => ['CHEST_CIRCUMFERENCE' => [98, 104],  'WAIST_CIRCUMFERENCE' => [84, 90],  'HIP_CIRCUMFERENCE' => [100, 106]],
                'XL'   => ['CHEST_CIRCUMFERENCE' => [104, 110], 'WAIST_CIRCUMFERENCE' => [90, 96],  'HIP_CIRCUMFERENCE' => [106, 112]],
                'XXL'  => ['CHEST_CIRCUMFERENCE' => [110, 116], 'WAIST_CIRCUMFERENCE' => [96, 102], 'HIP_CIRCUMFERENCE' => [112, 118]],
                'XXXL' => ['CHEST_CIRCUMFERENCE' => [116, 122], 'WAIST_CIRCUMFERENCE' => [102, 108], 'HIP_CIRCUMFERENCE' => [118, 124]],
            ],
        ];
    }

    public static function isEnabled(): bool
    {
        return get_option(self::OPTION_ENABLED, 'true') === 'true';
    }

    /**
     * Tabla vigente: la guardada en ajustes, completando con los valores por
     * defecto lo que no se haya cargado.
     */
    public static function getTable(): array
    {
        $table = self::getDefaultTable();
        $saved = get_option(self::OPTION_TABLE, []);

        if (!is_array($saved)) {
            return $table;
        }

        foreach (self::GENDERS as $gender) {
            foreach (self::SIZES as $size) {
                foreach (self::MEASURES as $measure) {

                    $range = $saved[$gender][$size][$measure] ?? null;

                    if (is_array($range) && count($range) === 2) {
                        $table[$gender][$size][$measure] = [
                            (float) $range[0],
                            (float) $range[1],
                        ];
                    }
                }
            }
        }

        return $table;
    }

    /**
     * Género de la guía de ML (ej: "Mujer") => clave de la tabla.
     * Sin equivalente (niños, bebés…) devuelve null.
     */
    public static function resolveGender(string $gender_name): ?string
    {
        $gender = strtolower(remove_accents(trim($gender_name)));

        if (in_array($gender, ['mujer', 'femenino', 'feminino', 'mulher', 'women', 'female'], true)) {
            return 'women';
        }

        // Unisex adulto usa la tabla de hombre (talles más amplios).
        if (in_array($gender, ['hombre', 'masculino', 'homem', 'men', 'male', 'sin genero', 'unisex', 'sem genero'], true)) {
            return 'men';
        }

        return null;
    }

    /**
     * @param string $gender_name Género tal como viene de ML (ej: "Mujer").
     * @param string $size_token  Talle normalizado e internacional (ej: "S").
     * @return array [ ATRIBUTO_BASE_ML => ['from' => x, 'to' => y] ]
     */
    public static function getMeasures(string $gender_name, string $size_token): array
    {
        if (!self::isEnabled()) {
            return [];
        }

        $gender = self::resolveGender($gender_name);

        if (!$gender) {
            return [];
        }

        $sizes = self::getTable()[$gender][$size_token] ?? [];
        $result = [];

        foreach ($sizes as $measure => $range) {
            $result[$measure] = [
                'from' => $range[0],
                'to'   => $range[1],
            ];
        }

        return $result;
    }
}
