<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_and_seed()
    {
        $this->seed(MenuSeeder::class);
        foreach (['/', '/contact', '/about', '/admin/products/create', '/manifest.webmanifest'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->getJson('/menu.json')->assertJsonCount(64, 'products')->assertJsonPath('categories.7.name', 'متفرقه');
    }

    public function test_admin_operations()
    {
        $this->getJson('/manage/feedback')->assertForbidden();
        $this->postJson('/manage/categories', [])->assertForbidden();
        $user = User::factory()->create(['admin' => true]);
        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $this->getJson('/session')->assertJsonPath('admin', true);
        $this->postJson('/manage/brand', ['fa' => 'تست', 'en' => 'test'])->assertOk();
        $this->postJson('/manage/categories', ['name' => 'تست', 'icon' => 'tea'])->assertOk();
        $item = ['name' => 'قهوه سرد', 'category_id' => 1, 'price' => 125, 'discount' => 25, 'slug' => null];
        $this->postJson('/manage/products', $item)->assertOk();
        $this->postJson('/manage/products', $item)->assertJsonPath('slug', 'قهوه-سرد-2');
        $this->deleteJson('/manage/categories/1')->assertUnprocessable();
        $this->post('/manage/products/1', $item + ['photos' => ['f0' => UploadedFile::fake()->image('a.jpg'), 'f1' => UploadedFile::fake()->image('b.png')], 'gallery' => ['f1', 'f0']], ['Accept' => 'application/json'])->assertOk();
        $paths = json_decode(DB::table('products')->find(1)->images);
        $this->assertCount(2, $paths);
        $this->assertFileExists(public_path($paths[0]));
        $this->deleteJson('/manage/products/1')->assertOk();
        $this->assertFileDoesNotExist(public_path($paths[0]));
        $this->deleteJson('/manage/products/2')->assertOk();
        $this->deleteJson('/manage/categories/1')->assertOk();
        $this->postJson('/manage/logout')->assertOk();
        $this->getJson('/manage/feedback')->assertForbidden();
    }

    public function test_feedback()
    {
        $this->get('/captcha')->assertOk()->assertHeader('Content-Type', 'image/png');
        $msg = ['phone' => '09120000000', 'email' => 'test@example.org', 'message' => 'نظر تست', 'captcha' => 'abcd'];
        $this->withSession(['challenge' => ['ABCD', time()]])->postJson('/feedback', $msg)->assertOk();
        $this->postJson('/feedback', $msg)->assertUnprocessable();
        $this->assertDatabaseCount('feedback', 1);
        $this->actingAs(User::factory()->create(['admin' => true]))->getJson('/manage/feedback')->assertJsonPath('0.message','نظر تست');
    }
}
