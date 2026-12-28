@php($cspNonce = \Illuminate\Support\Facades\Vite::cspNonce())
<div
    @class([
        'fi-socialite-picture',
        'fi-socialite-picture-'.$picture->getSide(),
        'fi-socialite-picture-cover' => $picture->coversWindow(),
        'fi-socialite-picture-dark-sky' => $picture->isOnDarkSky(),
    ])
    style="--fi-socialite-picture-offset: {{ $picture->getPhoneOffset() }}px; background-color: {{ $picture->getSky() }}"
    aria-hidden="true"
>
    <img src="{{ $picture->getUrl() }}" alt="" />
</div>
{{-- The page is light, also in dark mode. Filament sets the class again after the page has loaded, and when the
     computer changes its theme. In SPA mode the script outlives the page, so it stops where there is no picture. --}}
<script @if (filled($cspNonce)) nonce="{{ $cspNonce }}" @endif>
    {
        const root = document.documentElement
        const stayLight = () => {
            if (! document.querySelector('.fi-socialite-picture')) {
                observer.disconnect()
            } else if (root.classList.contains('dark')) {
                root.classList.remove('dark')
            }
        }
        const observer = new MutationObserver(stayLight)
        observer.observe(root, { attributeFilter: ['class'] })
        stayLight()
    }
</script>
