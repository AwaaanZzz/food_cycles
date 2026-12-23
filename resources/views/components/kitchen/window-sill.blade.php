{{-- A window with a plant and two jars on the board below it: day in light mode, night in dark mode --}}
<svg {{ $attributes }} viewBox="0 0 390 196" fill="none" aria-hidden="true">
    <defs>
        <linearGradient id="sill-day" x2="0" y2="1"><stop stop-color="#58B4F7"/><stop offset=".55" stop-color="#B9E2FB"/><stop offset="1" stop-color="#FFE9B8"/></linearGradient>
        <linearGradient id="sill-night" x2="0" y2="1"><stop stop-color="#0E1F4D"/><stop offset=".6" stop-color="#2D3F86"/><stop offset="1" stop-color="#7D5C9A"/></linearGradient>
        <clipPath id="sill-glass"><path d="M112 14H326V156H112Z"/></clipPath>
    </defs>

    <rect x="95" width="248" height="173" rx="15" fill="#062C70" opacity=".35"/>
    <g clip-path="url(#sill-glass)">
        <g class="dark:hidden">
            <path d="M112 14H326V156H112Z" fill="url(#sill-day)"/>
            <circle cx="157" cy="52" r="46" fill="#FFF3C4" opacity=".55"/><circle cx="157" cy="52" r="25" fill="#FFCB3D"/>
            <path d="M242 48a15 15 0 0 1 3-30 21 21 0 0 1 38-2 16 16 0 0 1 21 32Z" fill="#fff"/><path d="M196 62a8 8 0 0 1 1-16 12 12 0 0 1 22-1 9 9 0 0 1 10 17Z" fill="#fff" opacity=".85"/>
            <path d="M176 128 230 70Q236 65 242 70L322 128Z" fill="#8DB5DE"/>
            <path d="M112 108C155 92 195 106 230 112 272 98 305 98 326 106V156H112Z" fill="#8CCB6B"/>
            <path d="M112 128C165 113 218 128 262 130 294 122 312 124 326 126V156H112Z" fill="#5FB054"/>
            <path d="M112 146C176 133 240 148 326 140V156H112Z" fill="#3F9145"/>
        </g>
        <g class="hidden dark:block">
            <path d="M112 14H326V156H112Z" fill="url(#sill-night)"/>
            <path d="M166 28C150 31 141 46 146 61 150 73 163 79 175 75 167 86 149 87 138 76 125 62 132 32 166 28Z" fill="#FFEFC2"/>
            <path d="M196 34v.1M232 26v.1M252 52v.1M286 32v.1M306 60v.1M204 66v.1M270 78v.1M124 24v.1M310 24v.1" stroke="#FFF3D0" stroke-width="4" stroke-linecap="round"/>
            <path d="M176 128 230 70Q236 65 242 70L322 128Z" fill="#3A3F7C"/>
            <path d="M112 108C155 92 195 106 230 112 272 98 305 98 326 106V156H112Z" fill="#234E55"/>
            <path d="M112 128C165 113 218 128 262 130 294 122 312 124 326 126V156H112Z" fill="#1C4144"/>
            <path d="M112 146C176 133 240 148 326 140V156H112Z" fill="#163636"/>
        </g>
    </g>
    <rect x="104" y="6" width="230" height="158" rx="10" stroke="#FFF6E6" stroke-width="16"/><path d="M219 14V156M112 77H326" stroke="#FFF6E6" stroke-width="11"/>

    <g transform="translate(47 138)">
        <path transform="rotate(-64)" d="M0 0C-19-20-15-46 0-58 15-46 19-20 0 0Z" fill="#3C8A3C"/><path transform="rotate(62)" d="M0 0C-19-20-15-46 0-60 15-46 19-20 0 0Z" fill="#3C8A3C"/>
        <path transform="rotate(-32)" d="M0 0C-19-20-15-50 0-74 15-50 19-20 0 0Z" fill="#4FA548"/><path transform="rotate(34)" d="M0 0C-19-20-15-50 0-72 15-50 19-20 0 0Z" fill="#4FA548"/>
        <path d="M0 0C-19-20-15-54 0-86 15-54 19-20 0 0Z" fill="#69BC5C"/>
    </g>
    <path d="M13 136H81L72 196H22Z" fill="#D8653A"/><rect x="8" y="128" width="78" height="17" rx="5" fill="#EE7C4F"/>

    <g>
        <rect x="344" y="140" width="44" height="56" rx="11" fill="#CFE6FB" opacity=".6"/><rect x="349" y="150" width="34" height="41" rx="7" fill="#C4482A"/><rect x="343" y="128" width="46" height="17" rx="6" fill="#FFF6E6"/><rect x="354" y="156" width="6" height="16" rx="3" fill="#fff" opacity=".6"/>
    </g>
</svg>
