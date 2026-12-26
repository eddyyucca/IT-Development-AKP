@foreach (['success' => ['success', 'check-circle'], 'error' => ['danger', 'exclamation-triangle'], 'warning' => ['warning', 'exclamation-circle'], 'info' => ['info', 'info-circle']] as $key => [$class, $icon])
    @if (session($key))
        <div class="alert alert-{{ $class }} alert-dismissible fade show" role="alert" style="border-radius:14px;">
            <i class="bi bi-{{ $icon }} me-2"></i> {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
@endforeach

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius:14px;">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
