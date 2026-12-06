@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'placeholder' => '- Select -'])

<div {{ $attributes->only('class')->merge(['class' => 'usa-form-group'.($errors->has($name) ? ' usa-form-group--error' : '')]) }}>
    <label class="usa-label{{ $errors->has($name) ? ' usa-label--error' : '' }}" for="field-{{ $name }}">{{ $label }}@if ($required) <abbr title="required" class="usa-hint usa-hint--required">*</abbr>@endif</label>
    @error($name)
        <span class="usa-error-message" role="alert">{{ $message }}</span>
    @enderror
    <select name="{{ $name }}" id="field-{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'usa-select'.($errors->has($name) ? ' usa-input--error' : '')]) }} @required($required)>
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value instanceof \BackedEnum ? $value->value : $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</div>
