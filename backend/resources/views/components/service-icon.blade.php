<svg class="service-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false">
    @switch($icon)
        @case('photography')
            <path d="M7 16h8l3-5h12l3 5h8v23H7z"/><circle cx="24" cy="27" r="8"/><circle cx="37" cy="21" r="1" fill="currentColor"/><path d="M16 11 13 7h8"/>
            @break
        @case('videography')
            <rect x="6" y="11" width="25" height="26" rx="3"/><path d="m31 20 11-6v20l-11-6z"/><circle cx="18.5" cy="24" r="7"/>
            @break
        @case('design')
            <path d="m8 34 3-11L32 2l12 12-21 21-11 3zM11 23l12 12M27 7l12 12"/><path d="M6 42h36"/>
            @break
        @case('editing')
            <rect x="5" y="8" width="38" height="32" rx="3"/><path d="m20 17 12 7-12 7zM5 15h5m-5 8h5m-5 8h5m28-16h5m-5 8h5m-5 8h5"/>
            @break
        @case('printing')
            <path d="M14 17V6h20v11M12 35H6V20h36v15h-6M13 29h22v13H13z"/><path d="M35 24h2"/>
            @break
        @default
            <path d="m24 4 3.5 12.5L40 20l-12.5 3.5L24 36l-3.5-12.5L8 20l12.5-3.5z"/><path d="m39 32 1.8 5.2L46 39l-5.2 1.8L39 46l-1.8-5.2L32 39l5.2-1.8z"/>
    @endswitch
</svg>
