<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use App\Services\PurchaseService;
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
    public function 「購入する」ボタンを押下すると購入が完了する()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $sessionId = 'cs_test_123';
        $purchase = Purchase::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'stripe_session_id' => $sessionId,
            'status' => Purchase::STATUS_PENDING,
            'payment_method' => 2,
        ]);

        $payload = [
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => ['id' => $sessionId],
            ],
        ];

        $this->postJson(route('webhooks.stripe'), $payload)
            ->assertStatus(200);

        $this->assertEquals(Purchase::STATUS_COMPLETED, $purchase->fresh()->status);
    }

    #[Test]
    public function コンビニ払いでも支払い完了通知で購入が完了する()
    {
        $sessionId = 'test_convenience_id';
        $purchase = Purchase::factory()->create([
            'payment_method' => 1,
            'status' => Purchase::STATUS_PENDING,
            'stripe_session_id' => $sessionId,
        ]);

        $this->postJson(route('webhooks.stripe'), [
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => $sessionId]],
        ]);

        $this->assertEquals(Purchase::STATUS_PENDING, $purchase->fresh()->status);

        $this->postJson(route('webhooks.stripe'), [
            'type' => 'checkout.session.async_payment_succeeded',
            'data' => ['object' => ['id' => $sessionId]],
        ]);

        $this->assertEquals(Purchase::STATUS_COMPLETED, $purchase->fresh()->status);
    }

    #[Test]
    public function 購入した商品は商品一覧画面にて「sold」と表示される()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        Purchase::factory()->create([
            'item_id' => $item->id,
            'user_id' => $user->id,
            'status' => Purchase::STATUS_COMPLETED,
        ]);

        $this->actingAs($user)
            ->get(route('items.index'))
            ->assertSee('Sold');
    }

    #[Test]
    public function 購入した商品がプロフィールの購入した商品一覧に表示される()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create(['name' => '腕時計']);

        Purchase::factory()->create([
            'item_id' => $item->id,
            'user_id' => $user->id,
            'status' => Purchase::STATUS_COMPLETED,
        ]);

        $this->actingAs($user)
            ->get(route('mypage', ['tab' => 'buy']))
            ->assertStatus(200)
            ->assertSee('腕時計');
    }

    #[Test]
    public function process_purchaseはカード払いの場合に完了ステータスで保存される()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user);

        $purchaseService = app(PurchaseService::class);

        $data = [
            'payment_method' => Purchase::PAYMENT_METHOD_CREDIT,
            'post_code' => '123-4567',
            'address' => '東京都渋谷区',
            'building' => 'テストビル101',
        ];

        $purchaseService->processPurchase($data, $item->id, 'cs_test_card');

        $this->assertDatabaseHas('purchases', [
            'item_id' => $item->id,
            'user_id' => $user->id,
            'stripe_session_id' => 'cs_test_card',
            'payment_method' => Purchase::PAYMENT_METHOD_CREDIT,
            'status' => Purchase::STATUS_COMPLETED,
        ]);
    }

    #[Test]
    public function process_purchaseはコンビニ払いの場合に保留ステータスで保存される()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user);

        $purchaseService = app(PurchaseService::class);

        $data = [
            'payment_method' => Purchase::PAYMENT_METHOD_CONVENIENCE,
            'post_code' => '123-4567',
            'address' => '東京都渋谷区',
            'building' => null,
        ];

        $purchaseService->processPurchase($data, $item->id, 'cs_test_konbini');

        $this->assertDatabaseHas('purchases', [
            'item_id' => $item->id,
            'user_id' => $user->id,
            'stripe_session_id' => 'cs_test_konbini',
            'payment_method' => Purchase::PAYMENT_METHOD_CONVENIENCE,
            'status' => Purchase::STATUS_PENDING,
        ]);
    }

    #[Test]
    public function process_purchase実行後は購入手続きで使った一時セッションが削除される()
    {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($user);

        session([
            'edited_post_code' => '999-9999',
            'edited_address' => '大阪府大阪市',
            'edited_building' => 'テストマンション',
            'selected_payment_method' => 2,
            'temp_payment_method' => 2,
            'temp_stripe_session_id' => 'cs_test_temp',
            'temp_purchase_data' => ['foo' => 'bar'],
        ]);

        $purchaseService = app(PurchaseService::class);

        $data = [
            'payment_method' => Purchase::PAYMENT_METHOD_CREDIT,
            'post_code' => '999-9999',
            'address' => '大阪府大阪市',
            'building' => 'テストマンション',
        ];

        $purchaseService->processPurchase($data, $item->id, 'cs_test_session_cleanup');

        $this->assertNull(session('edited_post_code'));
        $this->assertNull(session('edited_address'));
        $this->assertNull(session('edited_building'));
        $this->assertNull(session('selected_payment_method'));
        $this->assertNull(session('temp_payment_method'));
        $this->assertNull(session('temp_stripe_session_id'));
        $this->assertNull(session('temp_purchase_data'));
    }

    #[Test]
    public function get_checkout_dataはセッションに住所や支払い方法がある場合はセッションの値を返す()
    {
        $user = User::factory()->create([
            'post_code' => '000-0000',
            'address' => 'デフォルト住所',
            'building' => 'デフォルトビル',
        ]);
        $item = Item::factory()->create();

        $this->actingAs($user);

        session([
            'edited_post_code' => '999-9999',
            'edited_address' => '大阪府大阪市',
            'edited_building' => 'テストマンション',
            'selected_payment_method' => 2,
        ]);

        $purchaseService = app(PurchaseService::class);

        $data = $purchaseService->getCheckoutData($item->id);

        $this->assertEquals('999-9999', $data['shippingPostCode']);
        $this->assertEquals('大阪府大阪市', $data['shippingAddress']);
        $this->assertEquals('テストマンション', $data['shippingBuilding']);
        $this->assertEquals(2, $data['paymentMethod']);
        $this->assertEquals($item->id, $data['item']->id);
        $this->assertEquals($user->id, $data['user']->id);
    }

    #[Test]
    public function get_checkout_dataはセッションに値がない場合はユーザーのデフォルト住所とnullの支払い方法を返す()
    {
        $user = User::factory()->create([
            'post_code' => '000-0000',
            'address' => 'デフォルト住所',
            'building' => 'デフォルトビル',
        ]);
        $item = Item::factory()->create();

        $this->actingAs($user);

        $purchaseService = app(PurchaseService::class);

        $data = $purchaseService->getCheckoutData($item->id);

        $this->assertEquals('000-0000', $data['shippingPostCode']);
        $this->assertEquals('デフォルト住所', $data['shippingAddress']);
        $this->assertEquals('デフォルトビル', $data['shippingBuilding']);
        $this->assertNull($data['paymentMethod']);
        $this->assertArrayHasKey(1, $data['paymentMethods']);
        $this->assertArrayHasKey(2, $data['paymentMethods']);
    }

    #[Test]
    public function handle_stripe_webhookは該当する_purchaseが存在しない場合にfalseを返す()
    {
        $purchaseService = app(PurchaseService::class);

        $result = $purchaseService->handleStripeWebhook('not_existing_session_id', 'checkout.session.completed');

        $this->assertFalse($result);
    }

    #[Test]
    public function handle_stripe_webhookはカード払いで想定外イベントの場合はステータスを変更せずtrueを返す()
    {
        $sessionId = 'cs_test_unexpected_card';
        $purchase = Purchase::factory()->create([
            'payment_method' => Purchase::PAYMENT_METHOD_CREDIT,
            'status' => Purchase::STATUS_PENDING,
            'stripe_session_id' => $sessionId,
        ]);

        $purchaseService = app(PurchaseService::class);

        $result = $purchaseService->handleStripeWebhook($sessionId, 'checkout.session.expired');

        $this->assertTrue($result);
        $this->assertEquals(Purchase::STATUS_PENDING, $purchase->fresh()->status);
    }

    #[Test]
    public function handle_stripe_webhookはコンビニ払いで想定外イベントの場合はステータスを変更せずtrueを返す()
    {
        $sessionId = 'cs_test_unexpected_konbini';
        $purchase = Purchase::factory()->create([
            'payment_method' => Purchase::PAYMENT_METHOD_CONVENIENCE,
            'status' => Purchase::STATUS_PENDING,
            'stripe_session_id' => $sessionId,
        ]);

        $purchaseService = app(PurchaseService::class);

        $result = $purchaseService->handleStripeWebhook($sessionId, 'checkout.session.expired');

        $this->assertTrue($result);
        $this->assertEquals(Purchase::STATUS_PENDING, $purchase->fresh()->status);
    }

    #[Test]
    public function webhookの署名検証に失敗した場合は400エラーが返る()
    {
        $originalEnv = app()->environment();

        try {
            app()['env'] = 'production';

            $this->withHeaders([
                'Stripe-Signature' => 'invalid_signature',
            ])->postJson(route('webhooks.stripe'), [
                'type' => 'checkout.session.completed',
            ])
                ->assertStatus(400)
                ->assertExactJson(['error' => 'Invalid signature']);
        } finally {
            app()['env'] = $originalEnv;
        }
    }
}
