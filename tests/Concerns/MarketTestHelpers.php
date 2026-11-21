<?php

namespace Tests\Concerns;

use App\Models\Asset;
use App\Models\Holding;
use App\Models\SellOrder;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Shared helpers for the Dashboard feature tests.
 *
 * - callAction() resolves the URL + HTTP verb from the controller action, so the
 *   tests keep working whatever URIs you chose in routes/web.php.
 * - createAsset()/createHolding()/createSellOrder() use your model factories when
 *   they exist, otherwise they fall back to forceCreate() with sensible defaults.
 *   If your tables have extra NOT NULL columns, add them to the defaults below.
 */
trait MarketTestHelpers
{
    protected function callAction(
        string $controller,
        string $method,
        array $routeParams = [],
        array $data = [],
        bool $json = false
    ) {
        $route = Route::getRoutes()->getByAction($controller . '@' . $method);

        $this->assertNotNull($route, "No route is registered for {$controller}@{$method}.");

        $verb = collect($route->methods())->first(fn ($m) => $m !== 'HEAD');
        $url = action([$controller, $method], $routeParams);
        $server = $json ? ['HTTP_ACCEPT' => 'application/json'] : [];

        return $this->call($verb, $url, $data, [], [], $server);
    }

    protected function createAsset(array $overrides = []): Asset
    {
        return $this->makeModel(Asset::class, 'Database\\Factories\\AssetFactory', [
            'title' => 'Test Asset',
            'category' => 'Real Estate',
            'country' => 'Romania',
            'share_price' => 100,
            'available_shares' => 100,
            'total_valuation' => 10000,
            'status' => 'active',
        ], $overrides);
    }

    protected function createHolding(User $user, Asset $asset, array $overrides = []): Holding
    {
        return $this->makeModel(Holding::class, 'Database\\Factories\\HoldingFactory', [
            'user_id' => $user->id,
            'asset_id' => $asset->id,
            'shares_owned' => 10,
            'total_invested' => 0,
        ], $overrides);
    }

    protected function createSellOrder(User $user, Asset $asset, array $overrides = []): SellOrder
    {
        return $this->makeModel(SellOrder::class, 'Database\\Factories\\SellOrderFactory', [
            'user_id' => $user->id,
            'asset_id' => $asset->id,
            'shares' => 5,
            'price_per_share' => 100,
            'status' => 'active',
        ], $overrides);
    }

    private function makeModel(string $model, string $factory, array $defaults, array $overrides)
    {
        $attributes = array_merge($defaults, $overrides);

        if (class_exists($factory) && method_exists($model, 'factory')) {
            return $model::factory()->create($attributes);
        }

        return $model::unguarded(fn () => $model::create($attributes));
    }
}
