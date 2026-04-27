<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\ResidentialComplex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfferEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_offer_endpoint_returns_explanation(): void
    {
        $rc = ResidentialComplex::factory()->create();
        $building = Building::factory()->for($rc)->create();
        $product = Product::factory()->for($building)->create(['price' => 5_000_000]);

        $promotion = Promotion::factory()->percent(-10)->create(['name' => 'Зимняя скидка']);
        $this->postJson("/api/promotions/{$promotion->id}/bind", [
            'product_id' => $product->id,
        ])->assertCreated();

        $response = $this->getJson("/api/products/{$product->id}/offer");

        $response->assertOk()
            ->assertJsonPath('original_price', 5_000_000)
            ->assertJsonPath('final_price', 4_500_000)
            ->assertJsonPath('applied_promotions.0.name', 'Зимняя скидка')
            ->assertJsonPath('applied_promotions.0.delta', -500_000);
    }

    public function test_full_promotion_lifecycle_through_api(): void
    {
        $rc = ResidentialComplex::factory()->create();
        $building = Building::factory()->for($rc)->create();
        $product = Product::factory()->for($building)->create(['price' => 1_000_000]);

        $created = $this->postJson('/api/promotions', [
            'name' => 'Новогодняя',
            'type' => 'price',
            'adjustment_type' => 'percent',
            'adjustment_value' => -15,
            'starts_at' => now()->subDay()->toIso8601String(),
            'ends_at' => now()->addDay()->toIso8601String(),
        ])->assertCreated()->json();

        $promotionId = $created['data']['id'];

        $this->postJson("/api/promotions/{$promotionId}/bind", [
            'building_id' => $building->id,
        ])->assertCreated();

        $this->getJson("/api/products/{$product->id}/offer")
            ->assertJsonPath('final_price', 850_000);

        $this->putJson("/api/promotions/{$promotionId}", [
            'adjustment_value' => -25,
        ])->assertOk();

        // После апдейта — кеш должен быть инвалидирован
        $this->getJson("/api/products/{$product->id}/offer")
            ->assertJsonPath('final_price', 750_000);

        $this->deleteJson("/api/promotions/{$promotionId}")->assertNoContent();

        $this->getJson("/api/products/{$product->id}/offer")
            ->assertJsonPath('final_price', 1_000_000);
    }

    public function test_compatibility_endpoints(): void
    {
        $a = Promotion::factory()->percent(-10)->create();
        $b = Promotion::factory()->percent(-5)->create();

        $this->postJson("/api/promotions/{$a->id}/compatible-with/{$b->id}")
            ->assertCreated();

        $this->postJson("/api/promotions/{$a->id}/compatible-with/{$a->id}")
            ->assertUnprocessable();

        $this->deleteJson("/api/promotions/{$a->id}/compatible-with/{$b->id}")
            ->assertNoContent();
    }

    public function test_bind_request_requires_exactly_one_target(): void
    {
        $promo = Promotion::factory()->percent(-10)->create();

        $this->postJson("/api/promotions/{$promo->id}/bind", [])
            ->assertUnprocessable();
    }
}
