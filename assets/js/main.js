/**
 * assets/js/main.js – JalanAnku
 * Author: Jesika Amelia – NIM 24416257201033 – UBP Karawang
 */

// ── Sidebar Toggle ─────────────────────────────────────────
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}

// ── Flash auto dismiss ──────────────────────────────────────
function autoDismissFlash() {
  setTimeout(() => {
    document.querySelectorAll('.flash').forEach(el => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    });
  }, 4000);
}

// ── Modal ───────────────────────────────────────────────────
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// ── Upload preview ──────────────────────────────────────────
function initUploadPreview(inputId, previewId, zoneId) {
  const input   = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  const zone    = document.getElementById(zoneId);
  if (!input) return;
  input.addEventListener('change', () => {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
      if (preview) { preview.src = e.target.result; preview.style.display = 'block'; }
    };
    reader.readAsDataURL(file);
  });
  if (zone) {
    zone.addEventListener('dragover',  e => { e.preventDefault(); zone.style.borderColor='#2962FF'; });
    zone.addEventListener('dragleave', () => { zone.style.borderColor='#C0CDE6'; });
    zone.addEventListener('drop', e => {
      e.preventDefault();
      input.files = e.dataTransfer.files;
      input.dispatchEvent(new Event('change'));
    });
  }
}

// ── Notifikasi count polling ─────────────────────────────────
async function pollNotifCount() {
  try {
    const BASE = document.querySelector('meta[name=base-url]')?.content || '';
    const res  = await fetch(BASE + '/api/get_notifications.php');
    const data = await res.json();
    const badge = document.getElementById('notifBadge');
    if (badge) {
      badge.textContent = data.count;
      badge.style.display = data.count > 0 ? 'flex' : 'none';
    }
  } catch(_) {}
}

document.addEventListener('DOMContentLoaded', () => {
  autoDismissFlash();
  initUploadPreview('fotoInput', 'previewImg', 'uploadZone');
  pollNotifCount();
  setInterval(pollNotifCount, 30000);
});

// ══════════════════════════════════════════════════════════════
//  GOOGLE MAPS  –  Karawang center: -6.3052, 107.3193
// ══════════════════════════════════════════════════════════════

const KARAWANG = { lat: -6.3052, lng: 107.3193 };

const MARKER_COLOR = {
  baru:     '#C62828',
  diproses: '#E65100',
  selesai:  '#2E7D32',
  ditolak:  '#9E9E9E',
};

function makeMarkerIcon(color) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="32" height="44" viewBox="0 0 32 44">
    <path d="M16 0C7.2 0 0 7.2 0 16c0 12 16 28 16 28S32 28 32 16C32 7.2 24.8 0 16 0z" fill="${color}" stroke="#fff" stroke-width="1.5"/>
    <circle cx="16" cy="16" r="7" fill="white" opacity="0.9"/>
  </svg>`;
  return {
    url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg),
    scaledSize: new google.maps.Size(32, 44),
    anchor: new google.maps.Point(16, 44),
  };
}

async function loadMapMarkers(map) {
  try {
    const BASE = document.querySelector('meta[name=base-url]')?.content || '';
    const res  = await fetch(BASE + '/api/get_laporan.php');
    const data = await res.json();
    if (!data || !data.length) return;

    const bounds = new google.maps.LatLngBounds();
    data.forEach(item => {
      const lat = parseFloat(item.lat);
      const lng = parseFloat(item.lng);
      if (isNaN(lat) || isNaN(lng)) return;

      const pos    = { lat, lng };
      const marker = new google.maps.Marker({
        position: pos, map,
        title: item.judul,
        icon: makeMarkerIcon(MARKER_COLOR[item.status] || '#9E9E9E'),
        animation: google.maps.Animation.DROP,
      });
      bounds.extend(pos);

      const info = new google.maps.InfoWindow({
        content: `<div style="font-family:'Segoe UI',Arial,sans-serif;max-width:240px;padding:4px 2px">
          <b style="color:#1E3A6E;font-size:13px;display:block;margin-bottom:4px">${item.judul}</b>
          <p style="font-size:12px;color:#607D8B;margin:0 0 6px">📍 ${item.alamat || 'Karawang'}</p>
          <p style="font-size:11px;color:#607D8B;margin:0 0 6px">🏷 ${item.kategori || '-'}</p>
          <span style="background:${MARKER_COLOR[item.status]||'#9E9E9E'};color:#fff;
            padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700">
            ${item.status}</span>
          <p style="font-size:11px;color:#9E9E9E;margin:6px 0 0">📅 ${item.tanggal}</p>
        </div>`
      });
      marker.addListener('click', () => info.open(map, marker));
    });

    if (!bounds.isEmpty()) map.fitBounds(bounds);
  } catch(e) { console.error('Map markers error:', e); }
}

// Mini map – dashboard
function initMiniMap(containerId) {
  if (typeof google === 'undefined' || !google.maps) {
    // Tunggu Google Maps siap
    window._mapCallback = () => initMiniMap(containerId);
    return;
  }
  const map = new google.maps.Map(document.getElementById(containerId), {
    center: KARAWANG, zoom: 13,
    mapTypeControl: false,
    streetViewControl: false,
    fullscreenControl: true,
    zoomControl: true,
    styles: [
      { featureType:'poi.business', stylers:[{visibility:'off'}] },
      { featureType:'transit',      stylers:[{visibility:'off'}] },
    ],
  });
  loadMapMarkers(map);
}

// Full map – peta laporan
function initFullMap(containerId) {
  if (typeof google === 'undefined' || !google.maps) {
    window._mapCallback = () => initFullMap(containerId);
    return;
  }
  const map = new google.maps.Map(document.getElementById(containerId), {
    center: KARAWANG, zoom: 13,
    mapTypeControl: true,
    streetViewControl: true,
    fullscreenControl: true,
  });
  loadMapMarkers(map);
}

// Pick map – form buat laporan
function initPickMap(containerId, latInputId, lngInputId, alamatInputId) {
  if (typeof google === 'undefined' || !google.maps) {
    window._mapCallback = () => initPickMap(containerId, latInputId, lngInputId, alamatInputId);
    return;
  }
  const defLat = parseFloat(document.getElementById(latInputId)?.value) || KARAWANG.lat;
  const defLng = parseFloat(document.getElementById(lngInputId)?.value) || KARAWANG.lng;

  const map = new google.maps.Map(document.getElementById(containerId), {
    center: { lat: defLat, lng: defLng }, zoom: 15,
    mapTypeControl: false, streetViewControl: false,
  });
  const marker = new google.maps.Marker({
    position: { lat: defLat, lng: defLng }, map, draggable: true,
    title: 'Geser ke lokasi kerusakan',
    animation: google.maps.Animation.DROP,
  });
  const geocoder = new google.maps.Geocoder();

  function updatePos(latLng) {
    document.getElementById(latInputId).value  = latLng.lat().toFixed(6);
    document.getElementById(lngInputId).value  = latLng.lng().toFixed(6);
    geocoder.geocode({ location: latLng }, (res, st) => {
      if (st === 'OK' && res[0]) {
        document.getElementById(alamatInputId).value = res[0].formatted_address;
      }
    });
  }

  map.addListener('click',  e => { marker.setPosition(e.latLng); updatePos(e.latLng); });
  marker.addListener('dragend', e => updatePos(e.latLng));

  // Coba ambil lokasi user, fallback ke Karawang
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      p => {
        const loc = { lat: p.coords.latitude, lng: p.coords.longitude };
        map.setCenter(loc);
        marker.setPosition(loc);
        updatePos(new google.maps.LatLng(loc.lat, loc.lng));
      },
      () => {
        // Ditolak, pakai Karawang
        updatePos(new google.maps.LatLng(KARAWANG.lat, KARAWANG.lng));
      }
    );
  } else {
    updatePos(new google.maps.LatLng(KARAWANG.lat, KARAWANG.lng));
  }
}

// Detail map – 1 marker
function initDetailMap(containerId, lat, lng, title) {
  if (typeof google === 'undefined' || !google.maps) {
    window._mapCallback = () => initDetailMap(containerId, lat, lng, title);
    return;
  }
  const map = new google.maps.Map(document.getElementById(containerId), {
    center: { lat, lng }, zoom: 16,
    mapTypeControl: false, streetViewControl: false, fullscreenControl: true,
  });
  const marker = new google.maps.Marker({
    position: { lat, lng }, map, title,
    icon: makeMarkerIcon('#C62828'),
    animation: google.maps.Animation.DROP,
  });
  const info = new google.maps.InfoWindow({ content: `<b style="font-size:13px">${title}</b>` });
  marker.addListener('click', () => info.open(map, marker));
  info.open(map, marker); // langsung buka
}

// Google Maps callback global
window.initGoogleMaps = function() {
  console.log('Google Maps loaded ✓');
  if (typeof window._mapCallback === 'function') {
    window._mapCallback();
    window._mapCallback = null;
  }
};

// ══════════════════════════════════════════════════════════════
//  CHART.JS
// ══════════════════════════════════════════════════════════════
function loadChartJS(cb) {
  if (window.Chart) { cb(); return; }
  const s = document.createElement('script');
  s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js';
  s.onload = cb;
  document.head.appendChild(s);
}

async function initBarBulan(canvasId, apiUrl) {
  loadChartJS(async () => {
    try {
      const res  = await fetch(apiUrl);
      const data = await res.json();
      const ctx  = document.getElementById(canvasId);
      if (!ctx) return;
      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: data.labels,
          datasets: [{ label: 'Laporan', data: data.values, backgroundColor: '#2962FF', borderRadius: 6 }]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#F0F4FF' } },
            x: { grid: { display: false } }
          }
        }
      });
    } catch(e) { console.error('Chart error:', e); }
  });
}

// ══════════════════════════════════════════════════════════════
//  initPickMapFull – Peta lengkap: zoom, search Places, input manual
// ══════════════════════════════════════════════════════════════
function initPickMapFull(containerId, latId, lngId, alamatId, searchId) {
  if (typeof google === 'undefined' || !google.maps) {
    window._mapCallback = () => initPickMapFull(containerId,latId,lngId,alamatId,searchId);
    return;
  }

  const defLat = parseFloat(document.getElementById(latId)?.value)  || KARAWANG.lat;
  const defLng = parseFloat(document.getElementById(lngId)?.value) || KARAWANG.lng;

  const map = new google.maps.Map(document.getElementById(containerId), {
    center: { lat: defLat, lng: defLng },
    zoom: 15,
    mapTypeControl: true,
    mapTypeControlOptions: { style: google.maps.MapTypeControlStyle.DROPDOWN_MENU },
    streetViewControl: true,
    fullscreenControl: true,
    zoomControl: true,
  });

  const marker = new google.maps.Marker({
    position: { lat: defLat, lng: defLng },
    map,
    draggable: true,
    animation: google.maps.Animation.DROP,
    title: 'Geser ke lokasi kerusakan',
  });

  const geocoder = new google.maps.Geocoder();

  function setPos(latLng) {
    const lat = latLng.lat();
    const lng = latLng.lng();
    document.getElementById(latId).value = lat.toFixed(6);
    document.getElementById(lngId).value = lng.toFixed(6);
    marker.setPosition(latLng);
    map.panTo(latLng);

    // Reverse geocode → isi alamat otomatis
    geocoder.geocode({ location: latLng }, (res, st) => {
      if (st === 'OK' && res[0]) {
        const el = document.getElementById(alamatId);
        if (el && !el._manual) el.value = res[0].formatted_address;
      }
    });
  }

  // Klik peta
  map.addListener('click', e => { marker.setAnimation(null); setPos(e.latLng); });
  marker.addListener('dragend', e => setPos(e.latLng));

  // Input alamat manual → tandai user sudah ketik sendiri
  const alamatEl = document.getElementById(alamatId);
  if (alamatEl) {
    alamatEl.addEventListener('input', () => { alamatEl._manual = true; });
    alamatEl.addEventListener('blur', () => {
      if (alamatEl._manual && alamatEl.value.length > 5) {
        // Geocode manual input
        geocoder.geocode({ address: alamatEl.value + ', Karawang' }, (res, st) => {
          if (st === 'OK' && res[0]) {
            const loc = res[0].geometry.location;
            setPos(loc);
            alamatEl._manual = false;
          }
        });
      }
    });
  }

  // Search box dengan Places Autocomplete
  const searchEl = document.getElementById(searchId);
  if (searchEl && google.maps.places) {
    const autocomplete = new google.maps.places.Autocomplete(searchEl, {
      bounds: new google.maps.LatLngBounds(
        new google.maps.LatLng(-6.45, 107.15),
        new google.maps.LatLng(-6.15, 107.55)
      ),
      strictBounds: false,
      componentRestrictions: { country: 'id' },
    });
    autocomplete.addListener('place_changed', () => {
      const place = autocomplete.getPlace();
      if (!place.geometry) return;
      map.setCenter(place.geometry.location);
      map.setZoom(17);
      setPos(place.geometry.location);
      if (alamatEl) { alamatEl.value = place.formatted_address || searchEl.value; alamatEl._manual = false; }
      searchEl.value = '';
    });
  }

  // Coba ambil lokasi GPS user
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      p => {
        const loc = new google.maps.LatLng(p.coords.latitude, p.coords.longitude);
        map.setCenter(loc); map.setZoom(17);
        setPos(loc);
      },
      () => { setPos(new google.maps.LatLng(defLat, defLng)); }
    );
  }
}
