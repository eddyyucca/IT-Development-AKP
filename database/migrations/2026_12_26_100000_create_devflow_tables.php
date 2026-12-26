<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('key', 10)->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('method', 10)->default('kanban');          // kanban | scrum | hybrid
            $t->string('progress_basis', 10)->default('points');  // points | count | hours
            $t->string('status', 12)->default('active');          // active | on_hold | completed | archived
            $t->string('color', 9)->default('#2563eb');
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('start_date')->nullable();
            $t->date('due_date')->nullable();
            $t->unsignedInteger('task_seq')->default(0);          // penomoran tugas per proyek: KEY-1, KEY-2, ...
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('project_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 10)->default('dev');               // owner | lead | dev | qa | viewer
            $t->timestamps();
            $t->unique(['project_id', 'user_id']);
        });

        Schema::create('workflow_columns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('category', 6)->default('doing');          // todo | doing | done
            $t->unsignedTinyInteger('progress')->default(0);      // % progres bawaan tugas di kolom ini
            $t->string('color', 9)->default('#64748b');
            $t->unsignedSmallInteger('wip_limit')->nullable();
            $t->boolean('require_assignee')->default(false);      // aturan transisi
            $t->boolean('require_checklist')->default(false);
            $t->boolean('lead_only')->default(false);             // hanya Owner/Lead yang boleh memindahkan ke sini
            $t->timestamps();
            $t->index(['project_id', 'position']);
        });

        Schema::create('sprints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('goal')->nullable();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->string('status', 8)->default('planned');          // planned | active | closed
            $t->timestamp('started_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->decimal('committed_points', 8, 1)->nullable();    // komitmen saat sprint dimulai
            $t->decimal('completed_points', 8, 1)->nullable();    // hasil saat sprint ditutup (untuk velocity)
            $t->timestamps();
            $t->index(['project_id', 'status']);
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->foreignId('parent_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $t->foreignId('epic_id')->nullable()->constrained('tasks')->nullOnDelete();
            $t->string('type', 10)->default('task');
            $t->string('title');
            $t->text('description')->nullable();
            $t->foreignId('column_id')->constrained('workflow_columns');
            $t->unsignedInteger('position')->default(0);
            $t->string('priority', 8)->default('medium');
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('sprint_id')->nullable()->constrained('sprints')->nullOnDelete();
            $t->decimal('story_points', 6, 1)->nullable();
            $t->decimal('estimate_hours', 6, 1)->nullable();
            $t->date('start_date')->nullable();
            $t->date('due_date')->nullable();
            $t->boolean('blocked')->default(false);
            $t->string('blocked_reason')->nullable();
            $t->timestamp('column_entered_at')->nullable();
            $t->timestamp('started_at')->nullable();              // pertama kali masuk kolom "doing"
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['project_id', 'number']);
            $t->index(['project_id', 'column_id', 'position']);
            $t->index(['project_id', 'sprint_id']);
            $t->index('assignee_id');
            $t->index('due_date');
            $t->index('parent_id');
        });

        Schema::create('labels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 40);
            $t->string('color', 9)->default('#2563eb');
            $t->timestamps();
            $t->unique(['project_id', 'name']);
        });

        Schema::create('label_task', function (Blueprint $t) {
            $t->foreignId('label_id')->constrained()->cascadeOnDelete();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->primary(['label_id', 'task_id']);
        });

        Schema::create('checklist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->string('body');
            $t->boolean('done')->default(false);
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
            $t->index('task_id');
        });

        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamps();
            $t->index('task_id');
        });

        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('path');
            $t->unsignedBigInteger('size')->default(0);
            $t->string('mime', 100)->nullable();
            $t->timestamps();
            $t->index('task_id');
        });

        Schema::create('time_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('work_date');
            $t->unsignedInteger('minutes');
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['task_id']);
            $t->index(['user_id', 'work_date']);
        });

        Schema::create('task_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('from_column_id')->nullable()->constrained('workflow_columns')->nullOnDelete();
            $t->foreignId('to_column_id')->nullable()->constrained('workflow_columns')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('seconds_in_from')->nullable();   // lama tugas berada di kolom asal
            $t->timestamp('moved_at');
            $t->index(['task_id', 'moved_at']);
            $t->index(['project_id', 'moved_at']);
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('task_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 40);
            $t->string('detail', 500)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['project_id', 'created_at']);
            $t->index(['task_id', 'created_at']);
        });

        Schema::create('automation_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('trigger', 20);
            $t->string('trigger_value')->nullable();
            $t->string('action', 20);
            $t->string('action_value')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->index(['project_id', 'active']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30);
            $t->string('title');
            $t->string('body', 500)->nullable();
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('emailed_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('progress_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sprint_id')->nullable()->constrained()->nullOnDelete();
            $t->date('snap_date');
            $t->decimal('total_points', 9, 1)->default(0);
            $t->decimal('done_points', 9, 1)->default(0);
            $t->unsignedInteger('total_tasks')->default(0);
            $t->unsignedInteger('done_tasks')->default(0);
            $t->decimal('sprint_remaining', 9, 1)->nullable();     // sisa poin sprint aktif (burndown)
            $t->json('per_column')->nullable();                    // [column_id => jumlah] untuk cumulative flow
            $t->unique(['project_id', 'snap_date']);
        });

        Schema::create('retrospectives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sprint_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 8);                                 // good | improve | action
            $t->string('body', 500);
            $t->timestamps();
            $t->index('sprint_id');
        });

        Schema::create('daily_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('update_date');
            $t->text('yesterday')->nullable();
            $t->text('today')->nullable();
            $t->text('blockers')->nullable();
            $t->timestamps();
            $t->unique(['project_id', 'user_id', 'update_date']);
        });

        Schema::create('saved_filters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->string('query', 500);
            $t->timestamps();
        });

        Schema::create('custom_fields', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->string('type', 8);                                 // text | number | date | select
            $t->json('options')->nullable();
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('custom_field_values', function (Blueprint $t) {
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('custom_field_id')->constrained()->cascadeOnDelete();
            $t->string('value', 500)->nullable();
            $t->primary(['task_id', 'custom_field_id']);
        });
    }

    public function down(): void
    {
        foreach (['custom_field_values', 'custom_fields', 'saved_filters', 'daily_updates', 'retrospectives', 'progress_snapshots', 'notifications', 'automation_rules', 'activity_logs',
            'task_status_history', 'time_logs', 'attachments', 'comments', 'checklist_items', 'label_task', 'labels', 'tasks', 'sprints', 'workflow_columns', 'project_members', 'projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
