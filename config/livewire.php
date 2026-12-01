<?php

return [
    /*
     * REPES DIGITAL n'utilise plus de composants Livewire : la page profil
     * a ete reecrite en formulaires autonomes compatibles CSP. L'injection
     * automatique des scripts Livewire (qui embarquent une seconde instance
     * d'Alpine incompatible avec la politique script-src 'self') est donc
     * desactivee pour garantir une seule instance Alpine sur les pages.
     */
    'inject_assets' => false,
];
