@props(['name', 'label' => null, 'type' => 'text', 'value' => '', 'required' => false, 'placeholder' => ''])

<div class="w-full">
    @if($label)
        <label class="label">{{ $label }} @if($required)<span class="text-rose-500">*</span>@endif</label>
    @endif

    <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}"
        {{ $required ? 'required' : '' }}
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'input']) }}>

    @error($name) <p class="field-error">{{ $message }}</p> @enderror
</div>
