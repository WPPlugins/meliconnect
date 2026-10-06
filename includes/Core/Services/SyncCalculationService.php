<?php

namespace Meliconnect\Meliconnect\Core\Services;

if (! defined('ABSPATH')) {
    exit;
}

use Meliconnect\Meliconnect\Core\Helpers\Helper;
use Meliconnect\Meliconnect\Core\Helpers\MeliconMeli;
use Meliconnect\Meliconnect\Core\Models\UserConnection;

class SyncCalculationService
{
    protected array $settings;

    public function __construct(array $settings = [])
    {
        $this->settings = $settings ?: Helper::getMeliconnectOptions('all');
    }

    // =========================================================
    // IMPORT
    // =========================================================

    /**
     * Calcula los precios finales para importar desde MercadoLibre.
     *
     * Retorna:
     *
     * [
     *     'regular_price'     => float,
     *     'promotional_price' => float|null,
     * ]
     */
    public function calculateImportPrices(
        $meli,
        $meliVariation = null
    ): array {

        $basePrice = $this->getMeliPrice(
            $meli,
            $meliVariation
        );

        $promotionalData = $this->getMeliPromotionalPrice(
            $meli,
            $meliVariation
        );

        /*
     * Si hay promoción, sale_price nos da
     * directamente ambos valores.
     */
        if ($promotionalData !== null) {

            $regularBasePrice = (float) $promotionalData['regular_price'];

            $promotionalBasePrice = (float) $promotionalData['price'];
        } else {

            /*
         * Sin promoción usamos la información
         * normal del item.
         */
            $regularBasePrice = $this->getMeliRegularPrice(
                $meli,
                $meliVariation,
                $basePrice
            );

            $promotionalBasePrice = null;
        }

        /*
     * Precio regular con diferencia configurada.
     */
        $regularPrice = $this->calculateImportPrice(
            $regularBasePrice
        );

        /*
     * Precio promocional con diferencia configurada.
     */
        $promotionalPrice = null;

        if ($promotionalBasePrice !== null) {

            $promotionalPrice = $this->calculateImportPrice(
                $promotionalBasePrice
            );

            /*
         * Seguridad.
         */
            if ($promotionalPrice >= $regularPrice) {
                $promotionalPrice = null;
            }
        }

        Helper::logData([
            'message' => 'Import prices calculated',
            'meli_regular_price' => $regularBasePrice,
            'meli_promotional_price' => $promotionalBasePrice,
            'woo_regular_price' => $regularPrice,
            'woo_promotional_price' => $promotionalPrice,
        ], 'sync-cron');

        return [
            'regular_price'     => $regularPrice,
            'promotional_price' => $promotionalPrice,
        ];
    }

    /**
     * Calcula únicamente el precio normal.
     *
     * Se mantiene para compatibilidad con código existente.
     */
    public function calculateImportPrice(float $initialPrice): float
    {
        return $this->applyPriceVariation($initialPrice);
    }

    /**
     * Calcula el precio regular.
     */
    public function calculateImportRegularPrice(
        $meli,
        $meliVariation = null
    ): float {

        $basePrice = $this->getMeliPrice(
            $meli,
            $meliVariation
        );

        $promotionalData = $this->getMeliPromotionalPrice(
            $meli,
            $meliVariation
        );

        if ($promotionalData !== null) {
            $regularBasePrice = (float) $promotionalData['regular_price'];
        } else {
            $regularBasePrice = $this->getMeliRegularPrice(
                $meli,
                $meliVariation,
                $basePrice
            );
        }

        return $this->calculateImportPrice(
            $regularBasePrice
        );
    }

    /**
     * Calcula únicamente el precio promocional.
     *
     * Retorna null si no existe una promoción válida.
     */
    public function calculateImportPromotionalPrice(
        $meli,
        $meliVariation = null
    ): ?float {

        $promotionalData = $this->getMeliPromotionalPrice(
            $meli,
            $meliVariation
        );

        /*
     * No hay promoción.
     */
        if ($promotionalData === null) {
            return null;
        }

        $promotionalBasePrice = (float) $promotionalData['price'];
        $regularBasePrice     = (float) $promotionalData['regular_price'];

        /*
     * Aplicar la diferencia configurada
     * al precio promocional.
     */
        $promotionalPrice = $this->calculateImportPrice(
            $promotionalBasePrice
        );

        /*
     * Aplicar la misma diferencia configurada
     * al precio regular para poder validar
     * que el promocional siga siendo menor.
     */
        $regularPrice = $this->calculateImportPrice(
            $regularBasePrice
        );

        /*
     * El promocional siempre debe quedar
     * por debajo del regular.
     */
        if ($promotionalPrice >= $regularPrice) {

            Helper::logData([
                'message' => 'Promotional price discarded',
                'reason' => 'Promotional price is not lower than regular price',
                'meli_promotional_price' => $promotionalBasePrice,
                'meli_regular_price' => $regularBasePrice,
                'calculated_promotional_price' => $promotionalPrice,
                'calculated_regular_price' => $regularPrice,
            ], 'sync-cron');

            return null;
        }

        return $promotionalPrice;
    }

    /**
     * Calcula el stock final para importar.
     */
    public function calculateImportStock(int $initialStock): int
    {
        $variationAmount = (int) (
            $this->settings['meliconnect_import_stock_variation_amount']
            ?? 0
        );

        $operand = $this->settings['meliconnect_import_stock_variation_operand'] ?? 'sum';

        $type = $this->settings['meliconnect_import_stock_variation_type'] ?? 'fixed';

        if ($type === 'percent') {
            $variationAmount = ($initialStock * $variationAmount) / 100;
        }

        if ($operand === 'sum') {
            return max(
                0,
                (int) round($initialStock + $variationAmount)
            );
        }

        if ($operand === 'rest') {
            return max(
                0,
                (int) round($initialStock - $variationAmount)
            );
        }

        return max(0, $initialStock);
    }

    // =========================================================
    // MERCADOLIBRE PRICE RESOLUTION
    // =========================================================

    /**
     * Obtiene el precio actual de MercadoLibre.
     *
     * Para publicaciones con variaciones:
     * la variación tiene prioridad.
     */
    protected function getMeliPrice(
        $meli,
        $meliVariation = null
    ): float {

        if ($meliVariation) {
            return (float) ($meliVariation->price ?? 0);
        }

        return (float) ($meli['price'] ?? 0);
    }

    /**
     * Obtiene el precio regular/original.
     *
     * Si existe original_price mayor al precio actual,
     * se utiliza como precio regular.
     */
    protected function getMeliRegularPrice(
        $meli,
        $meliVariation = null,
        ?float $basePrice = null
    ): float {

        $basePrice ??= $this->getMeliPrice(
            $meli,
            $meliVariation
        );

        /*
         * En variaciones, si MercadoLibre provee
         * original_price, tiene prioridad.
         */
        if ($meliVariation) {

            $originalPrice = $meliVariation->original_price ?? null;

            if (
                $originalPrice !== null &&
                (float) $originalPrice > $basePrice
            ) {
                return (float) $originalPrice;
            }
        }

        /*
         * Precio original del item.
         */
        $originalPrice = $meli['original_price'] ?? null;

        if (
            $originalPrice !== null &&
            (float) $originalPrice > $basePrice
        ) {
            return (float) $originalPrice;
        }

        return $basePrice;
    }

    /**
     * Obtiene el precio promocional real de MercadoLibre.
     *
     * Actualmente se consulta mediante /items/{id}/prices.
     *
     * Retorna null cuando no existe una promoción.
     */
    protected function getMeliPromotionalPrice(
        $meli,
        $meliVariation = null
    ): ?array {

        /*
     * =========================================================
     * PROMOTIONAL PRICE SETTING
     * =========================================================
     *
     * Valores esperados:
     *
     * no        => no consultar sale_price
     * always    => consultar siempre
     * on_create => consultar durante la creación
     *
     * En este servicio de sincronización solamente nos interesa
     * consultar cuando el modo permite actualización.
     */
        $getSalePriceMode = $this->settings['meliconnect_import_promotional_price'] ?? 'no';

        if ($getSalePriceMode !== 'always') {

            Helper::logData([
                'message' => 'Promotional price lookup skipped',
                'reason' => 'Promotional price setting does not allow update',
                'setting' => $getSalePriceMode,
            ], 'sync-cron');

            return null;
        }

        $listingId = $meli['id'] ?? $meli['item_id'] ?? null;
        $sellerId  = $meli['seller_id'] ?? null;

        if (!$listingId || !$sellerId) {

            Helper::logData([
                'message' => 'Cannot resolve promotional price',
                'reason' => 'Missing listing ID or seller ID',
                'listing_id' => $listingId,
                'seller_id' => $sellerId,
            ], 'sync-cron');

            return null;
        }

        $accessToken = UserConnection::get_meli_access_token_by_seller(
            $sellerId
        );

        if (!$accessToken) {

            Helper::logData([
                'message' => 'Cannot resolve promotional price',
                'reason' => 'Missing access token',
                'seller_id' => $sellerId,
            ], 'sync-cron');

            return null;
        }

        try {

            $salePriceUrl = 'items/' . $listingId . '/sale_price';

            $response = MeliconMeli::getWithHeader(
                $salePriceUrl,
                $accessToken
            );

            Helper::logData([
                'message' => 'Meli sale price response',
                'listing_id' => $listingId,
                'response' => $response,
            ], 'sync-cron');

            $body = $response['body'] ?? null;

            if (!$body) {

                Helper::logData([
                    'message' => 'Cannot resolve promotional price',
                    'reason' => 'Empty response body',
                ], 'sync-cron');

                return null;
            }

            $amount = $body->amount ?? null;
            $regularAmount = $body->regular_amount ?? null;

            if (
                !is_numeric($amount) ||
                !is_numeric($regularAmount)
            ) {

                Helper::logData([
                    'message' => 'Cannot resolve promotional price',
                    'reason' => 'Invalid amount or regular_amount',
                    'amount' => $amount,
                    'regular_amount' => $regularAmount,
                ], 'sync-cron');

                return null;
            }

            $amount = (float) $amount;
            $regularAmount = (float) $regularAmount;

            /*
         * No hay promoción real.
         */
            if ($amount >= $regularAmount) {

                Helper::logData([
                    'message' => 'No promotional price detected',
                    'amount' => $amount,
                    'regular_amount' => $regularAmount,
                ], 'sync-cron');

                return null;
            }

            Helper::logData([
                'message' => 'Promotional price detected',
                'promotional_price' => $amount,
                'regular_price' => $regularAmount,
                'discount' => round(
                    (($regularAmount - $amount) / $regularAmount) * 100,
                    2
                ),
            ], 'sync-cron');

            return [
                'price' => $amount,
                'regular_price' => $regularAmount,
            ];
        } catch (\Throwable $e) {

            Helper::logData([
                'message' => 'Unable to resolve Meli promotional price',
                'listing_id' => $listingId,
                'seller_id' => $sellerId,
                'error' => $e->getMessage(),
            ], 'sync-cron');

            return null;
        }
    }

    // =========================================================
    // PRICE VARIATION
    // =========================================================

    /**
     * Aplica la diferencia de precio configurada.
     *
     * Ejemplos:
     *
     * fixed + 1000
     * 10000 → 11000
     *
     * fixed - 1000
     * 10000 → 9000
     *
     * percent + 10
     * 10000 → 11000
     *
     * percent - 10
     * 10000 → 9000
     */
    protected function applyPriceVariation(
        float $initialPrice
    ): float {

        $variationAmount = (float) (
            $this->settings['meliconnect_import_price_variation_amount'] ?? 0
        );

        $operand = $this->settings['meliconnect_import_price_variation_operand'] ?? 'sum';

        $type = $this->settings['meliconnect_import_price_variation_type'] ?? 'fixed';

        Helper::logData([
            'message' => 'Applying price variation',
            'initial_price' => $initialPrice,
            'variation_amount' => $variationAmount,
            'operand' => $operand,
            'type' => $type,
        ], 'sync-cron');

        if ($initialPrice <= 0) {
            return 0;
        }

        if ($type === 'percent') {

            $variationAmount =
                ($initialPrice * $variationAmount) / 100;
        }

        if ($operand === 'sum') {

            $finalPrice =
                $initialPrice + $variationAmount;
        } elseif ($operand === 'rest') {

            $finalPrice =
                $initialPrice - $variationAmount;
        } else {

            $finalPrice = $initialPrice;
        }

        /*
         * Nunca devolver precios negativos.
         */
        $finalPrice =  max(
            0,
            round($finalPrice, 2)
        );


        Helper::logData([
            'message' => 'Price variation applied',
            'initial_price' => $initialPrice,
            'final_price' => $finalPrice,
        ], 'sync-cron');

        return $finalPrice;
    }

    // =========================================================
    // FUTURE EXPORT
    // =========================================================

    /**
     * Preparado para futura lógica Woo → MercadoLibre.
     *
     * Por ahora no se utiliza.
     */
    public function calculateExportPrice(float $initialPrice): float
    {
        return $initialPrice;
    }

    /**
     * Preparado para futura lógica Woo → MercadoLibre.
     *
     * Por ahora no se utiliza.
     */
    public function calculateExportStock(int $initialStock): int
    {
        return max(0, $initialStock);
    }
}
