<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    #[Test]
    public function get_payment_method_labelsはコンビニ払いとカード支払いのラベル一覧を取得できる()
    {
        $labels = Purchase::getPaymentMethodLabels();

        $this->assertEquals([
            Purchase::PAYMENT_METHOD_CONVENIENCE => 'コンビニ払い',
            Purchase::PAYMENT_METHOD_CREDIT => 'カード支払い',
        ], $labels);
    }

    #[Test]
    public function itemリレーションを通じて紐づく_itemモデルが取得できる()
    {
        $item = Item::factory()->create();
        $purchase = Purchase::factory()->create(['item_id' => $item->id]);

        $this->assertInstanceOf(Item::class, $purchase->item);
        $this->assertEquals($item->id, $purchase->item->id);
    }

    #[Test]
    public function userリレーションを通じて紐づく_userモデルが取得できる()
    {
        $user = User::factory()->create();
        $purchase = Purchase::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $purchase->user);
        $this->assertEquals($user->id, $purchase->user->id);
    }
}
