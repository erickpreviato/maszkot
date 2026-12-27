<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Logs de Auditoria Global<?= $this->endSection() ?>

<?= $this->section('content') ?>
<h3 class="text-dark fw-bold mb-4">Logs de Auditoria Global</h3>

<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Data/Hora</th>
                    <th>Ator</th>
                    <th>Estabelecimento</th>
                    <th>Ação</th>
                    <th>Detalhes</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($logs) > 0): ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="small text-secondary text-nowrap"><?= date('d/m/Y H:i:s', strtotime($log->created_at)) ?></td>
                            <td><span class="badge bg-dark"><?= esc($log->actor_type) ?> #<?= (int) $log->actor_id ?></span></td>
                            <td class="small fw-semibold text-dark"><?= esc($log->company_name ?: 'Global') ?></td>
                            <td><code class="small"><?= esc($log->action) ?></code></td>
                            <td class="small text-secondary"><?= esc($log->details) ?></td>
                            <td class="small text-muted"><?= esc($log->ip_address) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">Nenhum evento de auditoria registrado ainda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
