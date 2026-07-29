<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Adicionar Vacina<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-syringe text-primary me-2"></i> Adicionar Comprovante de Vacina</h4>

            <form action="/meu-pet/vaccines/new" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="pet_id" class="form-label">Selecione o Pet</label>
                    <select name="pet_id" id="pet_id" class="form-control form-control-glass" required style="background: #fff;">
                        <option value="">Selecione...</option>
                        <?php foreach ($pets as $p): ?>
                            <option value="<?= $p->id ?>"><?= $p->name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="vaccine_name" class="form-label">Nome da Vacina</label>
                    <input type="text" name="vaccine_name" id="vaccine_name" class="form-control form-control-glass" required placeholder="Ex: Múltipla V10 ou Antirrábica">
                </div>

                <div class="mb-3">
                    <label for="application_date" class="form-label">Data de Aplicação</label>
                    <input type="date" name="application_date" id="application_date" class="form-control form-control-glass" required>
                </div>

                <div class="mb-3">
                    <label for="expiration_date" class="form-label">Data de Validade (Vencimento)</label>
                    <input type="date" name="expiration_date" id="expiration_date" class="form-control form-control-glass" required>
                </div>

                <div class="mb-4">
                    <label for="proof_file" class="form-label">Comprovante PDF / Imagem (Opcional)</label>
                    <input type="file" name="proof_file" id="proof_file" class="form-control form-control-glass">
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/meu-pet/vaccines" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Vacina</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
