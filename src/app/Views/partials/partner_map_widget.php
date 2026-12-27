<?php
/**
 * Shared Interactive Partner Map Widget (Leaflet + MarkerCluster + Filters + GPS Distance)
 * Expected vars: $tenants, $linkedIds, $states, $segments, $isClient, $mapHeight (e.g. '640px' or 'calc(100vh - 68px)')
 */
$mapHeight = $mapHeight ?? '640px';
$isClient  = $isClient ?? false;
$linkedIds = $linkedIds ?? [];

$segmentMeta = [];
foreach ($segments as $k => $seg) {
    $segmentMeta[$k] = [
        'label' => $seg['label'],
        'icon'  => $seg['icon'],
    ];
}

$mapStores = [];
foreach ($tenants as $t) {
    $hideAddr = (int) ($t->hide_exact_address ?? 0) === 1;
    $mode = (string) ($t->service_mode ?? 'local');
    $radiusKm = (int) ($t->service_radius_km ?? 10);
    $bizType = (string) ($t->business_type ?? 'establishment');

    $mapStores[] = [
        'id'                 => (int) $t->id,
        'name'               => (string) $t->company_name,
        'slug'               => (string) $t->slug,
        'segment'            => (string) ($t->segment ?: 'petshop'),
        'business_type'      => $bizType,
        'service_mode'       => $mode,
        'service_mode_label' => \App\Libraries\TenantHelper::serviceModeBadge($mode, $radiusKm),
        'service_radius_km'  => $radiusKm,
        'hide_exact_address' => $hideAddr,
        'is_verified'        => (int) ($t->is_verified ?? 0) === 1,
        'instagram_handle'   => \App\Libraries\TenantHelper::normalizeHandle($t->instagram ?? null),
        'instagram_url'      => \App\Libraries\TenantHelper::instagramUrl($t->instagram ?? null),
        'segment_label'      => $segmentMeta[$t->segment]['label'] ?? 'Parceiro Pet',
        'segment_icon'       => $segmentMeta[$t->segment]['icon'] ?? 'fa-paw',
        'logo'               => $t->logo ?: null,
        'primary_color'      => \App\Libraries\TenantHelper::sanitizeHexColor($t->primary_color, '#4f46e5'),
        'secondary_color'    => \App\Libraries\TenantHelper::sanitizeHexColor($t->secondary_color, '#7c3aed'),
        'phone'              => $t->phone ?: null,
        'address'            => $hideAddr ? '' : ($t->address ?: ''),
        'city'               => $t->city ?: '',
        'state'              => $t->state ?: '',
        'lat'                => (float) $t->latitude,
        'lng'                => (float) $t->longitude,
        'opening_hours'      => $t->opening_hours ?: '',
        'bio'                => $t->bio ?: '',
        'services_count'     => (int) ($t->services_count ?? 0),
        'avg_rating'         => isset($t->avg_rating) && $t->avg_rating !== null ? (float) $t->avg_rating : null,
        'reviews_count'      => (int) ($t->reviews_count ?? 0),
        'is_linked'          => in_array((int) $t->id, $linkedIds, true),
    ];
}
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin="">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" crossorigin="">

<style>
.mz-map-shell {
    display: flex;
    height: <?= esc($mapHeight) ?>;
    min-height: 540px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
}
.mz-map-sidebar {
    width: 370px;
    min-width: 320px;
    background: #f8fafc;
    border-right: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.mz-map-filters {
    padding: 16px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
}
.mz-map-list {
    flex: 1;
    overflow-y: auto;
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.mz-store-item {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 12px 14px;
    cursor: pointer;
    transition: all 0.2s ease;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    overflow: hidden;
}
.mz-store-item * {
    max-width: 100%;
}
.mz-store-title {
    font-weight: 700;
    color: #0f172a;
    font-size: 0.94rem;
    line-height: 1.3;
    word-break: break-word;
    overflow-wrap: anywhere;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.mz-store-sub {
    font-size: 0.8rem;
    color: #64748b;
    word-break: break-word;
    overflow-wrap: anywhere;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mz-store-item .badge,
.mz-detail-drawer .badge {
    white-space: normal !important;
    text-align: left;
    line-height: 1.25;
    word-break: break-word;
    max-width: 100%;
    font-size: 0.72rem;
}
.mz-store-item:hover {
    border-color: #6366f1;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.08);
}
.mz-store-item.active {
    border-color: #4f46e5;
    box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.16);
    background: #f8faff;
}
.mz-store-avatar {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    border: 1px solid #e2e8f0;
    background: #ffffff;
}
.mz-map-stage {
    flex: 1;
    position: relative;
    display: flex;
    flex-direction: column;
}
#mzPartnerMap {
    flex: 1;
    width: 100%;
    height: 100%;
    z-index: 1;
}
.mz-detail-drawer {
    position: absolute;
    bottom: 16px;
    left: 16px;
    right: 16px;
    max-width: 560px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 18px 20px;
    box-shadow: 0 18px 40px rgba(15, 23, 42, 0.22);
    z-index: 500;
    display: none;
}
.mz-pin {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #ffffff;
    border: 3px solid #4f46e5;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    transition: transform 0.2s ease;
}
.mz-pin:hover {
    transform: scale(1.12);
}
.mz-pin img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.mz-mobile-bar {
    display: none;
}
.mz-detail-handle {
    display: none;
}
.mz-detail-backdrop {
    display: none;
}
@media (max-width: 991.98px) {
    .mz-map-shell {
        display: block;
        height: auto;
        min-height: 0;
        border-radius: 14px;
        overflow: hidden;
    }
    .mz-mobile-bar {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding: 10px 12px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
    }
    .mz-mobile-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
    }
    .mz-mobile-tab {
        border: none;
        background: transparent;
        color: #475569;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 8px 10px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .mz-mobile-tab.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .mz-map-sidebar {
        display: block;
        width: 100%;
        min-width: 0;
        max-height: none;
        border-right: none;
        border-top: none;
        overflow: visible;
    }
    /* Filters hidden cleanly with zero reserved height on mobile */
    .mz-map-filters {
        display: none;
        padding: 12px;
        border-bottom: 1px solid #e2e8f0;
    }
    .mz-map-filters.mobile-open {
        display: block;
    }
    /* List hidden when in Map view, full scrollable when in List view */
    .mz-map-shell[data-mobile-view="map"] .mz-map-list {
        display: none;
    }
    .mz-map-shell[data-mobile-view="list"] .mz-map-stage {
        display: none;
    }
    .mz-map-shell[data-mobile-view="list"] .mz-map-list {
        display: flex;
        flex-direction: column;
        max-height: none;
        overflow-y: visible;
        padding: 12px;
    }
    .mz-map-stage {
        display: block;
        flex: none;
        width: 100%;
        height: calc(100dvh - 172px);
        min-height: 460px;
        position: relative;
        overflow: hidden;
    }
    #mzPartnerMap {
        display: block;
        flex: none;
        width: 100% !important;
        height: 100% !important;
    }
    /* Mobile Bottom Sheet for selected partner details */
    .mz-detail-backdrop.show {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.42);
        z-index: 1040;
    }
    .mz-detail-drawer {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        max-width: 100%;
        max-height: 76dvh;
        overflow-y: auto;
        border-radius: 22px 22px 0 0;
        padding: 14px 18px calc(18px + env(safe-area-inset-bottom, 0px));
        z-index: 1050;
        border-left: none;
        border-right: none;
        border-bottom: none;
        box-shadow: 0 -14px 36px rgba(15, 23, 42, 0.28);
    }
    .mz-detail-handle {
        display: block;
        width: 42px;
        height: 4px;
        border-radius: 999px;
        background: #cbd5e1;
        margin: 0 auto 12px;
    }
    .mz-pin {
        width: 40px;
        height: 40px;
    }
}
</style>

<div class="mz-map-shell" id="mzMapShell" data-mobile-view="map">
    <!-- Mobile Top Bar: Quick Search + Filters Toggle + Map/List Switcher -->
    <div class="mz-mobile-bar">
        <div class="d-flex gap-2 align-items-center">
            <div class="input-group input-group-sm flex-grow-1">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" id="mzMobileSearch" class="form-control border-start-0" placeholder="Buscar loja, Pet Sitter ou cidade...">
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm px-2 text-nowrap fw-semibold" id="mzMobileFilterToggle" title="Abrir filtros">
                <i class="fas fa-sliders me-1"></i> Filtros
            </button>
            <button type="button" class="btn btn-outline-success btn-sm px-2" id="mzMobileGpsBtn" title="Perto de mim (GPS)">
                <i class="fas fa-location-crosshairs"></i>
            </button>
        </div>
        <div class="mz-mobile-tabs">
            <button type="button" class="mz-mobile-tab active" data-view="map" id="mzTabMap">
                <i class="fas fa-map-marked-alt text-primary"></i> Mapa
            </button>
            <button type="button" class="mz-mobile-tab" data-view="list" id="mzTabList">
                <i class="fas fa-list-ul text-primary"></i> Lista (<span id="mzMobileCount">0</span>)
            </button>
        </div>
    </div>

    <!-- Left Sidebar: Filters + Partner List -->
    <div class="mz-map-sidebar">
        <div class="mz-map-filters" id="mzFiltersPanel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark small">
                    <i class="fas fa-filter text-primary me-1"></i> Filtrar Parceiros
                </span>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill" id="mzCountBadge">0 encontrados</span>
            </div>

            <div class="input-group input-group-sm mb-2">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" id="mzFilterSearch" class="form-control border-start-0" placeholder="Buscar por nome, cidade ou bairro...">
            </div>

            <div class="row g-2 mb-2">
                <div class="col-12">
                    <select id="mzFilterBizType" class="form-select form-select-sm">
                        <option value="">Todos (Lojas + Profissionais Autônomos)</option>
                        <option value="establishment">Apenas Estabelecimentos (Pet Shop, Hotel, Clínica)</option>
                        <option value="autonomous">Apenas Profissionais Autônomos (Pet Sitter, Passeador, Adestrador...)</option>
                    </select>
                </div>
                <div class="col-5">
                    <select id="mzFilterState" class="form-select form-select-sm">
                        <option value="">Todos os Estados</option>
                        <?php foreach ($states as $uf): ?>
                            <option value="<?= esc($uf) ?>"><?= esc($uf) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-7">
                    <select id="mzFilterSegment" class="form-select form-select-sm">
                        <option value="">Todas as Especialidades</option>
                        <?php foreach ($segments as $segKey => $segInfo): ?>
                            <option value="<?= esc($segKey) ?>"><?= esc($segInfo['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="mzFilterVerified">
                <label class="form-check-label small fw-semibold text-dark" for="mzFilterVerified">
                    <i class="fas fa-circle-check text-primary me-1"></i> Mostrar somente Verificados
                </label>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm flex-grow-1 fw-semibold" id="mzNearMeBtn">
                    <i class="fas fa-location-crosshairs me-1"></i> Perto de Mim
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="mzResetFiltersBtn" title="Limpar filtros">
                    <i class="fas fa-rotate-left"></i>
                </button>
            </div>
        </div>

        <div class="mz-map-list" id="mzStoreList"></div>
    </div>

    <!-- Right Stage: Leaflet Map + Floating Detail Card (Bottom Sheet on Mobile) -->
    <div class="mz-map-stage">
        <div id="mzPartnerMap"></div>
    </div>
</div>

<div class="mz-detail-backdrop" id="mzDetailBackdrop"></div>
<div class="mz-detail-drawer" id="mzDetailDrawer">
    <div class="mz-detail-handle"></div>
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="mz-store-avatar" id="mzDetailAvatar"></div>
            <div class="min-w-0">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h5 class="fw-bold text-dark mb-0 fs-6" id="mzDetailName"></h5>
                    <span class="badge rounded-pill" id="mzDetailBadge" style="font-size: 0.7rem;"></span>
                </div>
                <div class="small text-muted" id="mzDetailLocation"></div>
            </div>
        </div>
        <button type="button" class="btn-close btn-sm flex-shrink-0" id="mzCloseDetail" aria-label="Fechar"></button>
    </div>

    <p class="small text-secondary mb-2" id="mzDetailBio"></p>
    <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
        <span id="mzDetailHours"></span>
        <span id="mzDetailServices"></span>
        <span id="mzDetailDistance" class="fw-semibold text-primary"></span>
    </div>

    <div class="d-flex flex-wrap gap-2" id="mzDetailActions"></div>
</div>

<!-- Hidden CSRF helper for Tutor Link POST -->
<form id="mzLinkForm" method="post" style="display:none;">
    <?= csrf_field() ?>
</form>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
<script>
(function() {
    const stores = <?= json_encode($mapStores, JSON_UNESCAPED_UNICODE) ?>;
    const isClient = <?= json_encode((bool) $isClient) ?>;

    const map = L.map('mzPartnerMap', {
        center: [-15.793889, -47.882778],
        zoom: 4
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

    const clusterGroup = L.markerClusterGroup({ maxClusterRadius: 48, showCoverageOnHover: false });
    map.addLayer(clusterGroup);

    let userCoords = null;
    let userMarker = null;
    let coverageCircle = null;
    let selectedId = null;
    const markersById = {};

    function escHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function haversineKm(lat1, lng1, lat2, lng2) {
        const toRad = d => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return 6371 * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function createStoreIcon(store) {
        const inner = store.logo
            ? `<img src="${escHtml(store.logo)}" alt="${escHtml(store.name)}">`
            : `<img src="/img/favicon.png" alt="Maszkot" style="width:72%;height:72%;object-fit:contain;">`;
        return L.divIcon({
            className: 'mz-custom-div-icon',
            html: `<div class="mz-pin" style="border-color:${escHtml(store.primary_color)};">${inner}</div>`,
            iconSize: [44, 44],
            iconAnchor: [22, 22]
        });
    }

    function selectStore(store, panToMarker) {
        selectedId = store.id;
        document.querySelectorAll('.mz-store-item').forEach(el => {
            el.classList.toggle('active', Number(el.dataset.id) === store.id);
        });

        if (coverageCircle) {
            map.removeLayer(coverageCircle);
            coverageCircle = null;
        }
        if (store.service_mode === 'home_visit' || store.service_mode === 'both') {
            coverageCircle = L.circle([store.lat, store.lng], {
                radius: (store.service_radius_km || 10) * 1000,
                color: store.primary_color,
                fillColor: store.primary_color,
                fillOpacity: 0.12,
                weight: 2,
                dashArray: '6 4'
            }).addTo(map);
        }

        if (panToMarker) {
            map.setView([store.lat, store.lng], store.service_mode === 'home_visit' ? 12 : Math.max(map.getZoom(), 14), { animate: true });
        }

        const drawer = document.getElementById('mzDetailDrawer');
        const avatar = document.getElementById('mzDetailAvatar');
        avatar.innerHTML = store.logo
            ? `<img src="${escHtml(store.logo)}" alt="${escHtml(store.name)}" style="width:100%;height:100%;object-fit:cover;">`
            : `<i class="fas ${escHtml(store.segment_icon)} fa-lg" style="color:${escHtml(store.primary_color)};"></i>`;

        document.getElementById('mzDetailName').innerHTML = escHtml(store.name) +
            (store.is_verified ? ' <i class="fas fa-circle-check text-primary" title="Parceiro Verificado Maszkot"></i>' : '');
        const badge = document.getElementById('mzDetailBadge');
        badge.textContent = store.segment_label;
        badge.style.background = store.primary_color;
        badge.style.color = '#ffffff';

        const cityState = [store.city, store.state].filter(Boolean).join('/');
        const locTxt = store.hide_exact_address
            ? `${escHtml(cityState || 'Região atendida')} • <span class="text-primary fw-semibold">${escHtml(store.service_mode_label)}</span>`
            : `${escHtml(store.address || cityState || 'Localização verificada')}` + (store.address && cityState ? ` <span class="text-muted">(${escHtml(cityState)})</span>` : '');
        document.getElementById('mzDetailLocation').innerHTML =
            `<i class="fas ${store.service_mode === 'home_visit' ? 'fa-house-chimney-user text-primary' : 'fa-location-dot text-danger'} me-1"></i> ${locTxt}`;

        document.getElementById('mzDetailBio').textContent = store.bio || 'Parceiro oficial da plataforma Maszkot.';
        document.getElementById('mzDetailHours').innerHTML = store.opening_hours
            ? `<i class="far fa-clock me-1"></i> ${escHtml(store.opening_hours)}`
            : '';
        document.getElementById('mzDetailServices').innerHTML =
            `<i class="fas fa-bath me-1"></i> ${store.services_count} serviço(s)` +
            (store.reviews_count > 0 ? ` • <span class="text-warning fw-bold"><i class="fas fa-star"></i> ${Number(store.avg_rating).toFixed(1).replace('.', ',')}</span> <span class="text-muted">(${store.reviews_count})</span>` : '');
        document.getElementById('mzDetailDistance').innerHTML = store._distKm != null
            ? `<i class="fas fa-route me-1"></i> a ${store._distKm.toFixed(1).replace('.', ',')} km de você`
            : '';

        const actions = document.getElementById('mzDetailActions');
        let html = `<a href="/${encodeURIComponent(store.slug)}/agendar" class="btn btn-sm fw-bold text-white" style="background:${escHtml(store.primary_color)};">
            <i class="fas fa-calendar-check me-1"></i> Agendar Online
        </a>`;

        html += `<a href="/${encodeURIComponent(store.slug)}" target="_blank" class="btn btn-outline-dark btn-sm fw-semibold">
            <i class="fas fa-store me-1"></i> Página
        </a>`;

        if (!store.hide_exact_address) {
            html += `<a href="https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(store.lat + ',' + store.lng)}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm fw-semibold">
                <i class="fas fa-directions me-1"></i> Como Chegar
            </a>`;
        }

        if (store.instagram_url) {
            html += `<a href="${escHtml(store.instagram_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm fw-semibold text-white" style="background: linear-gradient(135deg, #f58529 0%, #dd2a7b 55%, #8134af 100%);">
                <i class="fab fa-instagram me-1"></i> ${escHtml(store.instagram_handle)}
            </a>`;
        }

        if (store.phone) {
            const wa = store.phone.replace(/\D+/g, '');
            const msg = encodeURIComponent('Olá! Encontrei o ' + store.name + ' no Mapa Maszkot e gostaria de informações.');
            html += `<a href="https://api.whatsapp.com/send?phone=55${encodeURIComponent(wa)}&text=${msg}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm fw-semibold">
                <i class="fab fa-whatsapp me-1"></i> WhatsApp
            </a>`;
        }

        if (isClient) {
            if (store.is_linked) {
                html += `<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 d-inline-flex align-items-center px-3">
                    <i class="fas fa-check-circle me-1"></i> Já Vinculado
                </span>`;
            } else {
                html += `<button type="button" class="btn btn-dark btn-sm fw-semibold" onclick="window.mzLinkToStore('${escHtml(store.slug)}')">
                    <i class="fas fa-link me-1"></i> Vincular Meus Pets
                </button>`;
            }
        } else {
            html += `<a href="/meu-pet/register?store=${encodeURIComponent(store.slug)}" class="btn btn-dark btn-sm fw-semibold">
                <i class="fas fa-paw me-1"></i> Cadastrar Meu Pet Aqui
            </a>`;
        }

        actions.innerHTML = html;
        drawer.style.display = 'block';
        const bd = document.getElementById('mzDetailBackdrop');
        if (bd) bd.classList.add('show');

        // Position drawer inside map stage on desktop, or as fixed bottom sheet on mobile
        const stage = document.querySelector('.mz-map-stage');
        if (window.innerWidth >= 992 && stage && drawer.parentElement !== stage) {
            stage.appendChild(drawer);
        } else if (window.innerWidth < 992 && drawer.parentElement !== document.body) {
            document.body.appendChild(drawer);
        }
    }

    window.mzLinkToStore = function(slug) {
        const form = document.getElementById('mzLinkForm');
        form.action = '/' + encodeURIComponent(slug) + '/vincular';
        form.submit();
    };

    function closeDetailDrawer() {
        document.getElementById('mzDetailDrawer').style.display = 'none';
        const bd = document.getElementById('mzDetailBackdrop');
        if (bd) bd.classList.remove('show');
    }
    document.getElementById('mzCloseDetail').addEventListener('click', closeDetailDrawer);
    document.getElementById('mzDetailBackdrop').addEventListener('click', closeDetailDrawer);

    // Mobile Map / List Switcher & Collapsible Filters
    const mapShell = document.getElementById('mzMapShell');
    function setMobileView(viewName) {
        if (!mapShell) return;
        mapShell.dataset.mobileView = viewName;
        document.querySelectorAll('.mz-mobile-tab').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.view === viewName);
        });
        if (viewName === 'map') {
            setTimeout(() => map.invalidateSize(), 120);
        }
    }
    document.querySelectorAll('.mz-mobile-tab').forEach(btn => {
        btn.addEventListener('click', () => setMobileView(btn.dataset.view));
    });

    const filterToggleBtn = document.getElementById('mzMobileFilterToggle');
    const filtersPanel = document.getElementById('mzFiltersPanel');
    if (filterToggleBtn && filtersPanel) {
        filterToggleBtn.addEventListener('click', () => {
            const isOpen = filtersPanel.classList.toggle('mobile-open');
            filterToggleBtn.classList.toggle('btn-primary', isOpen);
            filterToggleBtn.classList.toggle('btn-outline-primary', !isOpen);
            setTimeout(() => map.invalidateSize(), 120);
        });
    }

    const mobileSearchInput = document.getElementById('mzMobileSearch');
    const desktopSearchInput = document.getElementById('mzFilterSearch');
    if (mobileSearchInput && desktopSearchInput) {
        mobileSearchInput.addEventListener('input', () => {
            desktopSearchInput.value = mobileSearchInput.value;
            render(false);
        });
        desktopSearchInput.addEventListener('input', () => {
            mobileSearchInput.value = desktopSearchInput.value;
        });
    }
    const mobileGpsBtn = document.getElementById('mzMobileGpsBtn');
    if (mobileGpsBtn) {
        mobileGpsBtn.addEventListener('click', () => document.getElementById('mzNearMeBtn').click());
    }

    function render(fitBounds) {
        const q = document.getElementById('mzFilterSearch').value.trim().toLowerCase();
        const st = document.getElementById('mzFilterState').value;
        const seg = document.getElementById('mzFilterSegment').value;
        const btype = document.getElementById('mzFilterBizType').value;
        const onlyVer = document.getElementById('mzFilterVerified').checked;

        let filtered = stores.map(s => {
            s._distKm = userCoords ? haversineKm(userCoords.lat, userCoords.lng, s.lat, s.lng) : null;
            return s;
        }).filter(s => {
            if (onlyVer && !s.is_verified) return false;
            if (btype && s.business_type !== btype) return false;
            if (st && s.state !== st) return false;
            if (seg && s.segment !== seg) return false;
            if (q) {
                const hay = (s.name + ' ' + s.city + ' ' + s.state + ' ' + s.address + ' ' + s.segment_label + ' ' + s.service_mode_label).toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        if (userCoords) {
            filtered.sort((a, b) => (a._distKm ?? 999999) - (b._distKm ?? 999999));
        }

        document.getElementById('mzCountBadge').textContent = filtered.length + (filtered.length === 1 ? ' encontrado' : ' encontrados');
        const mCount = document.getElementById('mzMobileCount');
        if (mCount) mCount.textContent = String(filtered.length);

        clusterGroup.clearLayers();
        const listEl = document.getElementById('mzStoreList');
        listEl.innerHTML = '';

        if (filtered.length === 0) {
            listEl.innerHTML = `<div class="text-center text-muted py-5 px-3">
                <i class="fas fa-map-pin fa-2x mb-2 opacity-50"></i>
                <div class="fw-semibold text-dark">Nenhum estabelecimento encontrado</div>
                <div class="small">Tente limpar os filtros ou buscar outra cidade.</div>
            </div>`;
            return;
        }

        const bounds = [];
        filtered.forEach(store => {
            const marker = L.marker([store.lat, store.lng], { icon: createStoreIcon(store) });
            marker.on('click', () => selectStore(store, true));
            clusterGroup.addLayer(marker);
            markersById[store.id] = marker;
            bounds.push([store.lat, store.lng]);

            const card = document.createElement('div');
            card.className = 'mz-store-item' + (store.id === selectedId ? ' active' : '');
            card.dataset.id = store.id;

            const avatarHtml = store.logo
                ? `<img src="${escHtml(store.logo)}" alt="${escHtml(store.name)}" style="width:100%;height:100%;object-fit:cover;">`
                : `<i class="fas ${escHtml(store.segment_icon)}" style="color:${escHtml(store.primary_color)};"></i>`;

            const cityUf = [store.city, store.state].filter(Boolean).join('/');
            const verifiedIcon = store.is_verified
                ? ` <i class="fas fa-circle-check text-primary" title="Parceiro Verificado Maszkot"></i>`
                : '';
            const modeBadge = store.service_mode === 'home_visit'
                ? `<span class="badge bg-info bg-opacity-10 text-info"><i class="fas fa-house-user me-1"></i>A Domicílio (${store.service_radius_km}km)</span>`
                : (store.business_type === 'autonomous' ? `<span class="badge bg-secondary bg-opacity-10 text-dark">Autônomo</span>` : '');
            const ratingBadge = store.reviews_count > 0
                ? `<span class="badge bg-warning bg-opacity-25 text-dark"><i class="fas fa-star text-warning me-1"></i>${Number(store.avg_rating).toFixed(1).replace('.', ',')} (${store.reviews_count})</span>`
                : '';
            const distBadge = store._distKm != null
                ? `<span class="badge bg-primary bg-opacity-10 text-primary">${store._distKm.toFixed(1).replace('.', ',')} km</span>`
                : '';
            const linkedBadge = store.is_linked
                ? `<span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check me-1"></i>Seu Parceiro</span>`
                : '';

            card.innerHTML = `
                <div class="d-flex align-items-start gap-2" style="width:100%; min-width:0;">
                    <div class="mz-store-avatar">${avatarHtml}</div>
                    <div class="flex-grow-1" style="min-width:0; overflow:hidden;">
                        <div class="mz-store-title">${escHtml(store.name)}${verifiedIcon}</div>
                        <div class="mz-store-sub mt-1">
                            <i class="fas fa-location-dot text-danger me-1"></i>${escHtml(cityUf || store.address || 'Brasil')}
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2" style="min-width:0;">
                            <span class="badge bg-light text-dark border">${escHtml(store.segment_label)}</span>
                            ${modeBadge}
                            ${ratingBadge}
                            ${distBadge}
                            ${linkedBadge}
                        </div>
                    </div>
                </div>
            `;
            card.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    setMobileView('map');
                    setTimeout(() => {
                        map.invalidateSize();
                        selectStore(store, true);
                    }, 160);
                } else {
                    selectStore(store, true);
                }
            });
            listEl.appendChild(card);
        });

        if (fitBounds && bounds.length > 0) {
            if (bounds.length === 1) {
                map.setView(bounds[0], 14);
            } else {
                map.fitBounds(bounds, { padding: [45, 45], maxZoom: 13 });
            }
        }
    }

    document.getElementById('mzFilterSearch').addEventListener('input', () => render(false));
    document.getElementById('mzFilterBizType').addEventListener('change', () => render(true));
    document.getElementById('mzFilterState').addEventListener('change', () => render(true));
    document.getElementById('mzFilterSegment').addEventListener('change', () => render(true));
    document.getElementById('mzFilterVerified').addEventListener('change', () => render(true));

    document.getElementById('mzResetFiltersBtn').addEventListener('click', () => {
        document.getElementById('mzFilterSearch').value = '';
        if (mobileSearchInput) mobileSearchInput.value = '';
        document.getElementById('mzFilterBizType').value = '';
        document.getElementById('mzFilterState').value = '';
        document.getElementById('mzFilterSegment').value = '';
        document.getElementById('mzFilterVerified').checked = false;
        render(true);
    });

    document.getElementById('mzNearMeBtn').addEventListener('click', function() {
        if (!navigator.geolocation) {
            alert('Seu navegador não suporta geolocalização GPS.');
            return;
        }
        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Localizando...';
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                userCoords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                if (userMarker) map.removeLayer(userMarker);
                userMarker = L.circleMarker([userCoords.lat, userCoords.lng], {
                    radius: 9,
                    fillColor: '#2563eb',
                    color: '#ffffff',
                    weight: 3,
                    fillOpacity: 1
                }).addTo(map).bindPopup('<strong>Você está aqui</strong>').openPopup();

                map.setView([userCoords.lat, userCoords.lng], 12);
                render(false);
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check text-success me-1"></i> Ordenado por Distância';
            },
            function() {
                alert('Não foi possível obter sua localização. Verifique a permissão de GPS no navegador.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-location-crosshairs me-1"></i> Perto de Mim';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    render(true);

    // Keep Leaflet strictly synced to its container dimensions on initial load, rotation, or filter toggle
    const mapEl = document.getElementById('mzPartnerMap');
    function refreshMapSize(refit) {
        map.invalidateSize({ pan: false });
        if (refit) render(true);
    }
    if (window.ResizeObserver && mapEl) {
        const ro = new ResizeObserver(() => {
            requestAnimationFrame(() => map.invalidateSize({ pan: false }));
        });
        ro.observe(mapEl);
    }
    window.addEventListener('load', () => refreshMapSize(true));
    window.addEventListener('orientationchange', () => setTimeout(() => refreshMapSize(false), 250));
    setTimeout(() => refreshMapSize(true), 150);
    setTimeout(() => refreshMapSize(false), 600);
})();
</script>
