<?php

namespace Meliconnect\Meliconnect\Core\Services\SizeChartSources;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Lee la guía de talles guardada por el tema/plugin "Nova" en el meta
 * `nova_guide_table` y la convierte a medidas de prenda de Mercado Libre.
 *
 * Formato del meta (JSON): la primera fila son los encabezados y el resto
 * una fila por talle.
 * [
 *   {"talle":"Medidas","m1":"Pecho","m2":"Espalda","m3":"Largo manga",...},
 *   {"talle":"Talle S","m1":"45","m2":"37","m3":"59",...}
 * ]
 *
 * Si el producto no tiene el meta (o la guía es heredada / imagen) devuelve [].
 */
class NovaSizeGuideSource
{
    const META_TABLE  = 'nova_guide_table';
    const META_STATUS = 'nova_guide_status';

    /**
     * Encabezado normalizado => atributo base de Mercado Libre.
     * El orden importa: "largo manga" tiene que evaluarse antes que "largo".
     */
    protected static $header_rules = [
        ['all' => ['manga', 'ancho'], 'attr' => null], // Sin equivalente en ML
        ['all' => ['manga'],          'attr' => 'GARMENT_SLEEVE_LENGTH'],
        ['any' => ['pecho', 'busto'], 'attr' => 'GARMENT_CHEST_WIDTH'],
        ['any' => ['espalda', 'hombro', 'hombros'], 'attr' => 'GARMENT_SHOULDER_WIDTH'],
        ['any' => ['cintura'],        'attr' => 'GARMENT_WAIST_WIDTH'],
        ['any' => ['cadera'],         'attr' => 'GARMENT_HIP_WIDTH'],
        ['any' => ['largo'],          'attr' => 'GARMENT_LENGTH'],
    ];

    /**
     * @return array [ talle normalizado => [ ATRIBUTO_BASE_ML => número ] ]
     */
    public static function getMeasures(int $product_id): array
    {
        $status = get_post_meta($product_id, self::META_STATUS, true);

        if (!empty($status) && $status !== 'table') {
            return [];
        }

        $raw = get_post_meta($product_id, self::META_TABLE, true);

        if (empty($raw) || !is_string($raw)) {
            return [];
        }

        $table = json_decode($raw, true);

        if (!is_array($table) || count($table) < 2) {
            return [];
        }

        $header = array_shift($table);

        if (!is_array($header)) {
            return [];
        }

        $columns = [];

        foreach ($header as $key => $label) {

            if ($key === 'talle') {
                continue;
            }

            $attr = self::resolveHeader((string) $label);

            if ($attr) {
                $columns[$key] = $attr;
            }
        }

        if (empty($columns)) {
            return [];
        }

        $result = [];

        foreach ($table as $row) {

            if (!is_array($row) || empty($row['talle'])) {
                continue;
            }

            $size = \Meliconnect\Meliconnect\Core\Services\SizeChartAutoService::normalizeSizeToken(
                (string) $row['talle']
            );

            if ($size === '') {
                continue;
            }

            $measures = [];

            foreach ($columns as $key => $attr) {

                $number = self::parseNumber($row[$key] ?? '');

                // Si dos columnas apuntan al mismo atributo gana la primera.
                if ($number !== null && !isset($measures[$attr])) {
                    $measures[$attr] = $number;
                }
            }

            if (!empty($measures)) {
                $result[$size] = $measures;
            }
        }

        return $result;
    }

    protected static function resolveHeader(string $label): ?string
    {
        $normalized = strtolower(remove_accents(trim($label)));
        $normalized = preg_replace('/[^a-z0-9]+/', ' ', $normalized);
        $words = array_filter(explode(' ', $normalized));

        if (empty($words)) {
            return null;
        }

        // Sin espacios para tolerar encabezados mal tipeados ("Largo man gas").
        $text = implode('', $words);

        foreach (self::$header_rules as $rule) {

            if (!empty($rule['all'])) {

                $all_found = true;

                foreach ($rule['all'] as $needle) {
                    if (strpos($text, $needle) === false) {
                        $all_found = false;
                        break;
                    }
                }

                if ($all_found) {
                    return $rule['attr'];
                }

                continue;
            }

            foreach ($rule['any'] as $needle) {
                if (strpos($text, $needle) !== false) {
                    return $rule['attr'];
                }
            }
        }

        return null;
    }

    protected static function parseNumber($value): ?float
    {
        $value = str_replace(',', '.', trim((string) $value));

        if (!preg_match('/\d+(\.\d+)?/', $value, $matches)) {
            return null;
        }

        $number = (float) $matches[0];

        return $number > 0 ? $number : null;
    }
}
