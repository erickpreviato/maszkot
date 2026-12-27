<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Novo Agendamento / Reserva<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-calendar-plus text-primary me-2"></i> Novo Agendamento ou Reserva</h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/appointments/new" method="post">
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
                        <label for="service_id" class="form-label fw-semibold">Serviço</label>
                        <select name="service_id" id="service_id" class="form-control form-control-glass" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= (int) $s->id ?>"><?= esc($s->name) ?> (R$ <?= number_format((float) $s->price, 2, ',', '.') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="type" class="form-label fw-semibold">Tipo de Agenda</label>
                        <select name="type" id="type" class="form-control form-control-glass" required>
                            <option value="service">Serviço com Hora Marcada (Banho/Tosa/Vet)</option>
                            <option value="daycare">Reserva de Creche (Daycare — conta vaga)</option>
                            <option value="hotel">Reserva de Hotel (Hospedagem — conta vaga)</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="start_at" class="form-label fw-semibold">Início</label>
                        <input type="datetime-local" name="start_at" id="start_at" class="form-control form-control-glass" required value="<?= date('Y-m-d\TH:00', strtotime('+1 hour')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="end_at" class="form-label fw-semibold">Término Previsto</label>
                        <input type="datetime-local" name="end_at" id="end_at" class="form-control form-control-glass" required value="<?= date('Y-m-d\TH:00', strtotime('+2 hours')) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="employee_id" class="form-label fw-semibold">Profissional Responsável (Opcional)</label>
                    <select name="employee_id" id="employee_id" class="form-control form-control-glass">
                        <option value="">Não especificado</option>
                        <?php foreach ($employees as $e): ?>
                            <option value="<?= (int) $e->id ?>"><?= esc($e->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="notes" class="form-label fw-semibold">Observações</label>
                    <textarea name="notes" id="notes" rows="2" class="form-control form-control-glass" placeholder="Recomendações de busca, alimentação ou tosa..."></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="/business/appointments" class="btn btn-outline-secondary px-4">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Confirmar Agendamento</button>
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
