<?php

namespace App\Services;

use App\Models\NotificationTemplate;
use App\Models\SlaPolicy;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SupportConfiguration
{
    public static function install(): void
    {
        $manage = Permission::findOrCreate('support.manage', 'web');
        $configure = Permission::findOrCreate('support.configure', 'web');
        $agent = Role::findOrCreate('support_agent', 'web');
        $agent->givePermissionTo($manage);
        foreach (['repair.view', 'order.view'] as $permission) {
            $agent->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        foreach (['admin', 'super_admin'] as $role) {
            Role::findOrCreate($role, 'web')->givePermissionTo($manage, $configure);
        }
        foreach (['low' => [480, 1920], 'normal' => [240, 960], 'high' => [60, 480], 'urgent' => [30, 240]] as $priority => [$first, $resolve]) {
            SlaPolicy::firstOrCreate(['priority' => $priority], ['response_minutes' => $first, 'resolution_minutes' => $resolve]);
        }
        foreach (['new' => 'opened', 'assigned' => 'assigned', 'reply' => 'updated', 'resolved' => 'resolved', 'overdue' => 'overdue'] as $key => $label) {
            foreach (['email', 'sms', 'whatsapp'] as $channel) {
                NotificationTemplate::firstOrCreate(['key' => 'ticket_'.$key, 'channel' => $channel], [
                    'subject' => brand('name').' ticket {{code}}', 'body' => brand('name').' support ticket {{code}} is '.$label.'.',
                ]);
            }
        }
    }
}
