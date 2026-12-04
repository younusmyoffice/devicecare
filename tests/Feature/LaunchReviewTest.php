<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('requires a delivered purchase for a review and moderates one submission across channels', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    Sanctum::actingAs($user);
    $data = ['product_slug' => $product->slug, 'rating' => 4, 'comment' => 'Works well'];
    $this->postJson('/api/v1/reviews', $data)->assertUnprocessable();
    $order = Order::factory()->delivered()->for($user)->create();
    $order->items()->create(['product_id' => $product->id, 'title' => $product->title, 'qty' => 1, 'price' => $product->price, 'total' => $product->price]);
    $this->actingAs($user)->post('/laptops/'.$product->slug.'/reviews', $data)->assertSessionHasNoErrors()->assertRedirect();
    $this->postJson('/api/v1/reviews', $data)->assertUnprocessable();
    expect($product->reviews()->count())->toBe(1)->and($product->reviews()->firstOrFail()->is_approved)->toBeFalse();
});
