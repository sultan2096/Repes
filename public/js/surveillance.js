(function () {
    'use strict';

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js');
    }

    var form = document.getElementById('report-form');
    if (!form) {
        return;
    }

    var gpsButton = document.getElementById('gps');
    if (gpsButton) {
        gpsButton.addEventListener('click', function () {
            if (!navigator.geolocation) {
                return;
            }
            navigator.geolocation.getCurrentPosition(function (position) {
                document.getElementById('latitude').value = position.coords.latitude;
                document.getElementById('longitude').value = position.coords.longitude;
            });
        });
    }

    form.addEventListener('submit', function (event) {
        if (navigator.onLine) {
            return;
        }
        event.preventDefault();
        var data = Object.fromEntries(new FormData(form).entries());
        delete data.photo;
        var queue = JSON.parse(localStorage.getItem('repes-queue') || '[]');
        queue.push({ data: data, at: new Date().toISOString() });
        localStorage.setItem('repes-queue', JSON.stringify(queue));
        document.getElementById('offline-status').textContent = 'Hors ligne : signalement conservé sur cet appareil et à renvoyer quand la connexion revient.';
    });
})();
