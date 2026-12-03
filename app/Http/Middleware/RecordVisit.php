<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RecordVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->acceptsHtml() && ! $request->is('admin*', 'agent*', 'technician*', 'livewire*', 'api*', 'up', 'storage/*', 'build/*') && ! $request->session()->has('crm_visit')) {
            $id = (string) Str::uuid();
            DB::table('crm_visits')->insert(['visit' => $id, 'city_id' => $request->user()?->city_id, 'created_at' => now()]);
            $request->session()->put('crm_visit', $id);
        }

        return $next($request);
    }
}
