@props(['name', 'props' => []])
<div data-island="{{ $name }}" data-props="{{ json_encode($props, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}" data-island-pending {{ $attributes }}>
    {{ $slot }}
</div>
