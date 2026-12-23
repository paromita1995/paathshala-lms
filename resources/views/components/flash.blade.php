@if (session('success'))<div class="notice good" role="status">{{ session('success') }}</div>@endif
@if (session('error'))<div class="notice bad" role="alert">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="notice bad" role="alert">{{ $errors->count() === 1 ? $errors->first() : 'Please correct the marked fields.' }}</div>@endif
