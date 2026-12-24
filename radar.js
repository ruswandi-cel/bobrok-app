// Helper aman untuk mencegah XSS saat render HTML dinamis
function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

// Simpan marker dalam objek agar bisa diupdate (tidak numpuk)
let markers = {};

function updateRadar() {
  if (typeof map === "undefined" || typeof L === "undefined") {
    return;
  }

  fetch("get-semua-lokasi.php")
    .then((response) => {
      if (!response.ok) {
        throw new Error("HTTP " + response.status);
      }
      return response.json();
    })
    .then((payload) => {
      const users = Array.isArray(payload) ? payload : payload.data || [];
      users.forEach((user) => {
        const lat = parseFloat(user.latitude);
        const lng = parseFloat(user.longitude);
        if (Number.isNaN(lat) || Number.isNaN(lng)) {
          return;
        }
        const pos = [lat, lng];
        const safeNo = escapeHtml(user.no_urut ?? "?");
        const safeNama = escapeHtml(user.nama ?? "Anggota");

        if (markers[user.id]) {
          markers[user.id].setLatLng(pos);
        } else {
          const customIcon = L.divIcon({
            className: "custom-div-icon",
            html: `<div style="background-color:#007bff; color:white; border-radius:50%; width:26px; height:26px; display:flex; align-items:center; justify-content:center; border:2px solid white; font-weight:bold; font-size:11px;">${safeNo}</div>`,
            iconSize: [26, 26],
            iconAnchor: [13, 13],
          });

          markers[user.id] = L.marker(pos, { icon: customIcon })
            .addTo(map)
            .bindPopup(`<b>${safeNama}</b>`);
        }
      });
    })
    .catch((err) => console.error("Gagal ambil lokasi:", err));
}

if (typeof map !== "undefined") {
  updateRadar();
  setInterval(updateRadar, 5000);
}
