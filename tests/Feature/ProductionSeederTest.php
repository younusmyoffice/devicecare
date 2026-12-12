<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('seeds roles, permissions and settings without demo accounts', function () {
    config(['brand.email' => 'support@mydeviceservice.com']);
    $this->seed(ProductionSeeder::class);

    foreach (['super_admin', 'admin', 'store_manager', 'technician', 'pickup_agent', 'customer'] as $role) {
        expect(Role::where('name', $role)->exists())->toBeTrue();
    }

    expect(Permission::where('name', 'users.manage')->exists())->toBeTrue()
        ->and(Role::findByName('super_admin')->hasPermissionTo('users.manage'))->toBeTrue()
        ->and(Role::findByName('admin')->hasPermissionTo('users.manage'))->toBeFalse()
        ->and(User::count())->toBe(0)
        ->and(Setting::where('key', 'brand.name')->exists())->toBeTrue()
        ->and(Setting::where('key', 'brand.email')->value('value'))->toBe('support@mydeviceservice.com');
});

it('publishes the legal pages the footer links to, flagged for legal review', function () {
    $this->seed(ProductionSeeder::class);

    foreach (['terms', 'privacy-policy', 'refund-policy', 'warranty', 'shipping-policy', 'cancellation-policy', 'ewaste-policy', 'buyback-terms'] as $slug) {
        $page = Page::where('slug', $slug)->first();

        expect($page)->not->toBeNull()
            ->and($page->is_published)->toBeTrue()
            ->and($page->needs_legal_review)->toBeTrue();

        $this->get('/'.$slug)->assertSuccessful();
    }

    expect(Page::where('slug', 'refund-policy')->value('title'))->toBe('Refund Policy')
        ->and(Page::where('slug', 'shipping-policy')->value('title'))->toBe('Service Delivery Policy');
});

it('preserves reviewed legal text and only corrects old placeholder titles', function () {
    $this->seed(ProductionSeeder::class);

    Page::where('slug', 'refund-policy')->update([
        'title' => 'Refund Policy',
        'body' => '<p>Lawyer-approved refund terms.</p>',
        'needs_legal_review' => false,
    ]);
    Page::where('slug', 'shipping-policy')->update([
        'title' => 'Shipping & Delivery Policy',
        'body' => '<p>Lawyer-approved delivery terms.</p>',
        'needs_legal_review' => false,
    ]);

    $this->seed(ProductionSeeder::class);

    expect(Page::where('slug', 'refund-policy')->value('body'))->toBe('<p>Lawyer-approved refund terms.</p>')
        ->and(Page::where('slug', 'shipping-policy')->value('title'))->toBe('Service Delivery Policy')
        ->and(Page::where('slug', 'shipping-policy')->value('body'))->toBe('<p>Lawyer-approved delivery terms.</p>')
        ->and(Page::where('slug', 'shipping-policy')->value('needs_legal_review'))->toBeFalsy();
});
