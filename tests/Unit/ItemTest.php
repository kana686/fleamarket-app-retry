<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Condition;
use App\Models\Item;
use App\Models\Mylist;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    #[Test]
    public function userリレーションを通じて紐づく_userモデルが取得できる()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $item->user);
        $this->assertEquals($user->id, $item->user->id);
    }

    #[Test]
    public function conditionリレーションを通じて紐づく_conditionモデルが取得できる()
    {
        $condition = Condition::where('content', '良好')->first();
        $item = Item::factory()->create(['condition_id' => $condition->id]);

        $this->assertInstanceOf(Condition::class, $item->condition);
        $this->assertEquals($condition->id, $item->condition->id);
    }

    #[Test]
    public function commentsリレーションを通じて紐づく_commentモデルの一覧が取得できる()
    {
        $item = Item::factory()->create();
        $comment = Comment::factory()->create(['item_id' => $item->id]);

        $this->assertTrue($item->comments->contains($comment));
        $this->assertInstanceOf(Comment::class, $item->comments->first());
    }

    #[Test]
    public function purchasesリレーションを通じて紐づく_purchaseモデルの一覧が取得できる()
    {
        $item = Item::factory()->create();
        $purchase = Purchase::factory()->create(['item_id' => $item->id]);

        $this->assertTrue($item->purchases->contains($purchase));
        $this->assertInstanceOf(Purchase::class, $item->purchases->first());
    }

    #[Test]
    public function categoriesリレーションを通じて紐づく_categoryモデルの一覧が取得できる()
    {
        $category = Category::where('content', 'ファッション')->first();
        $item = Item::factory()->create();
        $item->categories()->sync([$category->id]);
        $item->load('categories');

        $this->assertTrue($item->categories->contains($category));
        $this->assertInstanceOf(Category::class, $item->categories->first());
    }

    #[Test]
    public function mylistsリレーションを通じて紐づく_mylistモデルの一覧が取得できる()
    {
        $item = Item::factory()->create();
        $mylist = Mylist::factory()->create(['item_id' => $item->id]);

        $this->assertTrue($item->mylists->contains($mylist));
        $this->assertInstanceOf(Mylist::class, $item->mylists->first());
    }
}
