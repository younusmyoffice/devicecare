<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('seeds roles, permissions and settings without demo accounts', function () {
    $this->seed(ProductionSeeder::class);

    foreach (['super_admin', 'admin', 'store_manager', 'technician', 'pickup_agent', 'customer'] as $role) {
        expect(Role::where('name', $role)->exists())->toBeTrue();
    }

    expect(Permission::where('name', 'users.manage')->exists())->toBeTrue()
        ->and(Role::findByName('super_admin')->hasPermissionTo('users.manage'))->toBeTrue()
        ->and(Role::findByName('admin')->hasPermissionTo('users.manage'))->toBeFalse()
        ->and(User::count())->toBe(0)
        ->and(Setting::where('key', 'brand.name')->exists())->toBeTrue();
});
