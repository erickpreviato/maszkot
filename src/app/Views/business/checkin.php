<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Controle de Check-in & Check-out<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <!-- Checkin Form -->
    <div class="col-lg-4">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-right-to-bracket text-success me-2"></i> Efetuar Check-in (Entrada)</h5>
            
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-check-circle me-1"></i> <?= session()->getFlashdata('success') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-exclamation-triangle me-1"></i> <?= session()->getFlashdata('error') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="/business/checkin" method="post">
                <?= csrf_field() ?>

                <div class="mb-4">
                    <label for="pet_id" class="form-label text-dark fw-semibold">Selecione o Pet para Entrada</label>
                    <select name="pet_id" id="pet_id" class="form-control form-control-glass" required>
                        <option value="">Selecione o Pet...</option>
                        <?php foreach ($availablePets as $p): ?>
                            <option value="<?= $p->id ?>"><?= $p->name ?> (<?= $p->breed ?? 'S/R' ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text text-muted mt-2">Apenas pets com cadastro ativo e fora do estabelecimento aparecem listados.</div>
                </div>

                <button type="submit" class="btn btn-premium w-100 py-3">
                    <i class="fas fa-sign-in-alt me-2"></i> Registrar Entrada & Notificar Tutor
                </button>
            </form>
        </div>
    </div>

    <!-- Active board -->
    <div class="col-lg-8">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-door-open text-primary me-2"></i> Painel de Ocupação em Tempo Real</h5>
            
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th>Pet</th>
                            <th>Porte</th>
                            <th>Tutor</th>
                            <th>Entrada</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($activeCheckins) > 0): ?>
                            <?php foreach ($activeCheckins as $check): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 32px; height: 32px; font-size: 0.85rem; background: var(--primary-gradient) !important;">
                                                <?= strtoupper(substr($check->pet_name, 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= $check->pet_name ?></div>
                                                <span class="small text-secondary"><?= $check->breed ?? 'S/R' ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1 small">
                                            <?= $check->size === 'small' ? 'Porte Pequeno' : ($check->size === 'medium' ? 'Porte Médio' : 'Porte Grande') ?>
                                        </span>
                                    </td>
                                    <td class="text-secondary"><?= $check->tutor_name ?></td>
                                    <td class="text-warning fw-semibold"><i class="far fa-clock me-1"></i> <?= date('d/m H:i', strtotime($check->checkin_time)) ?></td>
                                    <td class="text-end">
                                        <form action="/business/checkin/out/<?= $check->id ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm px-3" onclick="return confirm('Confirmar check-out e entrega do pet?')">
                                                <i class="fas fa-sign-out-alt me-1"></i> Check-out
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Não há pets no estabelecimento neste momento.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- History card -->
        <div class="dashboard-card mt-4">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-clock text-warning me-2"></i> Histórico Recente de Entradas/Saídas</h5>
            
            <div class="table-responsive">
                <table class="table table-premium mb-0" style="font-size: 0.85rem;">
                    <thead>
                        <tr>
                            <th>Pet</th>
                            <th>Tutor</th>
                            <th>Entrada</th>
                            <th>Saída</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($history) > 0): ?>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td><strong class="text-dark"><?= $h->pet_name ?></strong></td>
                                    <td class="text-secondary"><?= $h->tutor_name ?></td>
                                    <td class="text-secondary"><?= date('d/m/Y H:i', strtotime($h->checkin_time)) ?></td>
                                    <td class="text-secondary"><?= date('d/m/Y H:i', strtotime($h->checkout_time)) ?></td>
                                    <td class="text-success fw-semibold"><i class="fas fa-circle-check fa-xs me-1"></i> Concluído</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Sem histórico recente registrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
