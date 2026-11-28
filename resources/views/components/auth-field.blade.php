@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'bag' => 'default'])
<div>
    <label for="{{ $name }}" class="block text-[13.5px] font-medium text-foreground">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if($type !== 'password') value="{{ old($name, $value) }}" @endif
           @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           @error($name, $bag) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
           {{ $attributes->merge(['class' => 'mt-1.5 block h-10 w-full rounded-lg border border-border bg-surface px-3 text-[14.5px] text-foreground outline-none focus-visible:border-sage focus-visible:ring-2 focus-visible:ring-sage/30']) }}>
    @error($name, $bag)
        <p id="{{ $name }}-error" class="mt-1.5 text-[13px] text-red-700">{{ $message }}</p>
    @enderror
</div>
