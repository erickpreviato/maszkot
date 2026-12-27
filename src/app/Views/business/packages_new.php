<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Vender Novo Pacote<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-box-open text-primary me-2"></i> Novo Pacote de Sessões</h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/packages/new" method="post">
                <?= csrf_field() ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="client_id" class="form-label fw-semibold">Tutor</label>
                        <select name="client_id" id="client_id" class="form-control form-control-glass" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?= (int) $c->id ?>"><?= esc($c->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="pet_id" class="form-label fw-semibold">Pet</label>
                        <select name="pet_id" id="pet_id" class="form-control form-control-glass" required>
                            <option value="">Selecione o tutor primeiro...</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="service_id" class="form-label fw-semibold">Serviço do Pacote</label>
                        <select name="service_id" id="service_id" class="form-control form-control-glass" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= (int) $s->id ?>"><?= esc($s->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Nome do Pacote</label>
                        <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Ex: Pacote 4 Banhos Mensal">
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label for="total_sessions" class="form-label fw-semibold">Qtd. Sessões</label>
                        <input type="number" name="total_sessions" id="total_sessions" min="1" max="100" class="form-control form-control-glass" required value="4">
                    </div>
                    <div class="col-md-3">
                        <label for="price_paid" class="form-label fw-semibold">Valor Pago (R$)</label>
                        <input type="number" step="0.01" min="0" name="price_paid" id="price_paid" class="form-control form-control-glass" required placeholder="190.00">
                    </div>
                    <div class="col-md-3">
                        <label for="payment_method" class="form-label fw-semibold">Pagamento</label>
                        <select name="payment_method" id="payment_method" class="form-control form-control-glass">
                            <option value="pix">Pix</option>
                            <option value="credit_card">Cartão Crédito</option>
                            <option value="debit_card">Cartão Débito</option>
                            <option value="cash">Dinheiro</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="expires_at" class="form-label fw-semibold">Validade</label>
                        <input type="date" name="expires_at" id="expires_at" class="form-control form-control-glass" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="/business/packages" class="btn btn-outline-secondary px-4">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Cadastrar Pacote</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const petsData = <?= json_encode($pets) ?>;
document.getElementById('client_id').addEventListener('change', function () {
    const sel = document.getElementById('pet_id');
    sel.innerHTML = '<option value="">Selecione...</option>';
    petsData.filter(p => String(p.client_id) === String(this.value)).forEach(p => {
        const o = document.createElement('option');
        o.value = p.id;
        o.textContent = p.name + ' (' + (p.breed || 'S/R') + ')';
        sel.appendChild(o);
    });
});
</script>
<?= $this->endSection() ?>
