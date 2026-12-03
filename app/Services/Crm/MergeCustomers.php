<?php

namespace App\Services\Crm;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MergeCustomers
{
    public function merge(User $actor, int $sourceId, int $targetId): void
    {
        abort_unless($actor->is_active && $actor->hasRole('super_admin'), 403);
        DB::transaction(function () use ($actor, $sourceId, $targetId) {
            $users = User::customers()->whereKey([$sourceId, $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $users->get($sourceId);
            $target = $users->get($targetId);
            if ($users->count() !== 2 || ! $source || ! $target || $source->roles()->whereNotIn('name', ['customer', 'business_customer'])->exists() || $target->roles()->whereNotIn('name', ['customer', 'business_customer'])->exists() || ! $this->sameContact($source, $target)) {
                throw ValidationException::withMessages(['destination' => 'Choose two customer accounts with a matching phone or email.']);
            }
            $tags = DB::table('customer_tag_user')->where('user_id', $sourceId);
            foreach ($tags->pluck('customer_tag_id') as $tag) {
                DB::table('customer_tag_user')->insertOrIgnore(['customer_tag_id' => $tag, 'user_id' => $targetId]);
            }
            $tags->delete();
            if ($target->addresses()->where('is_default', true)->exists()) {
                $source->addresses()->update(['is_default' => false]);
            }
            $targetCart = DB::table('carts')->where('user_id', $targetId)->first();
            if ($targetCart) {
                foreach (DB::table('carts')->where('user_id', $sourceId)->get() as $cart) {
                    foreach (DB::table('cart_items')->where('cart_id', $cart->id)->get() as $item) {
                        $existing = DB::table('cart_items')->where(['cart_id' => $targetCart->id, 'product_id' => $item->product_id]);
                        if ($existing->increment('qty', $item->qty) === 0) {
                            DB::table('cart_items')->where('id', $item->id)->update(['cart_id' => $targetCart->id]);
                        }
                    }
                    DB::table('carts')->where('id', $cart->id)->delete();
                }
            }
            foreach (['addresses', 'orders', 'repair_jobs', 'warranty_claims', 'carts', 'reviews', 'reward_transactions', 'amc_contracts', 'buyback_requests', 'scrap_pickups', 'business_quotes', 'partner_applications', 'notification_logs', 'push_subscriptions', 'ai_conversations', 'tickets', 'customer_activities', 'leads', 'crm_follow_ups'] as $table) {
                DB::table($table)->where('user_id', $sourceId)->update(['user_id' => $targetId]);
            }
            DB::table('ticket_messages')->where('author_id', $sourceId)->update(['author_id' => $targetId]);
            DB::table('leads')->where('converted_customer_id', $sourceId)->update(['converted_customer_id' => $targetId]);
            DB::table('users')->where('referred_by_id', $sourceId)->where('id', '!=', $targetId)->update(['referred_by_id' => $targetId]);
            DB::table('invoices')->where(['invoiceable_type' => User::class, 'invoiceable_id' => $sourceId])->update(['invoiceable_id' => $targetId]);
            DB::table('sessions')->where('user_id', $sourceId)->delete();
            $source->tokens()->delete();
            $target->forceFill(['reward_points' => $target->reward_points + $source->reward_points, 'referred_by_id' => $target->referred_by_id === $sourceId ? null : $target->referred_by_id])->save();
            $source->forceFill(['is_active' => false, 'reward_points' => 0, 'remember_token' => null])->save();
            $source->delete();
            activity()->causedBy($actor)->performedOn($target)->withProperties(['source_user_id' => $sourceId])->log('Duplicate customer merged');
        });
    }

    private function sameContact(User $source, User $target): bool
    {
        $phone = function (?string $value): string {
            $digits = preg_replace('/\D/', '', (string) $value);

            return strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : $digits;
        };
        $a = $phone($source->phone);

        return ($a !== '' && $a === $phone($target->phone))
            || ($source->email && strtolower(trim($source->email)) === strtolower(trim((string) $target->email)));
    }
}
