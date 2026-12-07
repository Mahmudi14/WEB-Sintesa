@if(session('indicator_notice'))
    <p class="ai-inline-note" role="status" x-init="$store.ui?.success?.(@js(session('indicator_notice')))">{{ session('indicator_notice') }}</p>
@endif
@if($errors->any())
    <div class="ai-inline-note ai-db-errors" role="alert" x-init="$store.ui?.warning?.(@js($errors->first()))">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
