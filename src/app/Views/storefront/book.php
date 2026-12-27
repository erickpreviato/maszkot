<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Online | <?= esc($tenant->company_name) ?></title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: <?= esc($primary) ?>;
            --brand-secondary: <?= esc($secondary) ?>;
            --brand-contrast: <?= esc($contrastOnPrimary) ?>;
        }
        body { font-family: 'Outfit', sans-serif; background: #f1f5f9; color: #0f172a; min-height: 100vh; }
        .book-hero {
            background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%);
            color: var(--brand-contrast);
            padding: 36px 0 68px;
        }
        .book-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            padding: 28px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            margin-top: -42px;
        }
        .btn-brand {
            --bs-btn-bg: var(--brand-primary);
            --bs-btn-border-color: var(--brand-primary);
            --bs-btn-color: var(--brand-contrast);
            --bs-btn-hover-bg: var(--brand-secondary);
            --bs-btn-hover-color: var(--brand-contrast);
            background-color: var(--brand-primary) !important;
            color: var(--brand-contrast) !important;
            border: none;
            border-radius: 12px;
            font-weight: 600;
        }
        .btn-brand:hover, .btn-brand:focus {
            background-color: var(--brand-secondary) !important;
            color: var(--brand-contrast) !important;
            opacity: 0.94;
        }
        .slot-btn {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            border-radius: 10px;
            padding: 8px 14px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.15s;
        }
        .slot-btn:hover:not(:disabled) { border-color: var(--brand-primary); color: var(--brand-primary); }
        .slot-btn.selected { background: var(--brand-primary); border-color: var(--brand-primary); color: var(--brand-contrast); }
        .slot-btn:disabled { opacity: 0.4; text-decoration: line-through; cursor: not-allowed; }
    </style>
</head>
<body>

<header class="book-hero">
    <div class="container" style="max-width: 780px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="/<?= esc($tenant->slug) ?>" class="btn btn-sm btn-outline-light rounded-pill px-3">
                <i class="fas fa-arrow-left me-1"></i> Voltar para <?= esc($tenant->company_name) ?>
            </a>
            <a href="/meu-pet/appointments" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold text-dark">
                Meus Agendamentos
            </a>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-4 bg-white d-flex align-items-center justify-content-center shadow-sm overflow-hidden" style="width: 60px; height: 60px;">
                <?php if (!empty($tenant->logo)): ?>
                    <img src="<?= esc($tenant->logo) ?>" alt="Logo" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <i class="fas fa-paw fa-xl" style="color: var(--brand-primary);"></i>
                <?php endif; ?>
            </div>
            <div>
                <h2 class="fw-bold mb-0">Agendamento Online</h2>
                <div class="small" style="opacity: 0.9;"><?= esc($tenant->company_name) ?> • <?= esc($tenant->city ? $tenant->city . '/' . $tenant->state : $tenant->address) ?></div>
            </div>
        </div>
    </div>
</header>

<main class="container pb-5" style="max-width: 780px;">
    <div class="book-card">
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger mb-4"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?php if (count($pets) === 0): ?>
            <div class="text-center py-4">
                <i class="fas fa-dog fa-3x text-primary mb-3"></i>
                <h5 class="fw-bold">Cadastre seu Pet primeiro!</h5>
                <p class="text-muted small mb-3">Antes de agendar, adicione seu pet ao seu Passaporte Digital Maszkot (leva 20 segundos).</p>
                <a href="/meu-pet/pet/new" class="btn btn-brand px-4 py-2">
                    <i class="fas fa-plus me-1"></i> Cadastrar Meu Pet
                </a>
            </div>
        <?php elseif (count($services) === 0): ?>
            <div class="text-center py-4 text-muted">
                Este estabelecimento ainda não cadastrou serviços para agendamento online.
            </div>
        <?php else: ?>
            <form action="/<?= esc($tenant->slug) ?>/agendar" method="post" id="onlineBookForm">
                <?= csrf_field() ?>
                <input type="hidden" name="time" id="selectedTimeInput" value="" required>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="pet_id" class="form-label fw-bold">1. Qual pet será atendido? *</label>
                        <select name="pet_id" id="pet_id" class="form-select" required>
                            <?php foreach ($pets as $p): ?>
                                <option value="<?= (int) $p->id ?>"><?= esc($p->name) ?> <?= $p->breed ? '(' . esc($p->breed) . ')' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="service_id" class="form-label fw-bold">2. Escolha o serviço *</label>
                        <select name="service_id" id="service_id" class="form-select" required>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= (int) $s->id ?>">
                                    <?= esc($s->name) ?> — R$ <?= number_format((float) $s->price, 2, ',', '.') ?> (<?= (int) ($s->duration ?: 60) ?> min)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="bookDate" class="form-label fw-bold">3. Escolha a data e o horário disponível *</label>
                    <div class="row g-3 align-items-center mb-3">
                        <div class="col-md-5">
                            <input type="date" name="date" id="bookDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                        </div>
                        <div class="col-md-7 small text-muted" id="slotsMetaInfo">
                            Carregando horários disponíveis...
                        </div>
                    </div>

                    <div id="slotsContainer" class="d-flex flex-wrap gap-2"></div>
                </div>

                <?php if (in_array(($tenant->service_mode ?? 'local'), ['home_visit', 'both'], true)): ?>
                <div class="mb-4 p-3 rounded-3 bg-light border">
                    <label for="service_address" class="form-label fw-bold">
                        <i class="fas fa-house-chimney-user text-primary me-1"></i>
                        Endereço para Atendimento a Domicílio <?= ($tenant->service_mode ?? '') === 'home_visit' ? '*' : '(Opcional se preferir em casa)' ?>
                    </label>
                    <input type="text" name="service_address" id="service_address" class="form-control"
                           placeholder="Rua, Número, Complemento, Bairro e Cidade"
                           value="<?= esc(old('service_address')) ?>"
                           <?= ($tenant->service_mode ?? '') === 'home_visit' ? 'required' : '' ?>>
                    <div class="form-text">Atendimento em um raio de até <?= (int) ($tenant->service_radius_km ?? 10) ?> km de <?= esc($tenant->city ?: 'sua região') ?>.</div>
                </div>
                <?php endif; ?>

                <div class="mb-4">
                    <label for="notes" class="form-label fw-bold">Observações para a equipe (Opcional)</label>
                    <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="Ex: Tosa higiênica apenas, alergia a perfume forte, etc."></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="/<?= esc($tenant->slug) ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
                    <button type="submit" id="confirmBookBtn" class="btn btn-brand px-5 py-2" disabled>
                        <i class="fas fa-calendar-check me-2"></i> Confirmar Agendamento
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<script>
(function() {
    const dateInput = document.getElementById('bookDate');
    const serviceInput = document.getElementById('service_id');
    const slotsContainer = document.getElementById('slotsContainer');
    const metaInfo = document.getElementById('slotsMetaInfo');
    const timeInput = document.getElementById('selectedTimeInput');
    const submitBtn = document.getElementById('confirmBookBtn');
    if (!dateInput || !serviceInput) return;

    const slug = <?= json_encode($tenant->slug) ?>;

    function loadSlots() {
        timeInput.value = '';
        submitBtn.disabled = true;
        slotsContainer.innerHTML = '<div class="text-muted small"><i class="fas fa-spinner fa-spin me-1"></i> Consultando agenda ao vivo...</div>';

        const url = '/' + encodeURIComponent(slug) + '/horarios-disponiveis?date=' + encodeURIComponent(dateInput.value) + '&service_id=' + encodeURIComponent(serviceInput.value);
        fetch(url)
            .then(r => r.json())
            .then(data => {
                slotsContainer.innerHTML = '';
                const slots = data.slots || [];
                if (data.is_stay) {
                    metaInfo.innerHTML = `<i class="fas fa-hotel text-primary me-1"></i> Vagas de Hotel/Creche livres nesta data: <strong>${data.spots_left}</strong>`;
                } else {
                    metaInfo.innerHTML = `<i class="far fa-clock text-primary me-1"></i> Duração estimada: <strong>${data.duration_min} min</strong>`;
                }

                if (slots.length === 0) {
                    slotsContainer.innerHTML = '<div class="alert alert-warning w-100 small mb-0">Nenhum horário livre restante nesta data. Escolha outro dia.</div>';
                    return;
                }

                slots.forEach(s => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'slot-btn';
                    btn.textContent = s.time;
                    if (!s.available) {
                        btn.disabled = true;
                        btn.title = 'Horário lotado';
                    } else {
                        btn.addEventListener('click', () => {
                            document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
                            btn.classList.add('selected');
                            timeInput.value = s.time;
                            submitBtn.disabled = false;
                        });
                    }
                    slotsContainer.appendChild(btn);
                });
            })
            .catch(() => {
                slotsContainer.innerHTML = '<div class="alert alert-danger w-100 small mb-0">Erro ao carregar horários. Tente novamente.</div>';
            });
    }

    dateInput.addEventListener('change', loadSlots);
    serviceInput.addEventListener('change', loadSlots);
    loadSlots();
})();
</script>
</body>
</html>
