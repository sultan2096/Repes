(function () {
    'use strict';

    var dataNode = document.getElementById('surveillance-reports-data');
    var mapNode = document.getElementById('surveillance-map');
    if (!dataNode || !mapNode || typeof L === 'undefined') {
        return;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(value));
        return div.innerHTML;
    }

    var reports = JSON.parse(dataNode.textContent);
    var map = L.map(mapNode, { scrollWheelZoom: false });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    var colors = { pending: '#d97706', validated: '#15803d', rejected: '#b91c1c' };
    var bounds = [];

    reports.forEach(function (report) {
        if (report.latitude === null || report.longitude === null) {
            return;
        }
        var marker = L.circleMarker([report.latitude, report.longitude], {
            radius: 8,
            color: colors[report.status] || '#334155',
            fillOpacity: 0.7,
            weight: 2
        }).addTo(map);
        marker.bindPopup('<strong>' + escapeHtml(report.type) + '</strong><br>' + escapeHtml(report.date));
        bounds.push([report.latitude, report.longitude]);
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 12 });
    } else {
        map.setView([14.5, -14.5], 6);
    }
})();
