<?php

// Nadpisuje tylko wybrane opcje Livewire; reszta zostaje domyślna z pakietu.
return [

    // Tryb zgodny ze ścisłym CSP (bez 'unsafe-eval'). Włącz po sprawdzeniu, że wszystkie
    // wyrażenia Alpine w widokach działają w buildzie CSP (docs/04-bezpieczenstwo.md).
    'csp_safe' => (bool) env('LIVEWIRE_CSP_SAFE', false),

];
