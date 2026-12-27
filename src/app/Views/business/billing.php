<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Comandas & Faturamento<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <!-- Launch Service Form -->
    <div class="col-lg-4">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-cart-plus text-primary me-2"></i> Lançar Serviço / Consumo</h5>
            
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

            <form action="/business/billing" method="post">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="client_id" class="form-label text-dark fw-semibold">Selecione o Tutor (Cliente)</label>
                    <select name="client_id" id="client_id" class="form-control form-control-glass" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?= (int) $c->id ?>"><?= esc($c->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="pet_id" class="form-label text-dark fw-semibold">Selecione o Pet</label>
                    <select name="pet_id" id="pet_id" class="form-control form-control-glass" required>
                        <option value="">Selecione o Tutor Primeiro...</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="service_id" class="form-label text-dark fw-semibold">Serviço Consumido</label>
                    <select name="service_id" id="service_id" class="form-control form-control-glass" required onchange="updateServiceHint()">
                        <option value="">Selecione...</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= (int) $s->id ?>" data-price="<?= esc($s->price) ?>" data-recurrence="<?= esc($s->recurrence) ?>" data-name="<?= esc($s->name) ?>">
                                <?= esc($s->name) ?> (R$ <?= number_format((float) $s->price, 2, ',', '.') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="employee_id" class="form-label text-dark fw-semibold">Profissional Responsável (Opcional)</label>
                    <select name="employee_id" id="employee_id" class="form-control form-control-glass">
                        <option value="">Não especificado</option>
                        <?php foreach ($employees as $e): ?>
                            <option value="<?= (int) $e->id ?>"><?= esc($e->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Launch Mode Selection -->
                <div class="mb-4 p-3 rounded-3" style="background: #f8fafc; border: 1px solid var(--border-color);">
                    <label class="form-label d-block fw-bold text-dark mb-2">Modo de Faturamento</label>
                    
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="billing_mode" id="mode_avulsa" value="avulsa" checked>
                        <label class="form-check-label text-dark small" for="mode_avulsa">
                            <strong>Cobrança Avulsa (Paga Imediato)</strong>
                            <div class="text-muted" style="font-size: 0.75rem;">O cliente faz o acerto agora. Registra venda no dia.</div>
                        </label>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="billing_mode" id="mode_mensal" value="mensal">
                        <label class="form-check-label text-dark small" for="mode_mensal">
                            <strong>Lançar na Comanda Aberta (Pós-paga)</strong>
                            <div class="text-muted" style="font-size: 0.75rem;">Acumula no ciclo mensal do cliente e gera fatura.</div>
                        </label>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="payment_method" class="form-label text-dark fw-semibold">Forma de Pagamento (se Avulsa)</label>
                    <select name="payment_method" id="payment_method" class="form-control form-control-glass">
                        <option value="pix">Pix</option>
                        <option value="credit_card">Cartão de Crédito</option>
                        <option value="debit_card">Cartão de Débito</option>
                        <option value="cash">Dinheiro</option>
                        <option value="gateway">Link de Pagamento / Gateway</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-premium w-100 py-3">
                    <i class="fas fa-cash-register me-2"></i> Confirmar Lançamento
                </button>
            </form>
        </div>
    </div>

    <!-- Active Invoices and Bills list -->
    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-file-invoice-dollar text-primary me-2"></i> Gestão de Comandas / Faturas</h5>
            
            <div class="accordion" id="comandaAccordion">
                <?php if (count($bills) > 0): ?>
                    <?php foreach ($bills as $idx => $b): ?>
                        <div class="accordion-item mb-3 border-0 rounded-3 overflow-hidden" style="background: #ffffff; border: 1px solid var(--border-color) !important;">
                            <h2 class="accordion-header" id="heading_<?= $b->id ?>">
                                <button class="accordion-button collapsed px-4 py-3 text-dark d-flex align-items-center justify-content-between" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?= $b->id ?>" aria-expanded="false" aria-controls="collapse_<?= $b->id ?>" style="background: #f8fafc; box-shadow: none;">
                                    <div class="d-flex align-items-center flex-grow-1">
                                        <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 38px; height: 38px; font-size: 0.9rem; background: var(--primary-gradient) !important;">
                                            <?= esc(strtoupper(substr($b->tutor_name, 0, 2))) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark fs-6"><?= esc($b->tutor_name) ?></div>
                                            <div class="text-muted small mt-1">
                                                <?= $b->status === 'open' ? '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2">Comanda Aberta</span>' : ($b->status === 'closed' ? '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2">Aguardando Pagamento</span>' : '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2">Quitada / Paga</span>') ?>
                                                <?php if ($b->cycle_start): ?>
                                                    • Ciclo: <?= date('d/m', strtotime($b->cycle_start)) ?> a <?= date('d/m/Y', strtotime($b->cycle_end)) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end me-3">
                                        <span class="fs-5 fw-bold text-dark">R$ <?= number_format($b->total_amount, 2, ',', '.') ?></span>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapse_<?= $b->id ?>" class="accordion-collapse collapse" aria-labelledby="heading_<?= $b->id ?>" data-bs-parent="#comandaAccordion">
                                <div class="accordion-body p-4 border-top" style="border-color: var(--border-color); background: #ffffff;">
                                    <h6 class="text-dark fw-bold mb-3">Serviços Consumidos neste ciclo:</h6>
                                    
                                    <div class="table-responsive mb-3">
                                        <table class="table table-sm table-premium mb-0" style="font-size: 0.85rem;">
                                            <thead>
                                                <tr>
                                                    <th>Pet</th>
                                                    <th>Serviço</th>
                                                    <th>Data / Hora</th>
                                                    <th class="text-end">Preço</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($b->items as $item): ?>
                                                    <tr>
                                                        <td><strong class="text-dark"><?= esc($item->pet_name) ?></strong></td>
                                                        <td class="text-secondary"><?= esc($item->service_name) ?></td>
                                                        <td class="text-secondary"><?= date('d/m/Y H:i', strtotime($item->consumed_at)) ?></td>
                                                        <td class="text-end text-dark fw-semibold">R$ <?= number_format((float) $item->price, 2, ',', '.') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
 
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-3 border-top" style="border-color: var(--border-color);">
                                        <span class="text-muted small">Contato do Tutor: <strong class="text-success"><i class="fab fa-whatsapp me-1"></i> <?= esc($b->tutor_phone) ?></strong></span>
                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                            <?php if (!empty($b->payment_url) && $b->status !== 'paid'): ?>
                                                <?php if (str_starts_with((string) $b->payment_url, 'pix://')): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border px-2 py-2">Pix: <?= esc(substr($b->payment_url, 6)) ?></span>
                                                <?php else: ?>
                                                    <a href="<?= esc($b->payment_url) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-external-link-alt me-1"></i> Abrir Link (<?= esc($providerMeta[$b->gateway_provider]['name'] ?? $b->gateway_provider) ?>)
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <?php if ($b->status !== 'paid' && !empty($activeGateways) && (float) $b->total_amount > 0): ?>
                                                <form action="/business/billing/checkout/<?= (int) $b->id ?>" method="post" class="d-inline-flex gap-1 align-items-center">
                                                    <?= csrf_field() ?>
                                                    <select name="provider" class="form-select form-select-sm" style="width: auto;">
                                                        <?php foreach ($activeGateways as $gw): ?>
                                                            <option value="<?= esc($gw->provider) ?>"><?= esc($providerMeta[$gw->provider]['name'] ?? $gw->provider) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-outline-dark btn-sm">
                                                        <i class="fas fa-link me-1"></i> Cobrar Online
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($b->status === 'open'): ?>
                                                <form action="/business/billing/close/<?= (int) $b->id ?>" method="post" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Deseja FECHAR o ciclo da comanda e notificar o tutor?')">
                                                        <i class="fas fa-file-invoice me-1"></i> Fechar Ciclo & Notificar
                                                    </button>
                                                </form>
                                            <?php elseif ($b->status === 'closed' || $b->status === 'overdue'): ?>
                                                <form action="/business/billing/pay/<?= (int) $b->id ?>" method="post" class="d-inline-flex gap-1 align-items-center">
                                                    <?= csrf_field() ?>
                                                    <select name="payment_method" class="form-select form-select-sm" style="width: auto;">
                                                        <option value="pix">Pix</option>
                                                        <option value="credit_card">Crédito</option>
                                                        <option value="debit_card">Débito</option>
                                                        <option value="cash">Dinheiro</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-success text-white btn-sm" onclick="return confirm('Deseja registrar o PAGAMENTO desta fatura no Caixa?')">
                                                        <i class="fas fa-hand-holding-dollar me-1"></i> Receber
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-receipt fa-2x mb-3 text-muted"></i>
                        <h5>Nenhuma comanda lançada neste estabelecimento.</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Dinamic dropdown listing pets based on tutor select
    const clientSelect = document.getElementById('client_id');
    const petSelect = document.getElementById('pet_id');
    const petsData = <?= json_encode($pets) ?>;

    clientSelect.addEventListener('change', function() {
        const clientId = this.value;
        
        petSelect.innerHTML = '<option value="">Selecione...</option>';
        if (!clientId) return;

        const filteredPets = petsData.filter(pet => pet.client_id == clientId);
        if (filteredPets.length === 0) {
            petSelect.innerHTML = '<option value="">Nenhum pet cadastrado para este tutor</option>';
            return;
        }

        filteredPets.forEach(pet => {
            const opt = document.createElement('option');
            opt.value = pet.id;
            opt.innerText = pet.name + ' (' + (pet.breed || 'S/R') + ')';
            petSelect.appendChild(opt);
        });
    });

    function updateServiceHint() {
        const serviceSelect = document.getElementById('service_id');
        const selected = serviceSelect.options[serviceSelect.selectedIndex];
        
        if (!selected.value) return;

        const recurrence = selected.getAttribute('data-recurrence');
        const modeAvulsa = document.getElementById('mode_avulsa');
        const modeMensal = document.getElementById('mode_mensal');

        if (recurrence === 'monthly') {
            modeMensal.checked = true;
        } else {
            modeAvulsa.checked = true;
        }
    }
</script>
<?= $this->endSection() ?>
