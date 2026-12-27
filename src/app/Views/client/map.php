<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Mapa de Parceiros Maszkot<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
@media (max-width: 991.98px) {
    .content-body { padding: 12px !important; }
}
</style>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h3 class="text-dark fw-bold mb-1 fs-4">
            <i class="fas fa-map-marked-alt text-primary me-2"></i> Mapa de Parceiros
        </h3>
        <p class="text-muted small mb-0 d-none d-sm-block">
            Descubra Pet Shops, Hotéis, Creches, Clínicas e Profissionais Autônomos perto de você e agende online em 1 clique.
        </p>
    </div>
    <a href="/mapa" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill px-3 d-none d-md-inline-flex align-items-center">
        <i class="fas fa-expand me-1"></i> Tela Cheia
    </a>
</div>

<?= view('partials/partner_map_widget', [
    'tenants'   => $tenants,
    'linkedIds' => $linkedIds,
    'states'    => $states,
    'segments'  => $segments,
    'isClient'  => true,
    'mapHeight' => 'calc(100vh - 215px)',
]) ?>
<?= $this->endSection() ?>
