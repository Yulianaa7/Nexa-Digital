<?php

namespace App\Services;

use App\Models\ServicePackage;
use Illuminate\Http\Request;

class CheckoutPrice
{
    public static function calculate(Request $request, string $service, string $packageId): array
    {
        $request->validate([
            'price' => 'required|integer|min:1', 'scale' => 'nullable|in:mvp,standard,enterprise',
            'addons' => 'sometimes|array', 'addons.*' => 'string|distinct',
            'promo' => 'nullable|in:NEXA10,STARTUP',
        ]);
        $scale = $request->input('scale');
        $code = $scale ? ['mvp' => 'basic', 'standard' => 'standard', 'enterprise' => 'enterprise'][$scale]
            : ($packageId === 'premium' ? 'enterprise' : $packageId);
        $package = ServicePackage::with('service')->where('service_id', $service)
            ->where('package_code', $code)->firstOrFail();
        $price = (int) $package->price;
        $days = max(1, (int) $package->delivery_time);
        if ($scale) {
            $matrix = json_decode(file_get_contents(resource_path('estimator.json')), true)[$service] ?? null;
            abort_unless($matrix, 422);
            $price = $matrix[$scale];
            $days = $matrix[['mvp' => 'daysMvp', 'standard' => 'daysStd', 'enterprise' => 'daysEnt'][$scale]];
            $extras = ['Design System & Tokens' => [500000, 1], 'Payment Gateway Integration' => [750000, 2],
                'Cloud Deploy & CI/CD' => [500000, 1], 'SLA Pemeliharaan 30 Hari' => [350000, 0],
                'Prioritas Fast-Track (Kilat)' => [0, 0]];
            $addons = $request->input('addons', []);
            foreach ($addons as $addon) {
                abort_unless(isset($extras[$addon]), 422);
                $price += $extras[$addon][0];
                $days += $extras[$addon][1];
            }
            if (in_array('Prioritas Fast-Track (Kilat)', $addons, true)) {
                $price = round($price * 1.25);
                $days = max(2, round($days * 0.65));
            }
        }
        abort_unless((int) $request->price === (int) $price, 422, 'Harga paket berubah. Muat ulang checkout.');
        $discount = match ($request->promo) {
            'NEXA10' => round($price * .1), 'STARTUP' => min(150000, $price), default => 0,
        };
        $tax = round(($price - $discount) * .11);
        $total = $price - $discount + $tax;
        abort_unless($total > 0, 422);
        return [$price, $discount, $tax, $total, $days, $package->service->name, $scale ? "Kustom {$scale}" : $package->name];
    }
}
