@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])

<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    <label class="form-label {{ $required ? 'required' : '' }}" for="field-{{ $name }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea name="{{ $name }}" id="field-{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : ''), 'rows' => 4]) }} @required($required)>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="field-{{ $name }}" @if ($type !== 'file') value="{{ old($name, $value) }}" @endif {{ $attributes->except('class')->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }} @required($required)>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    @if ($hint)
        <small class="form-hint">{{ $hint }}</small>
    @endif
</div>
