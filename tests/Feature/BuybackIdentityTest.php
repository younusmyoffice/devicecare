<?php

use App\Models\BuybackRequest;
use App\Models\User;
use App\Services\SupportPrivacy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('stores a validated buyback identity privately and removes it on customer erasure', function () {
    $this->seed();
    Storage::fake('identity');
    $customer = User::factory()->create();
    $record = BuybackRequest::factory()->for($customer)->create();
    $url = '/staff/buybacks/'.$record->code.'/identity';
    $this->actingAs($customer)->get($url)->assertForbidden();
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());
    $this->post($url, ['proof' => UploadedFile::fake()->create('wrong.txt', 3, 'text/plain')])->assertSessionHasErrors('proof');
    $this->post($url, ['proof' => UploadedFile::fake()->image('proof.jpg')])->assertRedirect();
    $path = $record->fresh()->id_proof_path;
    Storage::disk('identity')->assertExists($path);
    $this->get($url)->assertOk()->assertDownload();
    app(SupportPrivacy::class)->anonymise($customer);
    Storage::disk('identity')->assertMissing($path);
    expect($record->fresh()->id_proof_path)->toBeNull();
});

it('prunes proofs for closed buybacks after the configured retention period', function () {
    Storage::fake('identity');
    config(['brand.proof_retention_days' => 10]);
    foreach ([11, 9] as $days) {
        $record = BuybackRequest::factory()->paid()->create(['id_proof_path' => 'test-'.$days.'.pdf']);
        Storage::disk('identity')->put($record->id_proof_path, 'fixture');
        BuybackRequest::whereKey($record)->update(['updated_at' => now()->subDays($days)]);
    }
    $this->artisan('buyback:prune-proofs')->assertSuccessful();
    Storage::disk('identity')->assertMissing('test-11.pdf');
    Storage::disk('identity')->assertExists('test-9.pdf');
});
