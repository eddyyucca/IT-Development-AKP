<?php

namespace Tests\Feature;

use App\Support\ApiDocs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DocsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_named_route_is_documented_and_vice_versa(): void
    {
        $actual = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => $r->getName() && str_starts_with($r->getActionName(), 'App\\Http\\Controllers'))->map->getName()->unique()->sort()->values()->all();
        $documented = collect(ApiDocs::documentedRouteNames())->sort()->values()->all();

        $this->assertSame([], array_values(array_diff($actual, $documented)), 'Route belum didokumentasikan di app/Support/ApiDocs.php');
        $this->assertSame([], array_values(array_diff($documented, $actual)), 'Dokumentasi menyebut route yang tidak ada');
    }

    public function test_documented_method_and_path_match_the_router(): void
    {
        foreach (ApiDocs::groups() as $g) {
            foreach ($g['items'] as [$method, $path, $name]) {
                if ($name === '—') {
                    continue;
                }
                $route = Route::getRoutes()->getByName($name);
                $this->assertNotNull($route, $name);
                $this->assertContains($method, $route->methods(), "$name: metode $method");
                $this->assertSame('/'.ltrim($path, '/'), '/'.ltrim($route->uri(), '/'), "$name: path");
            }
        }
    }

    public function test_page_renders_and_markdown_file_is_current(): void
    {
        $this->actingAsRole('member', '70', 'Pembaca');
        $this->get(route('docs'))->assertOk()->assertSee('REST / Endpoint')->assertSee('8126')->assertSee('/tugas/{task}/delegasi')->assertSee('PostgreSQL 18');
        $this->assertSame(ApiDocs::markdown(), file_get_contents(base_path('docs/API.md')), 'Jalankan: php artisan devflow:docs');
    }
}
