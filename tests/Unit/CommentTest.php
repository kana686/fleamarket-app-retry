<?php

namespace Tests\Unit;

use App\Models\Comment;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    #[Test]
    public function itemリレーションを通じて紐づく_itemモデルが取得できる()
    {
        $item = Item::factory()->create();
        $comment = Comment::factory()->create(['item_id' => $item->id]);

        $this->assertInstanceOf(Item::class, $comment->item);
        $this->assertEquals($item->id, $comment->item->id);
    }

    #[Test]
    public function userリレーションを通じて紐づく_userモデルが取得できる()
    {
        $user = User::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $comment->user);
        $this->assertEquals($user->id, $comment->user->id);
    }
}
