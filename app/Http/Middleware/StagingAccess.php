<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a staging site out of search engines and, optionally, behind HTTP
 * basic auth. No-op in production and local.
 */
class StagingAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $noindex = (bool) config('app.staging_noindex', false);
        $basicAuth = (bool) config('app.staging_basic_auth', false);

        if (! $noindex && ! $basicAuth) {
            return $next($request);
        }

        if ($basicAuth) {
            $user = (string) config('app.staging_basic_auth_user', 'devicecare');
            $password = (string) config('app.staging_basic_auth_password', '');

            $givenUser = (string) $request->getUser();
            $givenPassword = (string) $request->getPassword();

            if (blank($user) || blank($password) || ! hash_equals($user, $givenUser) || ! hash_equals($password, $givenPassword)) {
                return response('Staging access requires credentials.', 401, [
                    'WWW-Authenticate' => 'Basic realm="mydeviceservice staging"',
                ]);
            }
        }

        $response = $next($request);

        if ($noindex) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}
