@props([
    'currencies' => [],
    'selected' => 'USD',
    'id' => 'sub_currency',
    'name' => 'currency',
    'label' => 'Original Currency',
    'help' => 'Will be auto-converted to your base tracking currency.',
])

<label for="{{ $id }}" class="ss-label">{{ $label }} <span class="text-rose-500">*</span></label>
<select id="{{ $id }}" name="{{ $name }}" class="ss-select @error($name) ss-input-invalid @enderror" required>
    @foreach($currencies as $code => $optionLabel)
        <option value="{{ $code }}" {{ old($name, $selected) === $code ? 'selected' : '' }}>
            {{ $optionLabel }}
        </option>
    @endforeach
</select>
@if($help)
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $help }}</p>
@endif
@error($name)<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
