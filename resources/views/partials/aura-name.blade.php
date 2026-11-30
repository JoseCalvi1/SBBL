@php
    $tierKey = isset($tier) ? strtolower((string) $tier) : null;
    $meta = app(\App\Services\Subscription\SubscriptionService::class)->getAuraMeta($tierKey);
    $extraClass = $class ?? '';
@endphp
<span class="aura-name-wrap">
    <span class="{{ $meta['name_class'] }} {{ $extraClass }}">{{ $name }}</span>
    @if(!empty($meta['badge_svg']))
        {!! $meta['badge_svg'] !!}
    @endif
</span>
