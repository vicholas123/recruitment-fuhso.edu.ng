@php
    $options = old('options', isset($question) ? $question->options->pluck('body')->pad(5, '')->all() : array_fill(0, 5, ''));
    $correct = old('correct', isset($question) ? $question->options->search(fn ($option) => $option->is_correct) : null);
@endphp
<x-form.input name="section" label="Section" :value="$question->section ?? null" list="section-suggestions" placeholder="e.g. Numerical Reasoning" hint="Optional. Questions with the same section are grouped together in the test and scored separately in the results." />
<datalist id="section-suggestions">
    @foreach (['Numerical Reasoning', 'Verbal Reasoning', 'Logical & Abstract Reasoning', 'Mechanical Reasoning', 'General Knowledge', 'Professional Knowledge'] as $suggestion)
        <option value="{{ $suggestion }}">
    @endforeach
</datalist>
<x-form.input name="body" type="textarea" rows="3" label="Question" :value="$question->body ?? null" required />
<label class="form-label required">Options <span class="text-secondary fw-normal">(select the correct one; leave unused options empty)</span></label>
@foreach (range(0, 4) as $i)
    <div class="input-group mb-2">
        <span class="input-group-text">
            <input type="radio" name="correct" value="{{ $i }}" class="form-check-input m-0" @checked((string) $correct === (string) $i) aria-label="Correct answer {{ chr(65 + $i) }}">
        </span>
        <span class="input-group-text">{{ chr(65 + $i) }}</span>
        <input type="text" name="options[]" value="{{ $options[$i] ?? '' }}" class="form-control" maxlength="1000" @required($i < 2)>
    </div>
@endforeach
@error('options')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
@error('correct')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
<x-form.input name="mark" type="number" min="1" max="20" label="Mark" :value="$question->mark ?? 1" required class="mb-0" style="max-width: 8rem" />
