<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Impor tugas massal dari CSV (sampai 1.000 baris). Baris yang valid diimpor; yang salah dilaporkan per baris. */
class ImportController extends Controller
{
    private const MAX_ROWS = 1000;

    private const ALIASES = [
        'title' => ['judul', 'title', 'nama', 'tugas'], 'type' => ['tipe', 'type'], 'priority' => ['prioritas', 'priority'], 'assignee' => ['assignee', 'penerima', 'ditugaskan'],
        'column' => ['kolom', 'column', 'status'], 'points' => ['poin', 'points', 'story point', 'sp'], 'hours' => ['jam', 'hours', 'estimasi'], 'start' => ['mulai', 'start', 'start_date'],
        'due' => ['due', 'tenggat', 'due_date', 'batas'], 'labels' => ['label', 'labels'], 'description' => ['deskripsi', 'description', 'keterangan'],
    ];

    public function template()
    {
        $csv = "judul,tipe,prioritas,assignee,kolom,poin,jam,mulai,due,label,deskripsi\n"
            ."\"Buat halaman login\",story,high,budi@contoh.id,To Do,5,8,".today()->format('Y-m-d').','.today()->addDays(7)->format('Y-m-d').",Frontend;Backend,\"Form login dengan validasi\"\n"
            ."\"Perbaiki bug upload\",bug,urgent,,To Do,2,3,,".today()->addDays(2)->format('Y-m-d').",Urgent fix,\n";

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="template-impor-tugas.csv"']);
    }

    public function import(Request $request, Project $project, TaskService $tasks)
    {
        $this->authEdit($project);
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']]);
        $h = fopen($request->file('file')->getRealPath(), 'r');
        $first = (string) fgets($h);
        rewind($h);
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $head = fgetcsv($h, 0, $delim);
        if (! $head) {
            return $this->fail($request, 'Berkas kosong.');
        }
        $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
        $col = [];
        foreach ($head as $i => $name) {
            $n = Str::lower(trim((string) $name));
            foreach (self::ALIASES as $field => $names) {
                if (in_array($n, $names, true)) {
                    $col[$field] ??= $i;
                }
            }
        }
        if (! isset($col['title'])) {
            return $this->fail($request, 'Kolom "judul" tidak ditemukan. Unduh template untuk format yang benar.');
        }

        $columns = $project->columns()->get()->keyBy(fn ($c) => Str::lower($c->name));
        $members = $project->members()->with('user')->get()->pluck('user');
        $labels = $project->labels()->get()->keyBy(fn ($l) => Str::lower($l->name));
        $ok = 0;
        $errors = [];
        for ($line = 2; ($row = fgetcsv($h, 0, $delim)) !== false; $line++) {
            if ($line > self::MAX_ROWS + 1) {
                $errors[] = 'Baris di atas '.self::MAX_ROWS.' diabaikan.';
                break;
            }
            if (! array_filter($row, fn ($c) => trim((string) $c) !== '')) {
                continue;
            }
            $get = fn (string $f) => isset($col[$f]) ? trim((string) ($row[$col[$f]] ?? '')) : '';
            $assignee = $get('assignee');
            $user = $assignee === '' ? null : $members->first(fn (User $u) => Str::lower($u->email ?? '') === Str::lower($assignee) || Str::lower($u->name) === Str::lower($assignee));
            $labelIds = collect(explode(';', $get('labels')))->map(fn ($n) => $labels->get(Str::lower(trim($n)))?->id)->filter()->values()->all();
            $input = array_filter([
                'title' => $get('title'), 'type' => Str::lower($get('type')) ?: null, 'priority' => Str::lower($get('priority')) ?: null, 'assignee_id' => $user?->id,
                'column_id' => $columns->get(Str::lower($get('column')))?->id, 'story_points' => str_replace(',', '.', $get('points')) ?: null, 'estimate_hours' => str_replace(',', '.', $get('hours')) ?: null,
                'start_date' => $get('start') ?: null, 'due_date' => $get('due') ?: null, 'description' => $get('description') ?: null, 'labels' => $labelIds ?: null,
            ], fn ($v) => $v !== null && $v !== '');
            try {
                if ($assignee !== '' && ! $user) {
                    throw ValidationException::withMessages(['assignee' => "Assignee \"{$assignee}\" bukan anggota proyek."]);
                }
                $tasks->create($project, $tasks->validate($project, $input, false), $this->user());
                $ok++;
            } catch (ValidationException $e) {
                $errors[] = "Baris {$line}: ".collect($e->errors())->flatten()->first();
            }
        }
        fclose($h);
        $msg = "{$ok} tugas diimpor".($errors ? ', '.count($errors).' baris dilewati.' : '.');
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg, 'errors' => $errors]);
        }

        return back()->with($ok ? 'success' : 'error', $msg)->with('import_errors', array_slice($errors, 0, 30));
    }
}
