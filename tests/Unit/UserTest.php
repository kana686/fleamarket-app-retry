<?php

namespace Tests\Unit;

use App\Models\Comment;
use App\Models\Item;
use App\Models\Mylist;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserTest extends TestCase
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
        $user = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->items->contains($item));
        $this->assertInstanceOf(Item::class, $user->items->first());
    }

    #[Test]
    public function commentsリレーションを通じて紐づく_commentモデルの一覧が取得できる()
    {
        $user = User::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->comments->contains($comment));
        $this->assertInstanceOf(Comment::class, $user->comments->first());
    }

    #[Test]
    public function purchasesリレーションを通じて紐づく_purchaseモデルの一覧が取得できる()
    {
        $user = User::factory()->create();
        $purchase = Purchase::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->purchases->contains($purchase));
        $this->assertInstanceOf(Purchase::class, $user->purchases->first());
    }

    #[Test]
    public function mylistsリレーションを通じて紐づく_mylistモデルの一覧が取得できる()
    {
        $user = User::factory()->create();
        $mylist = Mylist::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->mylists->contains($mylist));
        $this->assertInstanceOf(Mylist::class, $user->mylists->first());
    }

    #[Test]
    public function email_verified_atはdatetimeにキャストされる()
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->assertInstanceOf(Carbon::class, $user->email_verified_at);
    }

    #[Test]
    public function passwordはハッシュ化されて保存される()
    {
        $user = User::factory()->create(['password' => 'plain-password123']);

        $this->assertNotEquals('plain-password123', $user->password);
        $this->assertTrue(Hash::check('plain-password123', $user->password));
    }
}
