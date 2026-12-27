<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Área do Tutor<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Immersive Active Establishment Header (branded with store logo, colors & switcher modal) -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <?php if (!empty($activeTenant)): ?>
            <?php
                $tPri = \App\Libraries\TenantHelper::sanitizeHexColor($activeTenant->primary_color ?? null, '#f43f5e');
                $tSec = \App\Libraries\TenantHelper::sanitizeHexColor($activeTenant->secondary_color ?? null, '#db2777');
                $tFg  = \App\Libraries\TenantHelper::contrastTextColor($tPri);
                $tSegMeta = \App\Libraries\TenantHelper::SEGMENTS[$activeTenant->segment ?? 'petshop'] ?? ['label' => 'Parceiro Pet', 'icon' => 'fa-paw'];
                $tCityUf = trim(($activeTenant->city ?? '') . (!empty($activeTenant->state) ? '/' . $activeTenant->state : ''));
            ?>
            <div class="rounded-4 p-4 shadow-sm position-relative overflow-hidden" style="background: linear-gradient(135deg, <?= esc($tPri) ?> 0%, <?= esc($tSec) ?> 100%); color: <?= esc($tFg) ?>;">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <div class="rounded-4 bg-white d-flex align-items-center justify-content-center shadow-sm flex-shrink-0 overflow-hidden" style="width: 68px; height: 68px; border: 3px solid rgba(255,255,255,0.45);">
                            <?php if (!empty($activeTenant->logo)): ?>
                                <img src="<?= esc($activeTenant->logo) ?>" alt="<?= esc($activeTenant->company_name) ?>" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <i class="fas <?= esc($tSegMeta['icon']) ?> fa-2x" style="color: <?= esc($tPri) ?>;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0">
                            <div class="text-uppercase fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.08em; opacity: 0.85;">
                                Estabelecimento em Visualização
                            </div>
                            <h4 class="fw-bold mb-1 d-flex align-items-center flex-wrap gap-2" style="color: <?= esc($tFg) ?>;">
                                <span><?= esc($activeTenant->company_name) ?></span>
                                <?php if ((int) ($activeTenant->is_verified ?? 0) === 1): ?>
                                    <span class="badge bg-white text-primary rounded-pill" style="font-size: 0.72rem;">
                                        <i class="fas fa-circle-check me-1"></i> Verificado
                                    </span>
                                <?php endif; ?>
                            </h4>
                            <div class="small d-flex flex-wrap align-items-center gap-3" style="opacity: 0.9;">
                                <span><i class="fas <?= esc($tSegMeta['icon']) ?> me-1"></i> <?= esc($tSegMeta['label']) ?></span>
                                <?php if ($tCityUf !== ''): ?>
                                    <span><i class="fas fa-location-dot me-1"></i> <?= esc($tCityUf) ?></span>
                                <?php endif; ?>
                                <span><i class="fas fa-circle-info me-1"></i> Seus pets e vacinas são globais</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <?php if (!empty($activeTenant->slug)): ?>
                            <a href="/<?= esc($activeTenant->slug) ?>/agendar" class="btn btn-light btn-sm rounded-pill px-3 py-2 fw-bold shadow-sm" style="color: <?= esc($tPri) ?>;">
                                <i class="fas fa-calendar-plus me-1"></i> Agendar Online
                            </a>
                            <a href="/<?= esc($activeTenant->slug) ?>" target="_blank" class="btn btn-sm rounded-pill px-3 py-2 fw-semibold" style="background: rgba(255,255,255,0.18); color: <?= esc($tFg) ?>; border: 1px solid rgba(255,255,255,0.35);">
                                <i class="fas fa-store me-1"></i> Ver Página
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-dark btn-sm rounded-pill px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#switchTenantModal">
                            <i class="fas fa-right-left me-1"></i> Alterar Estabelecimento
                            <?php if (count($mappedTenants) > 1): ?>
                                <span class="badge bg-white text-dark rounded-pill ms-1"><?= count($mappedTenants) ?></span>
                            <?php endif; ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Switcher with Visual Branded Store Cards -->
            <div class="modal fade" id="switchTenantModal" tabindex="-1" aria-labelledby="switchTenantModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                        <div class="modal-header border-bottom bg-light px-4 py-3">
                            <div>
                                <h5 class="modal-title fw-bold text-dark mb-0" id="switchTenantModalLabel">
                                    <i class="fas fa-store text-primary me-2"></i> Escolha o Estabelecimento ou Profissional
                                </h5>
                                <div class="small text-muted">Ao alternar, o painel adota as cores, logo, comandas e check-ins do parceiro escolhido.</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <?php foreach ($mappedTenants as $mt): ?>
                                    <?php
                                        $isCurrent = ((int) $mt->tenant_id === (int) $activeTenantId);
                                        $mPri = \App\Libraries\TenantHelper::sanitizeHexColor($mt->primary_color ?? null, '#4f46e5');
                                        $mSec = \App\Libraries\TenantHelper::sanitizeHexColor($mt->secondary_color ?? null, '#7c3aed');
                                        $mSeg = \App\Libraries\TenantHelper::SEGMENTS[$mt->segment ?? 'petshop'] ?? ['label' => 'Parceiro Pet', 'icon' => 'fa-paw'];
                                        $mCity = trim(($mt->city ?? '') . (!empty($mt->state) ? '/' . $mt->state : ''));
                                    ?>
                                    <div class="col-md-6">
                                        <form action="/meu-pet/switch-tenant" method="post" class="h-100">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="tenant_id" value="<?= (int) $mt->tenant_id ?>">
                                            <button type="submit" class="w-100 h-100 text-start p-3 rounded-4 bg-white border position-relative" style="transition: all 0.2s; <?= $isCurrent ? 'border: 2px solid ' . esc($mPri) . ' !important; box-shadow: 0 8px 20px rgba(15,23,42,0.08);' : '' ?>">
                                                <div class="rounded-top-3 position-absolute top-0 start-0 end-0" style="height: 5px; background: linear-gradient(90deg, <?= esc($mPri) ?>, <?= esc($mSec) ?>);"></div>
                                                <div class="d-flex align-items-center gap-3 mt-1">
                                                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden border" style="width: 52px; height: 52px; background: <?= esc($mPri) ?>;">
                                                        <?php if (!empty($mt->logo)): ?>
                                                            <img src="<?= esc($mt->logo) ?>" alt="<?= esc($mt->company_name) ?>" style="width:100%;height:100%;object-fit:cover;">
                                                        <?php else: ?>
                                                            <i class="fas <?= esc($mSeg['icon']) ?> text-white fa-lg"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="min-w-0 flex-grow-1">
                                                        <div class="fw-bold text-dark text-truncate">
                                                            <?= esc($mt->company_name) ?>
                                                            <?php if ((int) ($mt->is_verified ?? 0) === 1): ?>
                                                                <i class="fas fa-circle-check text-primary ms-1"></i>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="small text-muted text-truncate"><?= esc($mSeg['label']) ?><?= $mCity ? ' • ' . esc($mCity) : '' ?></div>
                                                        <div class="mt-2">
                                                            <?php if ($isCurrent): ?>
                                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill">
                                                                    <i class="fas fa-check-circle me-1"></i> Visualizando Agora
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge bg-light text-dark border rounded-pill">
                                                                    Clique para selecionar →
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top d-flex justify-content-between align-items-center px-4">
                            <a href="/meu-pet/mapa" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                <i class="fas fa-map-marked-alt me-1"></i> Descobrir Novos Parceiros no Mapa
                            </a>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Fechar</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="dashboard-card p-3 d-flex align-items-center justify-content-between flex-wrap gap-3" style="background: #f8fafc;">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; flex-shrink: 0;">
                        <i class="fas fa-passport fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="text-dark mb-0 fw-bold">Seu Passaporte Pet já está pronto!</h6>
                        <div class="small text-muted">Você ainda não está vinculado a nenhum estabelecimento parceiro. Encontre um Pet Shop, Hotel ou Profissional no Mapa!</div>
                    </div>
                </div>
                <a href="/meu-pet/mapa" class="btn btn-premium btn-sm rounded-pill px-4">
                    <i class="fas fa-map-marked-alt me-1"></i> Explorar Mapa
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Active Check-ins -->
    <?php if (count($activeCheckins) > 0): ?>
        <div class="col-12">
            <div class="dashboard-card p-3" style="background: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.25);">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center">
                        <div class="spinner-grow text-success me-3" role="status" style="width: 20px; height: 20px;"></div>
                        <h6 class="text-dark fw-bold mb-0">
                            Status: 
                            <?php foreach ($activeCheckins as $check): ?>
                                <strong class="text-success"><?= esc($check->pet_name) ?></strong> está hospedado em <strong><?= esc($check->company_name) ?></strong> agora! 🐾
                            <?php endforeach; ?>
                        </h6>
                    </div>
                    <a href="/meu-pet/timeline" class="btn btn-outline-success btn-sm px-3" style="border-radius: 8px;"><i class="fas fa-eye me-1"></i> Ver Rotina</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bill status (only when linked to an active store) -->
    <?php if ($activeTenantId !== null): ?>
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-file-invoice-dollar text-primary me-2"></i> Extrato de Comanda Aberta</h5>
            <div class="text-muted small">Seu faturamento acumulado em <strong><?= esc(\App\Libraries\AuthSession::client('active_company_name')) ?></strong>:</div>
            
            <div class="my-4 py-3 text-center rounded-3" style="background: #f8fafc; border: 1px solid var(--border-color);">
                <div class="small text-muted mb-1">Total Consumido (Parcial)</div>
                <h1 class="text-dark fw-bold mb-0">R$ <?= number_format((float) ($bill->total_amount ?? 0.00), 2, ',', '.') ?></h1>
                <div class="small text-warning mt-2 fw-semibold">
                    <i class="far fa-clock"></i> Comanda com fechamento no final do ciclo
                </div>
            </div>

            <div class="text-muted small">
                Todos os banhos, tosas e diárias acumuladas ao longo do mês são consolidadas em uma única fatura.
            </div>
            
            <div class="mt-4 pt-3 border-top" style="border-color: var(--border-color);">
                <a href="/meu-pet/timeline" class="btn btn-outline-dark btn-sm w-100 py-2" style="border-radius: 8px;">
                    <i class="fas fa-list-check me-2"></i> Ver Consumos Detalhados
                </a>
            </div>

            <?php if (!empty($payableBills)): ?>
                <hr class="my-4">
                <h6 class="text-dark fw-bold mb-2"><i class="fas fa-credit-card text-danger me-1"></i> Faturas Prontas para Pagamento</h6>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($payableBills as $pb): ?>
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-dark">Fatura #<?= (int) $pb->id ?></span>
                                <span class="fw-bold text-danger">R$ <?= number_format((float) $pb->total_amount, 2, ',', '.') ?></span>
                            </div>
                            <?php if (!empty($pb->payment_url)): ?>
                                <?php if (str_starts_with((string) $pb->payment_url, 'pix://')): ?>
                                    <div class="small text-muted">Chave Pix: <strong class="text-dark user-select-all"><?= esc(substr($pb->payment_url, 6)) ?></strong></div>
                                <?php else: ?>
                                    <a href="<?= esc($pb->payment_url) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-premium btn-sm w-100">
                                        <i class="fas fa-external-link-alt me-1"></i> Pagar Agora Online
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="small text-muted">Aguardando acerto no balcão ou link da loja.</div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($packages)): ?>
                <hr class="my-4">
                <h6 class="text-dark fw-bold mb-2"><i class="fas fa-box-open text-success me-1"></i> Pacotes Ativos</h6>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($packages as $pkg): ?>
                        <?php $rem = max(0, (int) $pkg->total_sessions - (int) $pkg->used_sessions); ?>
                        <div class="p-2 rounded-3 border bg-light small">
                            <div class="fw-bold text-dark"><?= esc($pkg->name) ?> (<?= esc($pkg->pet_name) ?>)</div>
                            <div class="text-muted">Restam <strong class="text-success"><?= $rem ?></strong> de <?= (int) $pkg->total_sessions ?> sessões</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tutor Global Pet Passport -->
    <div class="<?= $activeTenantId !== null ? 'col-lg-8' : 'col-12' ?>">
        <div class="dashboard-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h5 class="text-dark fw-bold mb-0"><i class="fas fa-dog text-primary me-2"></i> Meu Passaporte de Pets</h5>
                    <span class="small text-muted">Cadastro único válido em todos os estabelecimentos parceiros.</span>
                </div>
                <a href="/meu-pet/pet/new" class="btn btn-premium btn-sm">
                    <i class="fas fa-plus me-1"></i> Cadastrar Pet
                </a>
            </div>
            
            <div class="row g-3">
                <?php if (count($pets) > 0): ?>
                    <?php foreach ($pets as $pet): ?>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 h-100 d-flex flex-column" style="background: #f8fafc; border: 1px solid var(--border-color);">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 50px; height: 50px; min-width: 50px;">
                                        <?php if ($pet->photo): ?>
                                            <img src="<?= esc($pet->photo) ?>" alt="<?= esc($pet->name) ?>" class="rounded-circle" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            🐾
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h6 class="text-dark fw-bold mb-0"><?= esc($pet->name) ?></h6>
                                        <span class="small text-muted" style="font-size: 0.75rem;"><?= esc($pet->breed ?: 'Sem Raça') ?> • <?= $pet->size === 'small' ? 'Porte P' : ($pet->size === 'medium' ? 'Porte M' : 'Porte G') ?></span>
                                    </div>
                                </div>
                                
                                <ul class="list-unstyled text-muted small mt-3 mb-4 flex-grow-1" style="line-height: 1.8;">
                                    <li><strong class="text-dark">Temperamento:</strong> <?= esc($pet->temperament ?: 'Não inf.') ?></li>
                                    <li><strong class="text-dark">Alergias:</strong> <?= esc($pet->allergies ?: 'Nenhuma') ?></li>
                                    <li><strong class="text-dark">Restrições:</strong> <?= esc($pet->medical_restrictions ?: 'Nenhuma') ?></li>
                                </ul>

                                <div class="text-end">
                                    <a href="/meu-pet/pet/edit/<?= (int) $pet->id ?>" class="btn btn-outline-dark btn-sm px-3" style="border-radius: 8px;">
                                        <i class="fas fa-edit me-1"></i> Editar Perfil
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-4 text-muted">
                        Nenhum pet cadastrado ainda. Clique em <strong>Cadastrar Pet</strong> para criar o passaporte do seu pet!
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
