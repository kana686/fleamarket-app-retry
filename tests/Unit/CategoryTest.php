<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Item;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CategoryTest extends TestCase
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
        $category = Category::where('content', 'ファッション')->first();
        $item = Item::factory()->create();
        $item->categories()->sync([$category->id]);

        $this->assertTrue($category->items->contains($item));
        $this->assertInstanceOf(Item::class, $category->items->first());
    }
}
