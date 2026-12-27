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
                    <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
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
                            <option value="<?= (int) $p->id ?>"><?= esc($p->name) ?> (<?= esc($p->breed ?: 'S/R') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text text-muted mt-2">Apenas pets com cadastro ativo e fora do estabelecimento aparecem listados.</div>
                </div>

                <button type="submit" class="btn btn-premium w-100 py-3">
                    <i class="fas fa-sign-in-alt me-2"></i> Registrar Entrada & Notificar Tutor
                </button>
            </form>
        </div>

        <!-- Real-Time Pet Care Diary (with Photo) -->
        <div class="dashboard-card mt-4">
            <h5 class="text-dark fw-bold mb-1"><i class="fas fa-camera-retro text-primary me-2"></i> Diário ao Vivo com Foto</h5>
            <p class="text-muted small mb-3">Envie uma foto e recado durante o banho, creche, passeio ou visita Pet Sitter — aparece na hora na Linha do Tempo do Tutor!</p>

            <form action="/business/checkin/update" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold small mb-1">Pet *</label>
                    <select name="pet_id" class="form-control form-control-glass form-control-sm" required>
                        <option value="">Selecione o Pet...</option>
                        <?php foreach (($allLinkedPets ?? []) as $lp): ?>
                            <option value="<?= (int) $lp->id ?>"><?= esc($lp->name) ?> (Tutor: <?= esc($lp->tutor_name) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small mb-1">Como ele(a) está agora?</label>
                    <select name="mood" class="form-control form-control-glass form-control-sm">
                        <?php foreach (\App\Libraries\TenantHelper::PET_UPDATE_MOODS as $mk => $mv): ?>
                            <option value="<?= esc($mk) ?>"><?= esc($mv['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small mb-1">Recado para o Tutor *</label>
                    <textarea name="message" rows="2" class="form-control form-control-glass form-control-sm" required placeholder="Ex: Passeio concluído! Brincou muito, bebeu água e está super feliz."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small mb-1">Foto do Momento (Opcional — até 4MB)</label>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-glass form-control-sm">
                </div>
                <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold">
                    <i class="fas fa-paper-plane me-2"></i> Enviar Atualização ao Tutor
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
                                                <?= esc(strtoupper(substr($check->pet_name, 0, 1))) ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= esc($check->pet_name) ?></div>
                                                <span class="small text-secondary"><?= esc($check->breed ?: 'S/R') ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1 small">
                                            <?= $check->size === 'small' ? 'Porte Pequeno' : ($check->size === 'medium' ? 'Porte Médio' : 'Porte Grande') ?>
                                        </span>
                                    </td>
                                    <td class="text-secondary"><?= esc($check->tutor_name) ?></td>
                                    <td class="text-warning fw-semibold"><i class="far fa-clock me-1"></i> <?= date('d/m H:i', strtotime($check->checkin_time)) ?></td>
                                    <td class="text-end">
                                        <form action="/business/checkin/out/<?= (int) $check->id ?>" method="post" class="d-inline">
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

        <!-- Recent Diary Updates Sent -->
        <?php if (!empty($recentUpdates)): ?>
        <div class="dashboard-card mt-4">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-images text-primary me-2"></i> Últimas Atualizações Enviadas aos Tutores</h5>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($recentUpdates as $upd): ?>
                    <?php $mInfo = \App\Libraries\TenantHelper::PET_UPDATE_MOODS[$upd->mood] ?? ['label' => 'Atualização', 'icon' => 'fa-paw', 'color' => 'primary']; ?>
                    <div class="p-3 rounded-3 border bg-light d-flex align-items-start gap-3">
                        <?php if (!empty($upd->photo_path)): ?>
                            <a href="<?= esc($upd->photo_path) ?>" target="_blank" class="flex-shrink-0">
                                <img src="<?= esc($upd->photo_path) ?>" alt="Foto" class="rounded-3 border" style="width: 72px; height: 72px; object-fit: cover;">
                            </a>
                        <?php endif; ?>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                <div class="fw-bold text-dark small">
                                    <?= esc($upd->pet_name) ?> <span class="text-muted fw-normal">(<?= esc($upd->tutor_name) ?>)</span>
                                    <span class="badge bg-<?= esc($mInfo['color']) ?> bg-opacity-10 text-<?= esc($mInfo['color']) ?> ms-1">
                                        <i class="fas <?= esc($mInfo['icon']) ?> me-1"></i> <?= esc($mInfo['label']) ?>
                                    </span>
                                </div>
                                <span class="small text-muted"><?= date('d/m H:i', strtotime($upd->created_at)) ?></span>
                            </div>
                            <div class="small text-secondary"><?= esc($upd->message) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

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
                                    <td><strong class="text-dark"><?= esc($h->pet_name) ?></strong></td>
                                    <td class="text-secondary"><?= esc($h->tutor_name) ?></td>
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
