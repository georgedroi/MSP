@php
    $specHighlights = $productPage->highlights($customAttributeValues);
@endphp

<div class="mp-specs-card">
    @if (count($specHighlights))
        <div class="mp-specs-highlights">
            @foreach ($specHighlights as $highlight)
                <div class="mp-specs-highlight">
                    <strong v-pre>{{ $highlight['value'] }}</strong>

                    <span v-pre>{{ $highlight['label'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if (count($attributeData))
        <dl class="mp-specs-grid">
            @foreach ($attributeData->take(8) as $attribute)
                @if (! in_array($attribute['type'], ['file', 'image']))
                    <div>
                        <dt v-pre>{{ $attribute['label'] }}</dt>

                        <dd v-pre>{{ $attribute['value'] }}</dd>
                    </div>
                @endif
            @endforeach
        </dl>
    @else
        <p class="mp-pdp-muted">
            @lang('manpleasure.product-page.no-specs')
        </p>
    @endif

    <a
        class="mp-specs-all"
        href="#mp-pdp-specs"
    >
        @lang('manpleasure.product-page.view-all-specs')
    </a>
</div>
