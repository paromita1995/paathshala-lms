@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => null, 'placeholder' => null, 'hint' => null])
@php($current = $type === 'password' ? null : old($name, $value instanceof BackedEnum ? $value->value : $value))
<div class="field">
    <label for="{{ $attributes->get('id', $name) }}">{{ $label }}</label>
    @php($shared = $attributes->merge(['id' => $name, 'name' => $name, 'aria-invalid' => $errors->has($name) ? 'true' : null, 'aria-describedby' => $errors->has($name) ? "$name-error" : ($hint ? "$name-hint" : null)]))
    @if ($options !== null)
        <select {{ $shared }}>
            @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea {{ $shared }}>{{ $current }}</textarea>
    @else
        <input type="{{ $type }}" @if ($type !== 'file') value="{{ $current }}" @endif {{ $shared }}>
    @endif
    @if ($hint)<span class="hint" id="{{ $name }}-hint">{{ $hint }}</span>@endif
    @error($name)<span class="error" id="{{ $name }}-error">{{ $message }}</span>@enderror
</div>
