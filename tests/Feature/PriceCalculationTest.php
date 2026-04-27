<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionBinding;
use App\Models\ResidentialComplex;
use App\Services\Promotion\CompatibilityRepository;
use App\Services\Promotion\OfferCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceCalculationTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(float $price = 10_000_000): Product
    {
        $rc = ResidentialComplex::factory()->create();
        $building = Building::factory()->for($rc)->create();

        return Product::factory()->for($building)->create(['price' => $price]);
    }

    public function test_returns_original_price_when_no_promotions(): void
    {
        $product = $this->makeProduct(5_000_000);

        $offer = app(OfferCalculator::class)->calculate($product);

        $this->assertSame(5_000_000.00, $offer['final_price']);
        $this->assertSame([], $offer['applied_promotions']);
    }

    public function test_five_promotions_with_full_compatibility_apply_correctly(): void
    {
        // Цена 10 000 000. 5 акций, все попарно совместимы.
        // 3 процентных: -10%, -5%, +2% (наценка)
        // 2 абсолютных: -100 000, -50 000
        // Ожидаем: проценты от исходной (параллельно) -> 10_000_000 * (1 - 0.10 - 0.05 + 0.02) = 8_700_000
        // Затем последовательно: 8_700_000 - 100_000 - 50_000 = 8_550_000
        $product = $this->makeProduct(10_000_000);

        $p1 = Promotion::factory()->percent(-10)->create();
        $p2 = Promotion::factory()->percent(-5)->create();
        $p3 = Promotion::factory()->percent(2)->create();
        $p4 = Promotion::factory()->absolute(-100_000)->create();
        $p5 = Promotion::factory()->absolute(-50_000)->create();

        foreach ([$p1, $p2, $p3, $p4, $p5] as $promo) {
            PromotionBinding::create([
                'promotion_id' => $promo->id,
                'product_id' => $product->id,
            ]);
        }

        $compat = app(CompatibilityRepository::class);
        $ids = [$p1->id, $p2->id, $p3->id, $p4->id, $p5->id];
        for ($i = 0; $i < count($ids); $i++) {
            for ($j = $i + 1; $j < count($ids); $j++) {
                $compat->setPair($ids[$i], $ids[$j]);
            }
        }

        $offer = app(OfferCalculator::class)->calculate($product->fresh());

        $this->assertSame(10_000_000.00, $offer['original_price']);
        $this->assertSame(8_550_000.00, $offer['final_price']);
        $this->assertCount(5, $offer['applied_promotions']);
    }

    public function test_percents_are_taken_from_original_price_not_compounded(): void
    {
        // Если бы было "скидка на скидку" (последовательно):
        //   10_000_000 * 0.8 * 0.9 = 7_200_000
        // Правильно (параллельно от исходной):
        //   10_000_000 * (1 - 0.2 - 0.1) = 7_000_000
        $product = $this->makeProduct(10_000_000);

        $p1 = Promotion::factory()->percent(-20)->create();
        $p2 = Promotion::factory()->percent(-10)->create();

        foreach ([$p1, $p2] as $promo) {
            PromotionBinding::create([
                'promotion_id' => $promo->id,
                'product_id' => $product->id,
            ]);
        }

        app(CompatibilityRepository::class)->setPair($p1->id, $p2->id);

        $offer = app(OfferCalculator::class)->calculate($product->fresh());

        $this->assertSame(7_000_000.00, $offer['final_price']);
        $this->assertNotEquals(7_200_000.00, $offer['final_price']);
    }

    public function test_only_max_clique_is_applied_when_promotions_not_all_compatible(): void
    {
        // A↔B и B↔C, но A не совместима с C.
        // Применить можно либо {A,B}, либо {B,C} — но не все три.
        // A: -10%, B: -50%, C: -10% от 1_000_000.
        // Клика {A,B}: 1_000_000 * (1 - 0.10 - 0.50) = 400_000
        // Клика {B,C}: 1_000_000 * (1 - 0.50 - 0.10) = 400_000
        // Любая из них даст 400_000. Главное — не 300_000 (всё подряд).
        $product = $this->makeProduct(1_000_000);

        $a = Promotion::factory()->percent(-10)->create();
        $b = Promotion::factory()->percent(-50)->create();
        $c = Promotion::factory()->percent(-10)->create();

        foreach ([$a, $b, $c] as $promo) {
            PromotionBinding::create([
                'promotion_id' => $promo->id,
                'product_id' => $product->id,
            ]);
        }

        $compat = app(CompatibilityRepository::class);
        $compat->setPair($a->id, $b->id);
        $compat->setPair($b->id, $c->id);
        // A и C — несовместимы.

        $offer = app(OfferCalculator::class)->calculate($product->fresh());

        $this->assertSame(400_000.00, $offer['final_price']);
        $this->assertCount(2, $offer['applied_promotions']);
    }

    public function test_final_price_is_clamped_to_zero(): void
    {
        $product = $this->makeProduct(100_000);
        $p = Promotion::factory()->absolute(-1_000_000)->create();

        PromotionBinding::create([
            'promotion_id' => $p->id,
            'product_id' => $product->id,
        ]);

        $offer = app(OfferCalculator::class)->calculate($product->fresh());

        $this->assertSame(0.0, $offer['final_price']);
    }

    public function test_overlapping_bindings_apply_promotion_only_once(): void
    {
        // Одна и та же акция привязана к товару тремя путями: product, building, ЖК.
        // Должна примениться один раз, не три.
        $product = $this->makeProduct(1_000_000);
        $p = Promotion::factory()->percent(-10)->create();

        PromotionBinding::create([
            'promotion_id' => $p->id,
            'product_id' => $product->id,
        ]);
        PromotionBinding::create([
            'promotion_id' => $p->id,
            'building_id' => $product->building_id,
        ]);
        PromotionBinding::create([
            'promotion_id' => $p->id,
            'residential_complex_id' => $product->building->residential_complex_id,
        ]);

        $offer = app(OfferCalculator::class)->calculate($product->fresh());

        $this->assertSame(900_000.00, $offer['final_price']);
        $this->assertCount(1, $offer['applied_promotions']);
    }

    public function test_inactive_promotion_is_ignored(): void
    {
        $product = $this->makeProduct(1_000_000);

        $active = Promotion::factory()->percent(-10)->create();
        $disabled = Promotion::factory()->percent(-50)->inactive()->create();

        PromotionBinding::create(['promotion_id' => $active->id, 'product_id' => $product->id]);
        PromotionBinding::create(['promotion_id' => $disabled->id, 'product_id' => $product->id]);

        $offer = app(OfferCalculator::class)->calculate($product->fresh());

        $this->assertSame(900_000.00, $offer['final_price']);
        $this->assertCount(1, $offer['applied_promotions']);
    }

    public function test_info_promotion_is_listed_but_does_not_change_price(): void
    {
        $product = $this->makeProduct(1_000_000);

        $info = Promotion::factory()->info()->create();
        PromotionBinding::create(['promotion_id' => $info->id, 'product_id' => $product->id]);

        $offer = app(OfferCalculator::class)->calculate($product->fresh());

        $this->assertSame(1_000_000.00, $offer['final_price']);
        $this->assertCount(1, $offer['applied_promotions']);
        $this->assertSame('info', $offer['applied_promotions'][0]['type']);
    }
}
