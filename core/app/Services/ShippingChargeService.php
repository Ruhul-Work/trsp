<?php

namespace App\Services;

use App\Models\Product;

class ShippingChargeService
{
    public function calculateForItems(array $cartItems, ?string $paymentMethod = null): array
    {
        $totalWeight = 0.0;
        $chargeableWeight = 0.0;
        $chargeableItemCount = 0;

        foreach ($cartItems as $item) {
            $quantity = max(0, (int) ($item['quantity'] ?? 0));

            if ($quantity === 0) {
                continue;
            }

            $itemWeight = $this->resolveItemWeightKg($item);
            $lineWeight = $itemWeight * $quantity;
            $totalWeight += $lineWeight;

            if ($this->isFreeShippingItem($item, $paymentMethod)) {
                continue;
            }

            $chargeableItemCount += $quantity;
            $chargeableWeight += $lineWeight;
        }

        $settings = $this->settings();

        if ($chargeableItemCount === 0) {
            return [
                'total_weight_kg' => round($totalWeight, 3),
                'chargeable_weight_kg' => 0.0,
                'chargeable_item_count' => 0,
                'extra_weight_steps' => 0,
                'shipping_charge' => 0,
            ];
        }

        $extraSteps = $chargeableWeight <= $settings['base_weight_kg']
            ? 0
            : (int) ceil(($chargeableWeight - $settings['base_weight_kg']) / $settings['extra_weight_step_kg']);

        return [
            'total_weight_kg' => round($totalWeight, 3),
            'chargeable_weight_kg' => round($chargeableWeight, 3),
            'chargeable_item_count' => $chargeableItemCount,
            'extra_weight_steps' => $extraSteps,
            'shipping_charge' => (int) round(
                $settings['base_charge'] + ($extraSteps * $settings['extra_weight_charge'])
            ),
        ];
    }

    public function calculateForProduct(Product $product, int $quantity, ?string $paymentMethod = null): array
    {
        return $this->calculateForItems([
            [
                'id' => $product->id,
                'quantity' => $quantity,
                'weight' => $product->weight,
                'is_free_shipping' => isFreeShippingProduct($product->id),
                'free_shipping_methods' => getFreeShippingMethodsForProduct($product->id),
            ],
        ], $paymentMethod);
    }

    private function settings(): array
    {
        return [
            'base_weight_kg' => $this->optionAsFloat('shipping_base_weight_kg', 1.0, false),
            'base_charge' => $this->optionAsFloat('shipping_base_charge', 70.0),
            'extra_weight_step_kg' => $this->optionAsFloat('shipping_extra_weight_step_kg', 1.0, false),
            'extra_weight_charge' => $this->optionAsFloat('shipping_extra_weight_charge', 20.0),
        ];
    }

    private function optionAsFloat(string $name, float $fallback, bool $allowZero = true): float
    {
        $value = get_option($name);

        if (! is_numeric($value)) {
            return $fallback;
        }

        $value = (float) $value;

        return $allowZero ? max(0, $value) : ($value > 0 ? $value : $fallback);
    }

    private function resolveItemWeightKg(array $item): float
    {
        $productId = (int) ($item['id'] ?? 0);

        if ($productId > 0) {
            $product = Product::query()
                ->select(['id', 'weight', 'isBundle'])
                ->with(['bundleProducts.product:id,weight'])
                ->find($productId);

            if ($product) {
                if ((int) $product->isBundle === 1) {
                    $bundleWeight = $product->bundleProducts->sum(function ($bundleProduct) {
                        return max(0, (float) optional($bundleProduct->product)->weight)
                            * max(1, (int) $bundleProduct->quantity);
                    });

                    if ($bundleWeight > 0) {
                        return $this->gramsToKg((float) $bundleWeight);
                    }
                }

                return $this->gramsToKg((float) $product->weight);
            }
        }

        return $this->gramsToKg((float) ($item['weight'] ?? 0));
    }

    // Product weights are maintained in grams; shipping slabs are configured in kilograms.
    private function gramsToKg(float $weightInGrams): float
    {
        return max(0, $weightInGrams) / 1000;
    }

    private function isFreeShippingItem(array $item, ?string $paymentMethod): bool
    {
        $methods = $item['free_shipping_methods'] ?? [];
        $methods = is_array($methods) ? $methods : [];

        if (in_array('all_methods', $methods, true) || in_array('both', $methods, true)) {
            return true;
        }

        if ($paymentMethod && in_array($paymentMethod, $methods, true)) {
            return true;
        }

        return empty($methods) && (bool) ($item['is_free_shipping'] ?? false);
    }
}
