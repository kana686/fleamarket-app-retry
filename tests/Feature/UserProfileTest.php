<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    private function validProfileData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'テスト太郎',
            'post_code' => '123-4567',
            'address' => '東京都渋谷区',
            'building' => 'コーポ101',
        ], $overrides);
    }

    #[Test]
    public function プロフィールページで必要な情報が取得できる()
    {
        $me = User::factory()->create([
            'name' => 'テスト太郎',
            'img_url' => 'profiles/test_image.jpg',
        ]);

        $mySellItem = Item::factory()->create(['user_id' => $me->id, 'name' => '出品した腕時計']);

        $otherSeller = User::factory()->create();
        $othersItem = Item::factory()->create(['user_id' => $otherSeller->id, 'name' => '購入したバッグ']);

        Purchase::create([
            'user_id' => $me->id,
            'item_id' => $othersItem->id,
            'post_code' => '000-0000',
            'address' => '住所',
            'payment_method' => 1,
            'status' => Purchase::STATUS_COMPLETED,
        ]);

        $this->actingAs($me)
            ->get(route('mypage'))
            ->assertStatus(200)
            ->assertSee('テスト太郎')
            ->assertSee('test_image.jpg')
            ->assertSee('出品した腕時計')
            ->assertDontSee('購入したバッグ');

        $this->actingAs($me)
            ->get(route('mypage', ['tab' => 'buy']))
            ->assertStatus(200)
            ->assertSee('購入したバッグ')
            ->assertDontSee('出品した腕時計');
    }

    #[Test]
    public function プロフィール編集画面に初期値が正しく表示される()
    {
        $user = User::factory()->create([
            'name' => 'テスト太郎',
            'post_code' => '123-4567',
            'address' => '東京都渋谷区',
            'building' => 'コーポ101',
        ]);

        $response = $this->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertStatus(200)
            ->assertSee('value="テスト太郎"', false)
            ->assertSee('value="123-4567"', false)
            ->assertSee('value="東京都渋谷区"', false)
            ->assertSee('value="コーポ101"', false);
    }

    #[Test]
    public function バリデーションエラー_name_post_code_addressが未入力の場合はエラーになる()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData([
                'name' => '',
                'post_code' => '',
                'address' => '',
            ]))
            ->assertSessionHasErrors([
                'name' => 'お名前を入力してください',
                'post_code' => '郵便番号を入力してください',
                'address' => '住所を入力してください',
            ]);
    }

    #[Test]
    public function バリデーションエラー_nameが21文字以上の場合はエラーになる()
    {
        $user = User::factory()->create();
        $tooLongName = str_repeat('あ', 21);

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['name' => $tooLongName]))
            ->assertSessionHasErrors(['name' => 'お名前は20文字以内で入力してください']);
    }

    #[Test]
    public function バリデーションエラー_post_codeがハイフンあり8桁形式でない場合はエラーになる()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['post_code' => '1234567']))
            ->assertSessionHasErrors(['post_code' => '郵便番号はハイフンありの8桁（例: 000-0000）で入力してください']);

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['post_code' => '123-456']))
            ->assertSessionHasErrors(['post_code' => '郵便番号はハイフンありの8桁（例: 000-0000）で入力してください']);
    }

    #[Test]
    public function バリデーションエラー_addressとbuildingが256文字以上の場合はエラーになる()
    {
        $user = User::factory()->create();
        $tooLongText = str_repeat('a', 256);

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['address' => $tooLongText]))
            ->assertSessionHasErrors(['address' => '住所は255文字以内で入力してください']);

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['building' => $tooLongText]))
            ->assertSessionHasErrors(['building' => '建物名は255文字以内で入力してください']);
    }

    #[Test]
    public function バリデーションエラー_img_urlが画像以外のファイルの場合はエラーになる()
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $textFile = UploadedFile::fake()->create('profile.txt', 10, 'text/plain');

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['img_url' => $textFile]))
            ->assertSessionHasErrors(['img_url' => '画像ファイルをアップロードしてください']);
    }

    #[Test]
    public function バリデーションエラー_img_urlがjpegまたはpng以外の拡張子の場合はエラーになる()
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $gifImage = UploadedFile::fake()->image('profile.gif');

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['img_url' => $gifImage]))
            ->assertSessionHasErrors(['img_url' => '画像はjpegまたはpng形式でアップロードしてください']);
    }

    #[Test]
    public function buildingとimg_urlが未入力でも必須項目と形式が正しければバリデーションを通過する()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'テスト太郎',
                'post_code' => '123-4567',
                'address' => '東京都渋谷区',
                'building' => null,
                'img_url' => null,
            ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(route('mypage'));
    }

    #[Test]
    public function プロフィールを正常に更新するとusersテーブルが更新されマイページへリダイレクトされる()
    {
        $user = User::factory()->create([
            'name' => '更新前太郎',
            'post_code' => '000-0000',
            'address' => '更新前住所',
            'building' => '更新前建物',
        ]);

        $response = $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData([
                'name' => '更新後太郎',
                'post_code' => '987-6543',
                'address' => '更新後住所',
                'building' => '更新後建物',
            ]));

        $response->assertRedirect(route('mypage'));
        $response->assertSessionHas('success', 'プロフィールを更新しました。');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => '更新後太郎',
            'post_code' => '987-6543',
            'address' => '更新後住所',
            'building' => '更新後建物',
        ]);
    }

    #[Test]
    public function 初回ログイン時にプロフィールを更新すると商品一覧へリダイレクトされセッションから初回ログインフラグが消える()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['is_first_login' => true])
            ->patch(route('profile.update'), $this->validProfileData());

        $response->assertRedirect(route('items.index'));
        $response->assertSessionHas('success', 'プロフィールを登録しました。');
        $response->assertSessionMissing('is_first_login');

        $secondResponse = $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData());

        $secondResponse->assertRedirect(route('mypage'));
        $secondResponse->assertSessionHas('success', 'プロフィールを更新しました。');
    }

    #[Test]
    public function 新しい画像をアップロードすると保存され既存の画像は削除される()
    {
        Storage::fake('public');

        $oldImagePath = 'profiles/old_image.jpg';
        Storage::disk('public')->put($oldImagePath, 'dummy-content');

        $user = User::factory()->create(['img_url' => $oldImagePath]);

        $newImage = UploadedFile::fake()->image('new_image.jpg');

        $response = $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData(['img_url' => $newImage]));

        $response->assertRedirect(route('mypage'));

        $user->refresh();

        Storage::disk('public')->assertExists($user->img_url);
        Storage::disk('public')->assertMissing($oldImagePath);
        $this->assertNotEquals($oldImagePath, $user->img_url);
    }

    #[Test]
    public function img_urlを送信しない場合は既存の画像が維持される()
    {
        Storage::fake('public');

        $existingImagePath = 'profiles/existing_image.jpg';
        Storage::disk('public')->put($existingImagePath, 'dummy-content');

        $user = User::factory()->create(['img_url' => $existingImagePath]);

        $response = $this->actingAs($user)
            ->patch(route('profile.update'), $this->validProfileData());

        $response->assertRedirect(route('mypage'));

        $user->refresh();

        $this->assertSame($existingImagePath, $user->img_url);
        Storage::disk('public')->assertExists($existingImagePath);
    }
}
