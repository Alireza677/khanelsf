<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
@switch($icon)
@case('home')<path d="m3 10 9-7 9 7v11h-7v-7h-4v7H3z"/>@break
@case('search')<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>@break
@case('saved')<path d="M6 3h12v18l-6-4-6 4z"/>@break
@default<path d="M3 5h18M3 12h18M3 19h18"/>
@endswitch
</svg>
