<?php

namespace App\Providers;

use App\Support\CurrentUser;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentUser::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // MAIL_MAILER=akpmail: kirim lewat layanan AKP Mail (MAILSVC_URL + MAILSVC_TOKEN).
        \Illuminate\Support\Facades\Mail::extend('akpmail', fn () => new \App\Mail\AkpMailTransport((string) config('services.akpmail.url'), (string) config('services.akpmail.token')));

        // Hanya lokal: masuk tanpa Portal untuk mencoba aplikasi.
        //   /dev-login?role=admin|manager|member|viewer&as=nama   ("as" membuat beberapa pengguna uji berbeda)
        if ($this->app->environment('local') && filter_var(env('DEVFLOW_LOCAL_LOGIN', false), FILTER_VALIDATE_BOOL)) {
            config(['sso.except' => [...config('sso.except', []), 'dev-login']]);
            Route::middleware('web')->get('dev-login', function (\Illuminate\Http\Request $request, \Akp\PortalSso\PortalSession $portal) {
                $role = in_array($request->query('role'), ['admin', 'manager', 'member', 'viewer'], true) ? $request->query('role') : 'admin';
                $as = preg_replace('/[^a-z0-9]/', '', strtolower((string) $request->query('as', $role))) ?: $role;
                $portal->start(['sub' => 'local-'.$as, 'usr' => $as, 'emp' => null, 'name' => ucfirst($as), 'email' => $as.'@example.test', 'role' => $role, 'level' => $role === 'admin' ? 100 : 50, 'admin' => $role === 'admin']);

                return redirect('/');
            });
        }
    }
}
