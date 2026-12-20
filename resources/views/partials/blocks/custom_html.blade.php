@if (! empty($data['code']))
    @if (empty($context['standalone']))
    <section class="content-block custom-html-block">
    @endif
        @if (! empty($data['form_id']))
            <script type="application/json" data-king-custom-html-context>{!! json_encode(app(\App\CMS\Blocks\CustomHtml\CustomHtmlFormContext::class)->prepare($data, $context ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
        @endif
        {!! $data['code'] !!}
    @if (empty($context['standalone']))
    </section>
    @endif
@endif
