<?php

use App\Models\User;

beforeEach(function () {
    $this->seed();
});

dataset('admin resources', [
    '/admin/tickets', '/admin/canned-replies', '/admin/sla-policies',
    '/admin/amc-contracts', '/admin/amc-plans', '/admin/areas', '/admin/banners', '/admin/brands',
    '/admin/business-quotes', '/admin/buyback-base-prices', '/admin/buyback-question-options',
    '/admin/buyback-questions', '/admin/buyback-requests', '/admin/certificates', '/admin/cities',
    '/admin/contact-messages', '/admin/coupons', '/admin/device-categories', '/admin/device-models',
    '/admin/enquiries', '/admin/faqs', '/admin/inventory-units', '/admin/invoices',
    '/admin/newsletter-subscribers', '/admin/notification-logs', '/admin/notification-templates',
    '/admin/orders', '/admin/pages', '/admin/partner-applications', '/admin/parts', '/admin/payments',
    '/admin/payouts', '/admin/pincodes', '/admin/post-categories', '/admin/posts', '/admin/product-units',
    '/admin/products', '/admin/purchases', '/admin/repair-jobs', '/admin/reviews',
    '/admin/reward-transactions', '/admin/scrap-items', '/admin/scrap-pickups', '/admin/scrap-rates',
    '/admin/service-prices', '/admin/services', '/admin/stock-movements', '/admin/suppliers',
    '/admin/testimonials', '/admin/time-slots', '/admin/users', '/admin/warranty-claims',
]);

dataset('admin create pages', [
    '/admin/amc-plans/create', '/admin/areas/create', '/admin/banners/create', '/admin/brands/create',
    '/admin/buyback-base-prices/create', '/admin/buyback-question-options/create',
    '/admin/buyback-questions/create', '/admin/cities/create', '/admin/coupons/create',
    '/admin/device-categories/create', '/admin/device-models/create', '/admin/faqs/create',
    '/admin/inventory-units/create', '/admin/pages/create', '/admin/parts/create', '/admin/pincodes/create',
    '/admin/post-categories/create', '/admin/posts/create', '/admin/product-units/create',
    '/admin/products/create', '/admin/purchases/create', '/admin/repair-jobs/create',
    '/admin/scrap-items/create', '/admin/scrap-rates/create', '/admin/service-prices/create',
    '/admin/services/create', '/admin/suppliers/create', '/admin/testimonials/create',
    '/admin/time-slots/create', '/admin/users/create',
]);

dataset('technician resources', ['/technician/parts', '/technician/repair-jobs']);
dataset('agent resources', ['/agent/buyback-requests', '/agent/scrap-pickups']);

it('redirects guests from an admin resource', function (string $path) {
    $this->get($path)->assertRedirect();
})->with('admin resources');

it('forbids customers from an admin resource', function (string $path) {
    $this->actingAs(User::where('phone', '9000000004')->firstOrFail());

    $this->get($path)->assertForbidden();
})->with('admin resources');

it('forbids technicians from an admin resource', function (string $path) {
    $this->actingAs(User::where('phone', '9000000002')->firstOrFail());

    $this->get($path)->assertForbidden();
})->with('admin resources');

it('redirects guests from an admin create page', function (string $path) {
    $this->get($path)->assertRedirect();
})->with('admin create pages');

it('forbids customers from an admin create page', function (string $path) {
    $this->actingAs(User::where('phone', '9000000004')->firstOrFail());

    $this->get($path)->assertForbidden();
})->with('admin create pages');

it('redirects guests from a technician resource', function (string $path) {
    $this->get($path)->assertRedirect();
})->with('technician resources');

it('forbids customers from a technician resource', function (string $path) {
    $this->actingAs(User::where('phone', '9000000004')->firstOrFail());

    $this->get($path)->assertForbidden();
})->with('technician resources');

it('forbids pickup agents from a technician resource', function (string $path) {
    $this->actingAs(User::where('phone', '9000000003')->firstOrFail());

    $this->get($path)->assertForbidden();
})->with('technician resources');

it('redirects guests from an agent resource', function (string $path) {
    $this->get($path)->assertRedirect();
})->with('agent resources');

it('forbids customers from an agent resource', function (string $path) {
    $this->actingAs(User::where('phone', '9000000004')->firstOrFail());

    $this->get($path)->assertForbidden();
})->with('agent resources');

it('forbids technicians from an agent resource', function (string $path) {
    $this->actingAs(User::where('phone', '9000000002')->firstOrFail());

    $this->get($path)->assertForbidden();
})->with('agent resources');

it('admits support agents to the inbox and denies configuration changes', function () {
    $agent = User::factory()->create();
    $agent->assignRole('support_agent');
    $this->actingAs($agent)->get('/admin/tickets')->assertOk();
    $this->get('/admin/sla-policies')->assertForbidden();
});
