<?php

namespace Tests\Unit;

use App\Models\Condition;
use App\Models\Item;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConditionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    #[Test]
    public function itemsリレーションを通じて紐づく_itemモデルの一覧が取得できる()
    {
        $condition = Condition::where('content', '良好')->first();
        $item = Item::factory()->create(['condition_id' => $condition->id]);

        $this->assertTrue($condition->items->contains($item));
        $this->assertInstanceOf(Item::class, $condition->items->first());
    }
}
