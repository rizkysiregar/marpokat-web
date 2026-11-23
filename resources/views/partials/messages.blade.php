@if (session('status'))
    <div role="status" class="alert alert--ok mb-4">{{ session('status') }}</div>
@endif
@if ($errors->has('form'))
    <div role="alert" class="alert alert--error mb-4">{{ $errors->first('form') }}</div>
@endif
