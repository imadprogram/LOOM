@props(['name', 'label', 'options'])
@php($selected = request($name) ?? array_key_first($options))
<details class="picker">
    <summary>
        <span class="sr-only">{{ $label }} </span>
        <span class="choice">{{ $options[$selected] ?? reset($options) }}</span>
    </summary>
    <div class="options" role="group" aria-label="{{ $label }}">
        @foreach($options as $value => $text)
            <button type="button" value="{{ $value }}" aria-pressed="{{ (string)$selected === (string)$value ? 'true' : 'false' }}">{{ $text }}</button>
        @endforeach
    </div>
    <input type="hidden" name="{{ $name }}" form="browse" value="{{ $selected }}">
</details>
