<?php

use App\Filament\Admin\Resources\Coupons\CouponResource;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Filament\Admin\Resources\Payouts\PayoutResource;
use App\Filament\Admin\Resources\Products\ProductResource;
use App\Filament\Admin\Resources\RepairJobs\RepairJobResource;
use App\Filament\Admin\Resources\Tickets\TicketResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\RepairJob;
use App\Models\User;
use Filament\Facades\Filament;

/*
|--------------------------------------------------------------------------
| Permission matrix
|--------------------------------------------------------------------------
|
| Roles: super_admin, admin, store_manager, technician, pickup_agent,
| customer and guest. Anything not explicitly granted is denied.
|
*/

function staffWithRole(string $role): User
{
    $user = User::factory()->create(['type' => 'staff']);
    $user->assignRole($role);

    return $user;
}

dataset('panel permissions', [
    'super_admin' => [
        'super_admin',
        [
            'admin/users', 'admin/settings', 'admin/payment-settings', 'admin/branding-settings',
            'admin/payouts', 'admin/pages', 'admin/coupons', 'admin/reports',
            'admin/repair-jobs', 'admin/orders', 'admin/products', 'admin/scrap-pickups',
            'admin/buyback-requests', 'admin/bulk-data',
        ],
        [],
    ],
    'admin' => [
        'admin',
        [
            'admin/settings', 'admin/payment-settings', 'admin/branding-settings',
            'admin/payouts', 'admin/pages', 'admin/coupons', 'admin/reports',
            'admin/repair-jobs', 'admin/orders', 'admin/products', 'admin/scrap-pickups',
            'admin/buyback-requests', 'admin/bulk-data',
        ],
        ['admin/users'],
    ],
    'store_manager' => [
        'store_manager',
        [
            'admin/repair-jobs', 'admin/orders', 'admin/products', 'admin/scrap-pickups',
            'admin/buyback-requests', 'admin/reports', 'admin/bulk-data',
        ],
        [
            'admin/users', 'admin/settings', 'admin/payment-settings', 'admin/branding-settings',
            'admin/payouts', 'admin/pages', 'admin/coupons',
        ],
    ],
    'technician' => ['technician', [], [
        'admin/users', 'admin/settings', 'admin/repair-jobs', 'admin/orders', 'admin/products', 'admin/reports',
    ]],
    'pickup_agent' => ['pickup_agent', [], [
        'admin/users', 'admin/settings', 'admin/scrap-pickups', 'admin/buyback-requests', 'admin/orders',
    ]],
    'customer' => ['customer', [], [
        'admin/users', 'admin/settings', 'admin/repair-jobs', 'admin/orders', 'admin/products', 'admin/reports',
    ]],
]);

beforeEach(function () {
    $this->seed();
});

it('grants only the panel resources the role is allowed', function (string $role, array $allowed, array $denied) {
    $user = $role === 'super_admin'
        ? User::where('phone', '9000000001')->firstOrFail()
        : staffWithRole($role);

    $this->actingAs($user);

    foreach ($allowed as $path) {
        $this->get('/'.$path)->assertSuccessful();
    }

    foreach ($denied as $path) {
        $this->get('/'.$path)->assertForbidden();
    }
})->with('panel permissions');

it('sends guests to the panel login for every admin resource', function () {
    foreach (['admin/users', 'admin/orders', 'admin/repair-jobs', 'admin/reports'] as $path) {
        $this->get('/'.$path)->assertRedirect();
    }
});

it('maps every admin resource to a declared permission', function () {
    $known = [
        'repair.view', 'repair.assign', 'repair.quote', 'repair.update',
        'order.view', 'order.ship', 'order.refund',
        'buyback.view', 'buyback.inspect', 'buyback.pay',
        'scrap.view', 'scrap.weigh', 'scrap.pay',
        'catalog.manage', 'content.manage', 'settings.manage', 'reports.view',
        'users.manage', 'finance.manage', 'support.manage', 'support.configure',
    ];

    $resources = Filament::getPanel('admin')->getResources();

    expect(count($resources))->toBeGreaterThanOrEqual(49);

    $models = [];

    foreach ($resources as $resource) {
        expect($known)->toContain($resource::permission());
        $models[] = $resource::getModel();
    }

    expect(array_unique($models))->toHaveCount(count($models));
});

it('maps sensitive resources to their own permission', function () {
    expect(UserResource::permission())->toBe('users.manage')
        ->and(PayoutResource::permission())->toBe('finance.manage')
        ->and(ProductResource::permission())->toBe('catalog.manage')
        ->and(RepairJobResource::permission())->toBe('repair.view')
        ->and(CouponResource::permission())->toBe('content.manage');
});

it('lets only super_admin open user management', function () {
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());
    expect(UserResource::canViewAny())->toBeTrue();

    $this->actingAs(staffWithRole('admin'));
    expect(UserResource::canViewAny())->toBeFalse()
        ->and(UserResource::canCreate())->toBeFalse();

    $this->actingAs(staffWithRole('store_manager'));
    expect(UserResource::canViewAny())->toBeFalse();
});

it('gives store managers catalog rights but not content or finance rights', function () {
    $this->actingAs(staffWithRole('store_manager'));

    expect(ProductResource::canViewAny())->toBeTrue()
        ->and(ProductResource::canCreate())->toBeTrue()
        ->and(RepairJobResource::canViewAny())->toBeTrue()
        ->and(CouponResource::canViewAny())->toBeFalse()
        ->and(PayoutResource::canViewAny())->toBeFalse()
        ->and(UserResource::canViewAny())->toBeFalse();
});

it('lets each role reach only its own panels', function () {
    $panels = ['admin', 'technician', 'agent'];

    $expected = [
        'super_admin' => ['admin' => true, 'technician' => true, 'agent' => true],
        'admin' => ['admin' => true, 'technician' => true, 'agent' => true],
        'support_agent' => ['admin' => true, 'technician' => false, 'agent' => false],
        'store_manager' => ['admin' => true, 'technician' => false, 'agent' => false],
        'technician' => ['admin' => false, 'technician' => true, 'agent' => false],
        'pickup_agent' => ['admin' => false, 'technician' => false, 'agent' => true],
        'customer' => ['admin' => false, 'technician' => false, 'agent' => false],
    ];

    foreach ($expected as $role => $access) {
        $user = $role === 'super_admin'
            ? User::where('phone', '9000000001')->firstOrFail()
            : staffWithRole($role);

        foreach ($panels as $panel) {
            expect($user->canAccessPanel(Filament::getPanel($panel)))->toBe(
                $access[$panel],
                "{$role} access to the {$panel} panel"
            );
        }
    }
});

it('never lets a deactivated staff member into a panel', function () {
    $admin = staffWithRole('admin');
    $admin->update(['is_active' => false]);

    expect($admin->fresh()->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
});

it('allows the support inbox and read-only repair and order lists for support agents', function () {
    $this->actingAs(staffWithRole('support_agent'));
    expect(TicketResource::canViewAny())->toBeTrue()
        ->and(RepairJobResource::canViewAny())->toBeTrue()
        ->and(RepairJobResource::canCreate())->toBeFalse()
        ->and(OrderResource::canCreate())->toBeFalse()
        ->and(UserResource::canViewAny())->toBeFalse();
});

it('lets support agents open repair records without changing them', function () {
    $support = staffWithRole('support_agent');
    $job = RepairJob::factory()->create();

    $this->actingAs($support);

    expect($support->can('view', $job))->toBeTrue()
        ->and(RepairJobResource::canEdit($job))->toBeFalse()
        ->and(RepairJobResource::canDelete($job))->toBeFalse();
});

it('shows repair actions only to roles with the matching permission', function () {
    $job = RepairJob::factory()->create(['status' => 'diagnosed']);

    $this->actingAs(staffWithRole('support_agent'));
    $this->get('/admin/repair-jobs')
        ->assertOk()
        ->assertDontSee('Send quote')
        ->assertDontSee('Update status');

    $this->actingAs(staffWithRole('store_manager'));
    $this->get('/admin/repair-jobs')
        ->assertOk()
        ->assertSee('Assign')
        ->assertDontSee('Send quote')
        ->assertDontSee('Update status');
    expect(RepairJobResource::canEdit($job))->toBeFalse();

    $this->actingAs(staffWithRole('admin'));
    $this->get('/admin/repair-jobs')
        ->assertOk()
        ->assertSee('Assign')
        ->assertSee('Update status');
    expect(RepairJobResource::canEdit($job))->toBeTrue();
});
