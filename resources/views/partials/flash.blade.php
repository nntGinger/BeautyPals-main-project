@if (session('status') || session('success') || session('error'))
    <div class="flash-message" role="{{ session('error') ? 'alert' : 'status' }}">
        @if (session('error'))
            <div id="flash-error" class="flash-error">
                {{ session('error') }}
            </div>
        @else
            <div id="flash-success" class="flash-success">
                {{ session('success') ?? session('status') }}
            </div>
        @endif
    </div>
@endif

@if ($errors->any() && ! \Illuminate\Support\Facades\View::hasSection('suppress_global_errors'))
    <div id="validation-errors" class="flash-error" role="alert" tabindex="-1" data-validation-summary>
        <ul style="margin:0;padding-left:1.2rem;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
