<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Models\Mylist;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MylistTest extends TestCase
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
        $mylist = Mylist::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $mylist->user);
        $this->assertEquals($user->id, $mylist->user->id);
    }

    #[Test]
    public function itemリレーションを通じて紐づく_itemモデルが取得できる()
    {
        $item = Item::factory()->create();
        $mylist = Mylist::factory()->create(['item_id' => $item->id]);

        $this->assertInstanceOf(Item::class, $mylist->item);
        $this->assertEquals($item->id, $mylist->item->id);
    }
}
