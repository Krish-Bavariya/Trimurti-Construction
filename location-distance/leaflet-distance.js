(function () {
  const site = {
    name: "Trimurti Construction Site",
    // Update these coordinates to your exact office/site location.
    lat: 19.9975,
    lng: 73.7898
  };

  const mapEl = document.getElementById("distanceMap");
  const statusEl = document.getElementById("distanceStatus");
  const detectBtn = document.getElementById("detectDistanceBtn");

  if (!mapEl || !statusEl || !detectBtn || typeof L === "undefined") {
    return;
  }

  const map = L.map(mapEl).setView([site.lat, site.lng], 11);

  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: "&copy; OpenStreetMap contributors"
  }).addTo(map);

  const siteMarker = L.marker([site.lat, site.lng]).addTo(map).bindPopup(site.name);
  siteMarker.openPopup();

  let clientMarker = null;
  let line = null;

  function toRad(deg) {
    return (deg * Math.PI) / 180;
  }

  function calculateDistanceKm(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
      Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
  }

  function renderClientLocation(lat, lng) {
    if (clientMarker) {
      map.removeLayer(clientMarker);
    }
    if (line) {
      map.removeLayer(line);
    }

    clientMarker = L.marker([lat, lng]).addTo(map).bindPopup("Your location");
    line = L.polyline([[site.lat, site.lng], [lat, lng]], {
      color: "#16a34a",
      weight: 4
    }).addTo(map);

    const distance = calculateDistanceKm(site.lat, site.lng, lat, lng);
    statusEl.textContent = `You are approximately ${distance.toFixed(2)} km away from ${site.name}.`;
    map.fitBounds(line.getBounds(), { padding: [30, 30] });
  }

  function detectLocation() {
    if (!navigator.geolocation) {
      statusEl.textContent = "Geolocation is not supported in this browser.";
      return;
    }

    statusEl.textContent = "Detecting your location...";
    navigator.geolocation.getCurrentPosition(
      (position) => {
        renderClientLocation(position.coords.latitude, position.coords.longitude);
      },
      (error) => {
        statusEl.textContent = `Could not get location: ${error.message}`;
      },
      { enableHighAccuracy: true, timeout: 15000 }
    );
  }

  detectBtn.addEventListener("click", detectLocation);
})();
