<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Personalizar Dashboard<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
.mz-builder-grid {
    min-height: 160px;
}
.mz-widget-slot {
    cursor: grab;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.mz-widget-slot:active { cursor: grabbing; }
.mz-widget-slot-inner {
    background: #ffffff;
    border: 2px dashed #cbd5e1;
    border-radius: 16px;
    padding: 14px 16px;
    height: 100%;
    transition: border-color 0.2s ease, background 0.2s ease;
}
.mz-widget-slot-inner:hover {
    border-color: var(--primary);
    background: #f8faff;
}
.mz-gallery-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 14px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.mz-gallery-card.in-use {
    border-color: #10b981;
    background: rgba(16, 185, 129, 0.04);
}
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1"><i class="fas fa-sliders text-primary me-2"></i> Personalizar Meu Dashboard</h3>
        <p class="text-muted small mb-0">
            Arraste os cards para reordenar, escolha quantos cabem por linha (<code>1/4</code>, <code>1/3</code>, <code>1/2</code>, <code>2/3</code> ou <code>Largura total</code>) e adicione widgets da galeria abaixo.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/business/dashboard" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Cancelar</a>
        <form action="/business/dashboard/reset-layout" method="post" class="d-inline" onsubmit="return confirm('Restaurar o layout padrão recomendado para o segmento <?= esc($segmentLabel) ?>?');">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                <i class="fas fa-rotate-left me-1"></i> Restaurar Padrão
            </button>
        </form>
        <button type="button" id="mzSaveLayoutBtn" class="btn btn-premium btn-sm rounded-pill px-4">
            <i class="fas fa-save me-1"></i> Salvar Meu Dashboard
        </button>
    </div>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger mb-4"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<form id="mzSaveLayoutForm" action="/business/dashboard/customize" method="post" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="layout_json" id="mzLayoutJsonInput" value="[]">
</form>

<!-- Live 12-Column Grid Preview (SortableJS) -->
<div class="dashboard-card mb-4" style="background: #f8fafc;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold text-dark mb-0"><i class="fas fa-grip text-primary me-2"></i> Prévia da Sua Grade (Arraste para Reordenar)</h5>
            <div class="small text-muted">Dica: coloque 4 cards de <code>1/4</code> para uma linha com 4, 3 cards de <code>1/3</code> para 3 por linha, ou 2 cards de <code>1/2</code> para 2 por linha!</div>
        </div>
        <span class="badge bg-primary rounded-pill px-3 py-2" id="mzActiveCountBadge">0 widgets ativos</span>
    </div>

    <div class="row g-3 mz-builder-grid" id="mzActiveGrid"></div>
</div>

<!-- Widget Gallery (18 Widgets) -->
<div class="dashboard-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold text-dark mb-0"><i class="fas fa-shapes text-primary me-2"></i> Galeria de Widgets Disponíveis</h5>
            <div class="small text-muted">Clique em <strong>+ Adicionar</strong> em qualquer widget para colocá-lo no seu painel.</div>
        </div>
        <div class="btn-group btn-group-sm" id="mzGalleryFilterGroup">
            <button type="button" class="btn btn-primary" data-cat="all">Todos (<?= count($allowedCatalog) ?>)</button>
            <button type="button" class="btn btn-outline-secondary" data-cat="kpi">Indicadores</button>
            <button type="button" class="btn btn-outline-secondary" data-cat="chart">Gráficos</button>
            <button type="button" class="btn btn-outline-secondary" data-cat="panel">Listas & Ações</button>
        </div>
    </div>

    <div class="row g-3" id="mzGalleryGrid"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
(function() {
    const catalog = <?= json_encode($allowedCatalog, JSON_UNESCAPED_UNICODE) ?>;
    const colLabels = <?= json_encode($colLabels, JSON_UNESCAPED_UNICODE) ?>;
    let activeLayout = <?= json_encode($currentLayout, JSON_UNESCAPED_UNICODE) ?>;
    let currentCat = 'all';

    const activeGrid = document.getElementById('mzActiveGrid');
    const galleryGrid = document.getElementById('mzGalleryGrid');
    const countBadge = document.getElementById('mzActiveCountBadge');

    function escHtml(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    function renderActiveGrid() {
        activeGrid.innerHTML = '';
        countBadge.textContent = activeLayout.length + (activeLayout.length === 1 ? ' widget ativo' : ' widgets ativos');

        if (activeLayout.length === 0) {
            activeGrid.innerHTML = '<div class="col-12 text-center text-muted py-5">Nenhum widget ativo. Adicione widgets da galeria abaixo!</div>';
            return;
        }

        activeLayout.forEach((item, idx) => {
            const meta = catalog[item.key];
            if (!meta) return;

            const col = Number(item.col) || meta.default_col || 6;
            const slot = document.createElement('div');
            slot.className = `col-12 col-md-6 col-lg-${col} mz-widget-slot`;
            slot.dataset.key = item.key;

            let sizeOptions = '';
            Object.keys(colLabels).forEach(c => {
                sizeOptions += `<option value="${c}" ${Number(c) === col ? 'selected' : ''}>${escHtml(colLabels[c])}</option>`;
            });

            slot.innerHTML = `
                <div class="mz-widget-slot-inner d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="text-muted"><i class="fas fa-grip-vertical"></i></span>
                            <span class="badge bg-${escHtml(meta.color)} bg-opacity-10 text-${escHtml(meta.color)} p-2 rounded-2">
                                <i class="fas ${escHtml(meta.icon)}"></i>
                            </span>
                            <div class="fw-bold text-dark small text-truncate">${escHtml(meta.title)}</div>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" title="Remover widget" data-remove="${escHtml(item.key)}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                        <span class="small text-muted">Largura:</span>
                        <select class="form-select form-select-sm" style="max-width: 170px;" data-resize="${escHtml(item.key)}">
                            ${sizeOptions}
                        </select>
                    </div>
                </div>
            `;

            slot.querySelector('[data-remove]').addEventListener('click', () => {
                activeLayout = activeLayout.filter(x => x.key !== item.key);
                renderAll();
            });
            slot.querySelector('[data-resize]').addEventListener('change', (e) => {
                const target = activeLayout.find(x => x.key === item.key);
                if (target) {
                    target.col = Number(e.target.value);
                    renderActiveGrid();
                }
            });

            activeGrid.appendChild(slot);
        });
    }

    function renderGallery() {
        const activeKeys = new Set(activeLayout.map(x => x.key));
        galleryGrid.innerHTML = '';

        Object.keys(catalog).forEach(key => {
            const meta = catalog[key];
            if (currentCat !== 'all' && meta.category !== currentCat) return;
            const inUse = activeKeys.has(key);

            const colEl = document.createElement('div');
            colEl.className = 'col-md-6 col-lg-4';
            colEl.innerHTML = `
                <div class="mz-gallery-card ${inUse ? 'in-use' : ''}">
                    <div class="mb-3">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-${escHtml(meta.color)} bg-opacity-10 text-${escHtml(meta.color)} p-2 rounded-3">
                                <i class="fas ${escHtml(meta.icon)}"></i>
                            </span>
                            <div class="fw-bold text-dark small">${escHtml(meta.title)}</div>
                        </div>
                        <div class="small text-muted">${escHtml(meta.desc)}</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="badge bg-light text-secondary border">${escHtml(colLabels[meta.default_col] || 'Padrão')}</span>
                        ${inUse
                            ? `<button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" data-toggle-key="${escHtml(key)}"><i class="fas fa-minus me-1"></i> Remover</button>`
                            : `<button type="button" class="btn btn-primary btn-sm rounded-pill px-3" data-toggle-key="${escHtml(key)}"><i class="fas fa-plus me-1"></i> Adicionar</button>`
                        }
                    </div>
                </div>
            `;

            colEl.querySelector('[data-toggle-key]').addEventListener('click', () => {
                if (activeKeys.has(key)) {
                    activeLayout = activeLayout.filter(x => x.key !== key);
                } else {
                    activeLayout.push({ key: key, col: meta.default_col });
                }
                renderAll();
            });

            galleryGrid.appendChild(colEl);
        });
    }

    function renderAll() {
        renderActiveGrid();
        renderGallery();
    }

    // Enable Drag & Drop reordering on the live grid
    new Sortable(activeGrid, {
        animation: 180,
        ghostClass: 'opacity-50',
        onEnd: function() {
            const orderedKeys = Array.from(activeGrid.querySelectorAll('.mz-widget-slot')).map(el => el.dataset.key);
            const mapByKey = {};
            activeLayout.forEach(item => { mapByKey[item.key] = item; });
            activeLayout = orderedKeys.map(k => mapByKey[k]).filter(Boolean);
        }
    });

    document.querySelectorAll('#mzGalleryFilterGroup button').forEach(btn => {
        btn.addEventListener('click', () => {
            currentCat = btn.dataset.cat;
            document.querySelectorAll('#mzGalleryFilterGroup button').forEach(b => {
                b.classList.toggle('btn-primary', b === btn);
                b.classList.toggle('btn-outline-secondary', b !== btn);
            });
            renderGallery();
        });
    });

    document.getElementById('mzSaveLayoutBtn').addEventListener('click', () => {
        if (activeLayout.length === 0) {
            alert('Adicione pelo menos 1 widget antes de salvar.');
            return;
        }
        document.getElementById('mzLayoutJsonInput').value = JSON.stringify(activeLayout);
        document.getElementById('mzSaveLayoutForm').submit();
    });

    renderAll();
})();
</script>
<?= $this->endSection() ?>
