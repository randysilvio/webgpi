<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-light']) }}>
    {{ $slot }}
</button>
