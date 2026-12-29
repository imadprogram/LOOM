<span class="avatar" aria-hidden="true" style="--hue:{{ ($person->id * 53 + 190) % 360 }}">
    {{ mb_substr($person->first_name,0,1) }}{{ mb_substr($person->last_name,0,1) }}
    @if($person->is_online)<i></i>@endif
</span>
