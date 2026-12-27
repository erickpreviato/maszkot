<?php
/**
 * Reusable Interactive Geolocation Picker (Leaflet + OpenStreetMap Nominatim + GPS)
 * Variables accepted (all optional):
 *   $geoAddress, $geoCity, $geoState, $geoLat, $geoLng, $geoInputClass
 */
$geoAddress    = $geoAddress ?? old('address') ?? '';
$geoCity       = $geoCity ?? old('city') ?? '';
$geoState      = strtoupper((string) ($geoState ?? old('state') ?? ''));
$geoLat        = $geoLat ?? old('latitude') ?? '';
$geoLng        = $geoLng ?? old('longitude') ?? '';
$geoInputClass = $geoInputClass ?? 'form-control';

$brazilStates = [
    'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas',
    'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo',
    'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul',
    'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
    'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
    'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina',
    'SP' => 'São Paulo', 'SE' => 'Sergipe', 'TO' => 'Tocantins',
];
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

<div class="p-3 rounded-3 mb-4" style="background: #f8fafc; border: 1px solid #cbd5e1;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <div class="fw-bold text-dark">
                <i class="fas fa-map-location-dot text-primary me-1"></i> Localização no Mapa Maszkot <span class="text-danger">*</span>
            </div>
            <div class="small text-muted">Obrigatório para que tutores da sua região encontrem seu estabelecimento no Mapa de Parceiros.</div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="geoSearchBtn">
                <i class="fas fa-magnifying-glass-location me-1"></i> Buscar Endereço
            </button>
            <button type="button" class="btn btn-outline-success btn-sm" id="geoGpsBtn">
                <i class="fas fa-crosshairs me-1"></i> Usar GPS
            </button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-5">
            <label for="address" class="form-label fw-semibold small mb-1">Endereço Completo (Rua, Nº, Bairro)</label>
            <input type="text" name="address" id="address" class="<?= esc($geoInputClass) ?>" placeholder="Ex: Av. Paulista, 1000 - Bela Vista" value="<?= esc($geoAddress) ?>">
        </div>
        <div class="col-md-4">
            <label for="city" class="form-label fw-semibold small mb-1">Cidade <span class="text-danger">*</span></label>
            <input type="text" name="city" id="city" class="<?= esc($geoInputClass) ?>" required placeholder="Ex: São Paulo" value="<?= esc($geoCity) ?>">
        </div>
        <div class="col-md-3">
            <label for="state" class="form-label fw-semibold small mb-1">Estado (UF) <span class="text-danger">*</span></label>
            <select name="state" id="state" class="<?= esc($geoInputClass) ?>" required>
                <option value="">Selecione...</option>
                <?php foreach ($brazilStates as $uf => $name): ?>
                    <option value="<?= esc($uf) ?>" <?= $geoState === $uf ? 'selected' : '' ?>><?= esc($uf) ?> - <?= esc($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div id="geoPickerMap" style="height: 290px; width: 100%; border-radius: 12px; border: 1px solid #cbd5e1; z-index: 1;"></div>
    <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
        <small class="text-muted" id="geoStatusText">
            <i class="fas fa-hand-pointer me-1 text-primary"></i> Clique no mapa ou arraste o marcador para definir a posição exata da loja.
        </small>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="latitude" class="form-label fw-semibold small mb-1">Latitude <span class="text-danger">*</span></label>
            <input type="text" name="latitude" id="latitude" class="<?= esc($geoInputClass) ?>" required placeholder="-23.5649170" value="<?= esc($geoLat) ?>" inputmode="decimal">
        </div>
        <div class="col-md-6">
            <label for="longitude" class="form-label fw-semibold small mb-1">Longitude <span class="text-danger">*</span></label>
            <input type="text" name="longitude" id="longitude" class="<?= esc($geoInputClass) ?>" required placeholder="-46.6520100" value="<?= esc($geoLng) ?>" inputmode="decimal">
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function() {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const addrInput = document.getElementById('address');
    const cityInput = document.getElementById('city');
    const stateInput = document.getElementById('state');
    const statusText = document.getElementById('geoStatusText');

    const initLat = parseFloat(latInput.value);
    const initLng = parseFloat(lngInput.value);
    const hasInit = !isNaN(initLat) && !isNaN(initLng);

    const map = L.map('geoPickerMap', {
        center: hasInit ? [initLat, initLng] : [-15.793889, -47.882778],
        zoom: hasInit ? 15 : 4
    });

    const streets = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri',
        maxZoom: 19
    }).addTo(map);
    const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri',
        maxZoom: 19
    });
    const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
        maxZoom: 19
    });
    L.control.layers({ 'Ruas & Cidades': streets, 'Satélite': satellite, 'OpenStreetMap': osm }, null, { position: 'topright' }).addTo(map);

    let marker = null;

    function setMarker(lat, lng, shouldZoom) {
        const fixedLat = Number(lat).toFixed(7);
        const fixedLng = Number(lng).toFixed(7);
        latInput.value = fixedLat;
        lngInput.value = fixedLng;

        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function(ev) {
                const p = ev.target.getLatLng();
                latInput.value = p.lat.toFixed(7);
                lngInput.value = p.lng.toFixed(7);
                statusText.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i> Posição atualizada: ' + latInput.value + ', ' + lngInput.value;
            });
        } else {
            marker.setLatLng([lat, lng]);
        }

        if (shouldZoom) {
            map.setView([lat, lng], 16);
        }
        statusText.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i> Localização marcada: ' + fixedLat + ', ' + fixedLng;
    }

    if (hasInit) {
        setMarker(initLat, initLng, false);
    }

    map.on('click', function(e) {
        setMarker(e.latlng.lat, e.latlng.lng, false);
        reverseGeocodeIfEmpty(e.latlng.lat, e.latlng.lng);
    });

    function syncFromManualInputs() {
        const la = parseFloat(latInput.value.replace(',', '.'));
        const lo = parseFloat(lngInput.value.replace(',', '.'));
        if (!isNaN(la) && !isNaN(lo) && la >= -90 && la <= 90 && lo >= -180 && lo <= 180) {
            setMarker(la, lo, true);
        }
    }
    latInput.addEventListener('change', syncFromManualInputs);
    lngInput.addEventListener('change', syncFromManualInputs);

    const stateNameToUf = {
        'acre':'AC','alagoas':'AL','amapá':'AP','amapa':'AP','amazonas':'AM','bahia':'BA','ceará':'CE','ceara':'CE',
        'distrito federal':'DF','espírito santo':'ES','espirito santo':'ES','goiás':'GO','goias':'GO','maranhão':'MA','maranhao':'MA',
        'mato grosso':'MT','mato grosso do sul':'MS','minas gerais':'MG','pará':'PA','para':'PA','paraíba':'PB','paraiba':'PB',
        'paraná':'PR','parana':'PR','pernambuco':'PE','piauí':'PI','piaui':'PI','rio de janeiro':'RJ','rio grande do norte':'RN',
        'rio grande do sul':'RS','rondônia':'RO','rondonia':'RO','roraima':'RR','santa catarina':'SC','são paulo':'SP','sao paulo':'SP',
        'sergipe':'SE','tocantins':'TO'
    };

    function reverseGeocodeIfEmpty(lat, lng) {
        if (cityInput.value.trim() !== '' && stateInput.value !== '') return;
        fetch('https://nominatim.openstreetmap.org/reverse?format=json&accept-language=pt-BR&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng))
            .then(r => r.json())
            .then(data => {
                if (!data || !data.address) return;
                const a = data.address;
                const city = a.city || a.town || a.village || a.municipality || '';
                if (cityInput.value.trim() === '' && city) cityInput.value = city;
                if (stateInput.value === '' && a.state) {
                    const uf = stateNameToUf[a.state.toLowerCase()];
                    if (uf) stateInput.value = uf;
                }
                if (addrInput.value.trim() === '' && a.road) {
                    addrInput.value = a.road + (a.house_number ? ', ' + a.house_number : '') + (a.suburb ? ' - ' + a.suburb : '');
                }
            })
            .catch(() => {});
    }

    document.getElementById('geoSearchBtn').addEventListener('click', function() {
        const parts = [addrInput.value.trim(), cityInput.value.trim(), stateInput.value, 'Brasil'].filter(Boolean);
        if (parts.length <= 1) {
            statusText.innerHTML = '<i class="fas fa-exclamation-circle text-warning me-1"></i> Digite o endereço ou a cidade antes de buscar.';
            return;
        }
        statusText.innerHTML = '<i class="fas fa-spinner fa-spin me-1 text-primary"></i> Buscando coordenadas para: ' + parts.join(', ') + '...';
        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=br&accept-language=pt-BR&q=' + encodeURIComponent(parts.join(', ')))
            .then(r => r.json())
            .then(list => {
                if (Array.isArray(list) && list.length > 0) {
                    setMarker(parseFloat(list[0].lat), parseFloat(list[0].lon), true);
                } else {
                    statusText.innerHTML = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Endereço não encontrado. Tente buscar apenas pela Cidade/UF ou clique diretamente no mapa.';
                }
            })
            .catch(() => {
                statusText.innerHTML = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Não foi possível consultar o mapa agora. Clique diretamente no mapa para posicionar o pino.';
            });
    });

    document.getElementById('geoGpsBtn').addEventListener('click', function() {
        if (!navigator.geolocation) {
            statusText.innerHTML = '<i class="fas fa-exclamation-triangle text-danger me-1"></i> Seu navegador não suporta geolocalização GPS.';
            return;
        }
        statusText.innerHTML = '<i class="fas fa-spinner fa-spin me-1 text-success"></i> Obtendo sua localização atual...';
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                setMarker(pos.coords.latitude, pos.coords.longitude, true);
                reverseGeocodeIfEmpty(pos.coords.latitude, pos.coords.longitude);
            },
            function() {
                statusText.innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> Permissão de GPS negada ou indisponível. Clique diretamente no mapa.';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    setTimeout(() => map.invalidateSize(), 250);
})();
</script>
