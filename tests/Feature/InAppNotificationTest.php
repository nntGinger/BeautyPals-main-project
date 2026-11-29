<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Settlement;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class InAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_service_persists_unread_notification_with_metadata(): void
    {
        $user = User::factory()->create();
        $notification = app(NotificationService::class)->notify($user, 'order_placed', 'New order', 'Check your orders', [
            'title' => 'Ignored title',
            'vendor_order_id' => 42,
        ]);

        $this->assertDatabaseHas('notifications', ['id' => $notification->id, 'user_id' => $user->id, 'type' => 'order_placed', 'read_at' => null]);
        $this->assertSame([
            'title' => 'New order',
            'message' => 'Check your orders',
            'vendor_order_id' => 42,
        ], $notification->fresh()->data);
    }

    public function test_guest_cannot_use_notification_endpoints(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->getJson(route('notifications.index'))->assertUnauthorized();
        $this->getJson(route('notifications.unread-count'))->assertUnauthorized();
        $this->patchJson(route('notifications.read', 1))->assertUnauthorized();
    }

    public function test_users_only_see_and_mark_their_own_notifications_and_keep_the_first_read_time(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $service = app(NotificationService::class);
        $owned = $service->notify($user, 'order_placed', 'Own notification', 'Own message');
        $foreign = $service->notify($other, 'order_placed', 'Private notification', 'Private message');
        $legacy = $user->userNotifications()->create([
            'type' => 'welcome',
            'data' => ['title' => 'Legacy notification', 'message' => 'Legacy message'],
        ]);

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()
            ->assertSee('Own notification')->assertSee('Legacy message')->assertDontSee('Private notification');
        $this->getJson(route('notifications.index'))->assertOk()
            ->assertJsonPath('unread_count', 2)->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $legacy->id);
        $this->patchJson(route('notifications.read', $foreign))->assertNotFound();
        $this->assertNull($foreign->fresh()->read_at);
        $this->patchJson(route('notifications.read', $owned))->assertOk()->assertJsonPath('data.id', $owned->id);
        $readAt = $owned->fresh()->read_at;
        $this->assertNotNull($readAt);
        $this->travel(1)->minutes();
        $this->patchJson(route('notifications.read', $owned))->assertOk();
        $this->assertTrue($readAt->equalTo($owned->fresh()->read_at));
        $this->getJson(route('notifications.unread-count'))->assertOk()->assertExactJson(['unread_count' => 1]);
        $this->patch(route('notifications.read', $legacy))->assertRedirect(route('notifications.index'));
        $this->getJson(route('notifications.unread-count'))->assertOk()->assertExactJson(['unread_count' => 0]);
    }

    public function test_approving_a_product_notifies_the_owner_once(): void
    {
        Storage::fake('public');
        $product = Product::factory()->pending()->create();
        Sku::factory()->for($product)->create(['price' => 100000]);
        $path = 'products/test.png';
        $pixel = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jTl8AAAAASUVORK5CYII=');
        Storage::disk('public')->put($path, $pixel);
        $product->images()->create(['path' => $path, 'sort' => 1]);
        $ingredient = Ingredient::query()->create(['inci_name' => 'Aqua', 'display_name' => 'Water']);
        $product->ingredients()->attach($ingredient, ['position' => 1]);

        $this->actingAs(User::factory()->admin()->create());
        $url = route('admin.products.approve', $product);
        $this->post($url)->assertRedirect(route('admin.products.show', $product))->assertSessionHasNoErrors();
        $this->assertSame('approved', $product->fresh()->status);
        $this->postJson($url)->assertUnprocessable();
        $this->assertDatabaseCount('notifications', 1);
        $notification = $product->vendor->owner->userNotifications()->sole();
        $this->assertSame('product_approved', $notification->type);
        $this->assertSame($product->id, $notification->data['product_id']);
    }

    public function test_settlement_notifies_only_when_paid_and_rolls_back_with_parent_transaction(): void
    {
        $vendor = Vendor::factory()->approved()->create();
        $settlement = Settlement::query()->create([
            'vendor_id' => $vendor->id,
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('notifications', 0);

        try {
            DB::transaction(function () use ($settlement): void {
                $settlement->update(['status' => 'paid']);
                throw new RuntimeException('Abort settlement');
            });
            $this->fail('Expected transaction to abort.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Abort settlement', $exception->getMessage());
        }
        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame('pending', $settlement->refresh()->status);
        $settlement->update(['status' => 'paid', 'paid_at' => now()]);
        $settlement->update(['status' => 'paid', 'paid_at' => now()->addMinute()]);
        $this->assertDatabaseCount('notifications', 1);
        $notification = $vendor->owner->userNotifications()->sole();
        $this->assertSame('settlement_paid', $notification->type);
        $this->assertSame($settlement->id, $notification->data['settlement_id']);
    }
}
