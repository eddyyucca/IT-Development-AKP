<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Services\QuickAddParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickAddParserTest extends TestCase
{
    use RefreshDatabase;

    private ?Project $project = null;

    private function parse(string $t): array
    {
        if (! $this->project) {
            $this->project = $this->makeProject($this->makeUser('Andi Admin', 'admin'));
            $this->project->labels()->create(['name' => 'Urgent fix', 'color' => '#111111']);
            $this->project->labels()->create(['name' => 'api', 'color' => '#111111']);
        }

        return (new QuickAddParser)->parse($t, $this->project);
    }

    public function test_plain_title_is_untouched(): void
    {
        $r = $this->parse('Perbaiki halaman login');
        $this->assertSame('Perbaiki halaman login', $r['title']);
        $this->assertNull($r['assignee_id']);
        $this->assertNull($r['due_date']);
    }

    public function test_dates_hours_points_priority(): void
    {
        $r = $this->parse('Rapikan #api minggu depan !mendesak 2,5 poin 4 jam');
        $this->assertSame('Rapikan', $r['title']);
        $this->assertSame(today()->addWeek()->toDateString(), $r['due_date']);
        $this->assertSame('urgent', $r['priority']);
        $this->assertSame(2.5, $r['story_points']);
        $this->assertSame(4.0, $r['estimate_hours']);
        $this->assertCount(1, $r['label_ids']);
    }

    public function test_explicit_dates_and_unknown_tokens_stay_in_title(): void
    {
        $this->assertSame('2027-03-09', $this->parse('Rilis 09/03/2027')['due_date']);
        $this->assertSame('2026-12-31', $this->parse('Tutup buku 2026-12-31')['due_date']);
        $r = $this->parse('Cek @tidakada #takdikenal !aneh');
        $this->assertSame('Cek @tidakada #takdikenal !aneh', $r['title']);
        $this->assertNull($r['due_date'] ?? null);
        $this->assertNull($this->parse('Tanggal 31/02')['due_date']);   // tanggal mustahil tidak dibaca
        $this->assertSame(today()->next(5)->toDateString(), $this->parse('Kirim jumat')['due_date']);
    }
}
