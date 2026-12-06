@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'placeholder' => 'Select...'])

<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    <label class="form-label {{ $required ? 'required' : '' }}" for="field-{{ $name }}">{{ $label }}</label>
    <select name="{{ $name }}" id="field-{{ $name }}" {{ $attributes->except('class')->merge(['class' => 'form-select'.($errors->has($name) ? ' is-invalid' : '')]) }} @required($required)>
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value instanceof \BackedEnum ? $value->value : $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
