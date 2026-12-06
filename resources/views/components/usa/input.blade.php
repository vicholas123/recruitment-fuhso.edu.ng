@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])

<div {{ $attributes->only('class')->merge(['class' => 'usa-form-group'.($errors->has($name) ? ' usa-form-group--error' : '')]) }}>
    <label class="usa-label{{ $errors->has($name) ? ' usa-label--error' : '' }}" for="field-{{ $name }}">{{ $label }}@if ($required) <abbr title="required" class="usa-hint usa-hint--required">*</abbr>@endif</label>
    @if ($hint)
        <div class="usa-hint" id="field-{{ $name }}-hint">{{ $hint }}</div>
    @endif
    @error($name)
        <span class="usa-error-message" id="field-{{ $name }}-error" role="alert">{{ $message }}</span>
    @enderror
    @if ($type === 'textarea')
        <textarea name="{{ $name }}" id="field-{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'usa-textarea'.($errors->has($name) ? ' usa-input--error' : '')]) }} @if ($hint) aria-describedby="field-{{ $name }}-hint" @endif @required($required)>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'file')
        <input type="file" name="{{ $name }}" id="field-{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'usa-file-input']) }} @if ($hint) aria-describedby="field-{{ $name }}-hint" @endif @required($required)>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="field-{{ $name }}" value="{{ old($name, $value) }}" {{ $attributes->except('class')->merge(['class' => 'usa-input'.($errors->has($name) ? ' usa-input--error' : '')]) }} @if ($hint) aria-describedby="field-{{ $name }}-hint" @endif @required($required)>
    @endif
</div>
