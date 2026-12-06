const root = document.getElementById('cbt');

if (root) {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const cards = [...root.querySelectorAll('[data-question]')];
    const navButtons = [...root.querySelectorAll('[data-goto]')];
    const saveStatus = document.querySelector('[data-save-status]');
    const submitForm = document.getElementById('submit-form');
    const timer = document.querySelector('[data-timer]');
    let current = 0;
    let submitting = false;

    const show = (index) => {
        current = Math.max(0, Math.min(cards.length - 1, index));
        cards.forEach((card, i) => { card.hidden = i !== current; });
        navButtons.forEach((button, i) => button.classList.toggle('is-current', i === current));
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const refreshAnswered = () => {
        let answered = 0;
        cards.forEach((card, i) => {
            const done = card.querySelector('input:checked') !== null;
            navButtons[i].classList.toggle('is-answered', done);
            answered += done ? 1 : 0;
        });
        document.querySelectorAll('[data-answered-count]').forEach((el) => { el.textContent = answered; });
    };

    const submitNow = () => {
        if (submitting) return;
        submitting = true;
        submitForm.submit();
    };

    const save = async (questionId, optionId, attempt = 1) => {
        saveStatus.textContent = 'Saving...';
        try {
            const response = await fetch(root.dataset.answerUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ question_id: questionId, option_id: optionId }),
            });
            const data = await response.json().catch(() => ({}));
            if ((response.status === 409 || response.status === 403) && data.redirect) {
                submitting = true;
                window.location = data.redirect;
                return;
            }
            if (!response.ok) throw new Error(String(response.status));
            saveStatus.textContent = 'All answers saved';
        } catch (error) {
            if (attempt < 4) {
                saveStatus.textContent = 'Connection problem, retrying...';
                setTimeout(() => save(questionId, optionId, attempt + 1), 2000 * attempt);
            } else {
                saveStatus.textContent = 'Not saved - check your connection';
            }
        }
    };

    root.addEventListener('change', (event) => {
        if (event.target.type !== 'radio') return;
        const card = event.target.closest('[data-question]');
        refreshAnswered();
        save(Number(card.dataset.questionId), Number(event.target.value));
    });

    root.addEventListener('click', (event) => {
        const target = event.target.closest('button');
        if (!target) return;
        if (target.hasAttribute('data-next')) show(current + 1);
        if (target.hasAttribute('data-prev')) show(current - 1);
        if (target.dataset.goto !== undefined) show(Number(target.dataset.goto));
    });

    const dialog = document.getElementById('submit-dialog');
    document.querySelectorAll('[data-open-submit]').forEach((button) => {
        button.addEventListener('click', () => {
            refreshAnswered();
            dialog.showModal();
        });
    });
    dialog.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());

    const endsAt = Date.now() + Number(timer.dataset.seconds) * 1000;
    const label = timer.querySelector('span');
    const tick = () => {
        const left = Math.max(0, Math.round((endsAt - Date.now()) / 1000));
        const hours = Math.floor(left / 3600);
        const minutes = Math.floor((left % 3600) / 60);
        const seconds = String(left % 60).padStart(2, '0');
        label.textContent = hours > 0 ? `${hours}:${String(minutes).padStart(2, '0')}:${seconds}` : `${minutes}:${seconds}`;
        timer.classList.toggle('is-low', left <= 300);
        if (left === 0) {
            submitNow();
            return;
        }
        setTimeout(tick, 1000);
    };

    submitForm.addEventListener('submit', () => { submitting = true; });
    window.addEventListener('beforeunload', (event) => {
        if (!submitting) event.preventDefault();
    });

    const gate = root.querySelector('[data-gate]');
    const gateReasons = root.querySelector('[data-gate-reasons]');
    const fullscreenButton = root.querySelector('[data-enter-fullscreen]');
    const content = root.querySelector('[data-cbt-content]');
    const supportsFullscreen = document.fullscreenEnabled && typeof document.documentElement.requestFullscreen === 'function';
    const blockers = new Map();

    const syncGate = () => {
        const reasons = new Map(blockers);
        if (supportsFullscreen && document.fullscreenElement === null) {
            reasons.set('fullscreen', 'Full screen is required. Click the button below.');
        }
        gateReasons.innerHTML = '';
        reasons.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            gateReasons.appendChild(item);
        });
        fullscreenButton.hidden = !reasons.has('fullscreen');
        gate.hidden = reasons.size === 0;
        content.hidden = reasons.size > 0;
    };

    const setBlocker = (key, message) => {
        if (message) {
            blockers.set(key, message);
        } else {
            blockers.delete(key);
        }
        syncGate();
    };

    fullscreenButton.addEventListener('click', () => {
        document.documentElement.requestFullscreen().catch(() => {});
    });
    document.addEventListener('fullscreenchange', syncGate);

    if (root.dataset.proctoring === '1') {
        import('./cbt-proctoring.js').then(({ startProctoring }) => startProctoring(root, { setBlocker, csrf }));
    }

    ['copy', 'cut', 'paste', 'contextmenu', 'dragstart', 'selectstart'].forEach((type) => {
        document.addEventListener(type, (event) => event.preventDefault());
    });
    document.addEventListener('keydown', (event) => {
        const key = event.key.toLowerCase();
        if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'p', 's', 'u', 'v', 'x'].includes(key)) event.preventDefault();
        if (key === 'f12') event.preventDefault();
    });

    refreshAnswered();
    show(0);
    syncGate();
    tick();
}
