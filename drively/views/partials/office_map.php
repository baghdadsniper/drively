<svg class="map-art" viewBox="0 0 640 560" preserveAspectRatio="xMidYMid slice" role="img"
     aria-label="Stylised map of northern Egypt showing the offices in Alexandria, Cairo, Giza and New Cairo">
  <defs>
    <linearGradient id="seaFill" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#c7d6d3"/>
      <stop offset="1" stop-color="#d7e1de"/>
    </linearGradient>
    <linearGradient id="deltaFill" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#dfe6d5"/>
      <stop offset="1" stop-color="#d7dfca"/>
    </linearGradient>
    <pattern id="mapGrid" width="34" height="34" patternUnits="userSpaceOnUse">
      <path d="M34 0H0V34" fill="none" stroke="#14171c" stroke-opacity=".045" stroke-width="1"/>
    </pattern>
    <filter id="pinShadow" x="-120%" y="-120%" width="340%" height="340%">
      <feDropShadow dx="0" dy="5" stdDeviation="5" flood-color="#14171c" flood-opacity=".18"/>
    </filter>
  </defs>

  <!-- paper and grid -->
  <rect width="640" height="560" fill="#eae4d7"/>
  <rect width="640" height="560" fill="url(#mapGrid)"/>

  <!-- Mediterranean -->
  <path d="M0 0H640V82C590 92 560 84 520 90C480 96 460 108 420 104C380 100 350 90 310 96C270 102 240 112 200 106C160 100 130 88 90 96C60 102 30 110 0 104Z" fill="url(#seaFill)"/>
  <path d="M0 104C30 110 60 102 90 96C130 88 160 100 200 106C240 112 270 102 310 96C350 90 380 100 420 104C460 108 480 96 520 90C560 84 590 92 640 82"
        fill="none" stroke="#93a8a4" stroke-width="1.3"/>
  <path d="M28 58C96 50 150 62 214 56C278 50 340 40 404 46C468 52 526 44 604 52"
        fill="none" stroke="#ffffff" stroke-opacity=".38" stroke-width="1.4"/>
  <path d="M48 74C118 66 174 78 238 72C302 66 366 56 430 62C494 68 548 60 612 68"
        fill="none" stroke="#ffffff" stroke-opacity=".24" stroke-width="1.2"/>

  <!-- desert ground -->
  <path d="M0 104H196C186 174 200 236 226 292C250 344 272 400 280 462C284 496 282 530 278 560H0Z" fill="#e5ddcd"/>
  <path d="M480 112H640V560H516C510 486 486 414 444 350C422 316 402 292 386 270C424 220 458 166 480 112Z" fill="#e6dece"/>

  <!-- Nile Delta -->
  <path d="M158 140C225 118 330 110 500 132C488 175 455 225 410 268C372 304 335 324 302 332C270 308 233 270 202 225C180 193 165 164 158 140Z"
        fill="url(#deltaFill)" stroke="#c7c3ad" stroke-width="1.1"/>
  <!-- delta texture: irrigation lines -->
  <g stroke="#b8c3a8" stroke-opacity=".5" stroke-width=".8" fill="none">
    <path d="M205 157C235 186 260 225 288 296"/>
    <path d="M250 139C270 184 286 234 302 310"/>
    <path d="M330 126C332 174 334 226 336 282"/>
    <path d="M395 124C382 168 368 214 350 260"/>
    <path d="M445 128C418 166 394 206 368 244"/>
    <path d="M188 185C235 195 300 198 406 190"/>
    <path d="M214 232C262 242 322 240 408 224"/>
    <path d="M246 274C284 278 330 272 382 258"/>
  </g>

  <!-- Nile branches -->
  <g fill="none" stroke-linecap="round">
    <path d="M302 332C270 275 222 205 164 150" stroke="#b6c8c7" stroke-width="7"/>
    <path d="M302 332C350 270 420 195 472 136" stroke="#b6c8c7" stroke-width="7"/>
    <path d="M302 332C270 275 222 205 164 150" stroke="#8fa8a8" stroke-width="1.2"/>
    <path d="M302 332C350 270 420 195 472 136" stroke="#8fa8a8" stroke-width="1.2"/>
  </g>

  <!-- Nile valley and river -->
  <path d="M302 332C296 390 286 470 280 560H312C316 470 322 390 330 332Z" fill="#dbe2ce" stroke="#c7c3ad" stroke-width=".9"/>
  <path d="M302 332C296 390 286 470 280 560" fill="none" stroke="#b6c8c7" stroke-width="8"/>
  <path d="M302 332C296 390 286 470 280 560" fill="none" stroke="#8fa8a8" stroke-width="1.2"/>

  <!-- Fayoum and Lake Qarun -->
  <path d="M186 352C204 330 246 326 266 348C288 372 280 414 250 426C218 438 184 418 180 388C178 374 180 362 186 352Z"
        fill="#e0e4d3" stroke="#c7c3ad" stroke-width="1" stroke-dasharray="3 4"/>
  <ellipse cx="228" cy="386" rx="22" ry="11" fill="#c7d6d3" stroke="#93a8a4" stroke-width="1"/>
  <path d="M214 386C222 381 234 382 242 386" fill="none" stroke="#ffffff" stroke-opacity=".45" stroke-width="1"/>

  <!-- Suez Canal and Red Sea -->
  <path d="M500 132C505 222 512 326 520 430" fill="none" stroke="#c7d6d3" stroke-width="5"/>
  <path d="M500 132C505 222 512 326 520 430" fill="none" stroke="#93a8a4" stroke-width=".9"/>
  <path d="M520 430C538 462 558 494 590 518L640 548V560H566C546 512 530 470 520 430Z" fill="#c7d6d3" stroke="#93a8a4" stroke-width="1"/>
  <path d="M536 458C552 480 570 502 596 520" fill="none" stroke="#ffffff" stroke-opacity=".32" stroke-width="1.3"/>

  <!-- soft contours -->
  <g fill="none" stroke="#d2c8b5" stroke-width=".9" stroke-opacity=".75">
    <path d="M34 172C96 182 126 226 104 272C88 306 42 318 12 300"/>
    <path d="M40 336C102 340 140 380 128 430C118 470 66 498 16 486"/>
    <path d="M540 192C500 238 512 298 556 326C586 346 616 344 636 332"/>
    <path d="M552 366C528 398 534 438 566 458C586 470 612 470 632 458"/>
    <path d="M338 118C326 170 318 228 320 286" stroke-dasharray="2 5"/>
    <path d="M242 116C252 172 274 230 300 286" stroke-dasharray="2 5"/>
    <path d="M420 116C400 170 376 222 346 268" stroke-dasharray="2 5"/>
  </g>

  <!-- office routes -->
  <g fill="none" stroke-linecap="round">
    <path d="M168 152C202 204 244 262 300 330" stroke="#ffffff" stroke-opacity=".8" stroke-width="5"/>
    <path d="M168 152C202 204 244 262 300 330" stroke="#e4572e" stroke-width="1.8" stroke-dasharray="4 7"/>
    <path d="M300 330C284 337 267 342 250 346" stroke="#e4572e" stroke-width="1.8"/>
    <path d="M300 330C330 332 350 335 368 338" stroke="#e4572e" stroke-width="1.8"/>
  </g>

  <!-- context towns -->
  <g fill="#14171c" fill-opacity=".42">
    <circle cx="252" cy="238" r="2.4"/>
    <circle cx="386" cy="184" r="2.4"/>
    <circle cx="500" cy="132" r="2.4"/>
    <circle cx="520" cy="430" r="2.4"/>
    <circle cx="228" cy="386" r="2.4"/>
  </g>
  <g font-family="'DM Mono', monospace" font-size="7" letter-spacing=".9" fill="#6f6a60">
    <text x="258" y="236">TANTA</text>
    <text x="392" y="182">MANSOURA</text>
    <text x="492" y="122" text-anchor="end">PORT SAID</text>
    <text x="514" y="448" text-anchor="end">SUEZ</text>
    <text x="212" y="406" text-anchor="end">FAYOUM</text>
  </g>

  <!-- city markers -->
  <g filter="url(#pinShadow)">
    <g>
      <circle cx="168" cy="152" r="9" fill="#f5f2ea" stroke="#14171c" stroke-width="1.5"/>
      <circle cx="168" cy="152" r="3.4" fill="#e4572e"/>
    </g>
    <g>
      <circle cx="300" cy="330" r="9" fill="#f5f2ea" stroke="#14171c" stroke-width="1.5"/>
      <circle cx="300" cy="330" r="3.4" fill="#e4572e"/>
    </g>
    <g>
      <circle cx="250" cy="346" r="9" fill="#f5f2ea" stroke="#14171c" stroke-width="1.5"/>
      <circle cx="250" cy="346" r="3.4" fill="#e4572e"/>
    </g>
    <g>
      <circle cx="368" cy="338" r="9" fill="#f5f2ea" stroke="#14171c" stroke-width="1.5"/>
      <circle cx="368" cy="338" r="3.4" fill="#e4572e"/>
    </g>
  </g>

  <!-- map labels -->
  <g font-family="'DM Mono', monospace" fill="#6f7f7b" letter-spacing="2.4">
    <text x="380" y="62" font-size="8" text-anchor="middle">MEDITERRANEAN SEA</text>
    <text x="316" y="232" font-size="7.5" text-anchor="middle" fill="#87947a">NILE DELTA</text>
    <text x="84" y="330" font-size="7.5" text-anchor="middle" transform="rotate(-90 84 330)" fill="#9a917f">WESTERN DESERT</text>
    <text x="570" y="310" font-size="7.5" text-anchor="middle" transform="rotate(90 570 310)" fill="#9a917f">EASTERN DESERT</text>
    <text x="292" y="474" font-size="7" text-anchor="middle" transform="rotate(80 292 474)" fill="#7f9492">NILE</text>
    <text x="594" y="492" font-size="7" text-anchor="middle" transform="rotate(52 594 492)" fill="#7f9492">RED SEA</text>
  </g>

  <!-- scale bar -->
  <g transform="translate(28 522)">
    <path d="M0 0H86" stroke="#14171c" stroke-opacity=".32" stroke-width="1"/>
    <path d="M0 -3V3M43 -2V2M86 -3V3" stroke="#14171c" stroke-opacity=".42" stroke-width="1"/>
    <text x="0" y="14" font-family="'DM Mono', monospace" font-size="6.5" letter-spacing=".8" fill="#7c766b">0</text>
    <text x="43" y="14" text-anchor="middle" font-family="'DM Mono', monospace" font-size="6.5" letter-spacing=".8" fill="#7c766b">25</text>
    <text x="86" y="14" text-anchor="end" font-family="'DM Mono', monospace" font-size="6.5" letter-spacing=".8" fill="#7c766b">50 KM</text>
  </g>
</svg>
