<?php

namespace App\Http\Controllers;

use App\Reports\Report;
use App\Reports\ReportBuilder;
use App\Reports\XlsxRenderer;
use App\Models\Sprint;
use App\Support\Access;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private ReportBuilder $builder) {}

    public function index(Request $request)
    {
        $me = $this->user();
        $projects = Access::visible($me)->orderBy('name')->get(['id', 'key', 'name']);
        [$from, $to] = $this->builder->period($request);
        $sprints = Sprint::whereIn('project_id', $projects->pluck('id'))->orderByDesc('id')->limit(100)->get(['id', 'project_id', 'name', 'status']);

        return view('reports.index', ['reports' => ReportBuilder::REPORTS, 'projects' => $projects, 'sprints' => $sprints, 'from' => $from, 'to' => $to]);
    }

    public function download(Request $request, string $report, string $format): Response
    {
        @set_time_limit(120);
        $this->builder->capRows($format === 'pdf' ? 500 : 20000);
        $r = $this->builder->make($report, $request, $this->user());
        $by = $this->user()->name;
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $r->filename).'-'.now()->format('Ymd').'.'.$format;

        if ($format === 'xlsx') {
            return response((new XlsxRenderer)->render($r, $by), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="'.$name.'"']);
        }

        return Pdf::loadView('reports.pdf', ['r' => $r, 'by' => $by])->setPaper('a4', $r->orientation)->download($name);
    }
}
