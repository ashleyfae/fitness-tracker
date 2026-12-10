/**
 * Plate Calculator
 *
 * Opened by tapping the "kg" label next to a set's weight input. Shows which plates
 * to load on each side of an adjustable dumbbell for that weight, lets the user step
 * to the next lighter/heavier reachable weight, and writes the chosen weight back.
 *
 * Reachable weights are calculated server-side (CalculateDumbbellLoadouts) and embedded
 * as JSON: { single: [{kg, plates}], pair: [{kg, plates}] }.
 *
 * The modal's weight field is always the weight of ONE dumbbell. When "Logged as total
 * of both" is ticked, the set's value is halved on the way in and doubled on the way out.
 */
const EPSILON = 0.001;

export class PlateCalculator {
    constructor() {
        this.modal = document.getElementById('plate-calculator-modal');
        if (!this.modal) return;

        this.loadouts = JSON.parse(document.getElementById('plate-calc-loadouts').textContent);
        this.weightInput = document.getElementById('plate-calc-weight');
        this.totalCheckbox = document.getElementById('plate-calc-total');
        this.totalLabel = this.modal.querySelector('.plate-calc--total');
        this.unit = document.getElementById('plate-calc-weight-unit');
        this.totalHint = document.getElementById('plate-calc-total-hint');
        this.result = document.getElementById('plate-calc-result');
        this.prevBtn = document.getElementById('plate-calc-prev');
        this.nextBtn = document.getElementById('plate-calc-next');
        this.useBtn = document.getElementById('plate-calc-use');
        this.modeBtns = this.modal.querySelectorAll('.plate-calc--mode');

        this.targetInput = null; // the set's weight input being edited
        this.mode = 'pair';

        this.attachEventListeners();
    }

    attachEventListeners() {
        const container = document.getElementById('workout-session');

        container.addEventListener('click', (e) => {
            if (e.target.classList.contains('plate-calc-trigger')) {
                this.open(e.target);
            }
        });

        container.addEventListener('keydown', (e) => {
            if (e.target.classList.contains('plate-calc-trigger') && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                this.open(e.target);
            }
        });

        this.modeBtns.forEach(btn => btn.addEventListener('click', () => this.setMode(btn.dataset.mode)));

        this.totalCheckbox.addEventListener('change', () => {
            // Switch the modal's field between "per dumbbell" and the set's logged total
            const weight = this.getWeight();
            if (weight !== null) {
                this.setWeight(this.totalCheckbox.checked ? weight / 2 : weight * 2);
            }
            this.render();
        });

        this.weightInput.addEventListener('input', () => this.render());
        this.prevBtn.addEventListener('click', () => this.step(this.prevBtn));
        this.nextBtn.addEventListener('click', () => this.step(this.nextBtn));
        this.useBtn.addEventListener('click', () => this.use());
    }

    open(trigger) {
        this.targetInput = trigger.closest('.set--field-group').querySelector('.set-weight');
        this.totalCheckbox.checked = false;
        this.setWeight(parseFloat(this.targetInput.value));
        this.setMode('pair');

        this.modal.classList.add('is-active');
        document.documentElement.classList.add('is-clipped');
    }

    close() {
        this.modal.classList.remove('is-active');
        document.documentElement.classList.remove('is-clipped');
    }

    setMode(mode) {
        this.mode = mode;
        this.modeBtns.forEach(btn => btn.classList.toggle('is-active', btn.dataset.mode === mode));

        // "Total of both" only makes sense with two dumbbells
        if (mode === 'single' && this.totalCheckbox.checked) {
            this.totalCheckbox.checked = false;
            const weight = this.getWeight();
            if (weight !== null) this.setWeight(weight * 2);
        }

        this.render();
    }

    getWeight() {
        const weight = parseFloat(this.weightInput.value);
        return Number.isNaN(weight) ? null : weight;
    }

    setWeight(weight) {
        this.weightInput.value = Number.isNaN(weight) || weight === null ? '' : formatKg(weight);
    }

    /** Value to write back to the set's input. */
    getLoggedWeight() {
        const weight = this.getWeight();
        return this.totalCheckbox.checked ? weight * 2 : weight;
    }

    step(btn) {
        if (!btn.dataset.kg) return;
        this.setWeight(parseFloat(btn.dataset.kg));
        this.render();
    }

    use() {
        if (!this.targetInput || this.useBtn.disabled) return;

        this.targetInput.value = formatKg(this.getLoggedWeight());
        this.targetInput.dispatchEvent(new Event('input', { bubbles: true }));
        this.targetInput.dispatchEvent(new Event('change', { bubbles: true }));
        this.close();
    }

    render() {
        const loadouts = this.loadouts[this.mode];
        const weight = this.getWeight();
        const isPair = this.mode === 'pair';

        this.totalLabel.hidden = !isPair;
        this.unit.textContent = isPair ? 'kg each' : 'kg';
        this.totalHint.textContent = this.totalCheckbox.checked && weight !== null
            ? `(${formatKg(weight * 2)} total)`
            : '';

        const match = weight === null ? null : loadouts.find(l => Math.abs(l.kg - weight) < EPSILON);
        const prev = weight === null ? null : [...loadouts].reverse().find(l => l.kg < weight - EPSILON);
        const next = loadouts.find(l => weight === null || l.kg > weight + EPSILON);

        this.renderResult(weight, match, isPair);
        this.renderStep(this.prevBtn, prev, '◀ ', '');
        this.renderStep(this.nextBtn, next, '', ' ▶');

        this.useBtn.disabled = !match;
        this.useBtn.textContent = match && this.totalCheckbox.checked
            ? `Use ${formatKg(this.getLoggedWeight())}`
            : 'Use';
    }

    renderResult(weight, match, isPair) {
        this.result.replaceChildren();
        this.result.classList.toggle('is-unreachable', weight !== null && !match);

        if (weight === null) {
            this.result.textContent = 'Enter a weight';
            return;
        }

        if (!match) {
            this.result.textContent = `Can't make ${formatKg(weight)}kg with ${isPair ? 'two dumbbells' : 'one dumbbell'}`;
            return;
        }

        if (match.plates.length === 0) {
            this.result.textContent = 'Empty handle, no plates';
            return;
        }

        const label = document.createElement('div');
        label.className = 'plate-calc--label';
        label.textContent = 'Each side:';

        const plates = document.createElement('div');
        plates.className = 'plate-calc--plates';
        match.plates.forEach(kg => {
            const plate = document.createElement('span');
            plate.className = `plate plate--${String(kg).replace('.', '-')}`;
            plate.textContent = formatKg(kg);
            plates.appendChild(plate);
        });

        this.result.append(label, plates);
    }

    renderStep(btn, loadout, before, after) {
        btn.disabled = !loadout;
        btn.dataset.kg = loadout ? loadout.kg : '';
        btn.textContent = loadout ? `${before}${formatKg(loadout.kg)}${after}` : `${before}–${after}`;
    }
}

/** 12.5 → "12.5", 4 → "4", 1.25 → "1.25" */
function formatKg(kg) {
    return String(Math.round(kg * 1000) / 1000);
}
