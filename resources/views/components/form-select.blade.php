@props(['name', 'label' => null, 'required' => false])

<div class="w-full">
    @if($label)
        <label class="label">{{ $label }} @if($required)<span class="text-rose-500">*</span>@endif</label>
    @endif

    <select name="{{ $name }}" {{ $required ? 'required' : '' }} {{ $attributes->merge(['class' => 'input']) }}>
        {{ $slot }}
    </select>

    @error($name) <p class="field-error">{{ $message }}</p> @enderror
</div>
