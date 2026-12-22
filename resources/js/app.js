import './bootstrap';

const timer = document.querySelector('[data-countdown-seconds]');
if (timer) {
    let remaining = Number(timer.dataset.countdownSeconds || 0);
    const render = () => {
        const hours = Math.floor(remaining / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        const seconds = remaining % 60;
        timer.textContent = [hours, minutes, seconds].map((value) => String(value).padStart(2, '0')).join(':');
        timer.setAttribute('aria-label', `${hours} hours, ${minutes} minutes, ${seconds} seconds remaining`);
        timer.classList.toggle('timer-warning', remaining <= 300);
    };
    render();
    window.setInterval(() => {
        remaining = Math.max(0, remaining - 1); render();
        if (remaining === 0) document.querySelector('[data-practice-form]')?.requestSubmit();
    }, 1000);
}

const menuButton = document.querySelector('[data-menu-toggle]');
const mobileNav = document.querySelector('[data-mobile-nav]');
menuButton?.addEventListener('click', () => {
    const open = menuButton.getAttribute('aria-expanded') !== 'true';
    menuButton.setAttribute('aria-expanded', String(open));
    mobileNav?.toggleAttribute('hidden', !open);
});

document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
        if (!window.confirm(element.dataset.confirm)) event.preventDefault();
    });
});

document.querySelectorAll('[data-secret-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.secretToggle);
        if (!(input instanceof HTMLInputElement)) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        button.textContent = showing ? 'Show' : 'Hide';
        button.setAttribute('aria-label', `${showing ? 'Show' : 'Hide'} ${input.labels?.[0]?.textContent?.trim() || 'secret'}`);
    });
});

const practiceRoot = document.querySelector('[data-practice-root]');
const questionsNode = document.getElementById('practice-questions');
if (practiceRoot && questionsNode) {
    const questions = JSON.parse(questionsNode.textContent || '[]');
    const form = document.querySelector('[data-practice-form]');
    const storageKey = `auracle-practice:${form?.dataset.sessionId || 'session'}`;
    let saved = {};
    try { saved = JSON.parse(sessionStorage.getItem(storageKey) || '{}'); } catch { saved = {}; }
    let current = 0;
    let enteredAt = Date.now();
    const durations = {};
    const heading = practiceRoot.querySelector('[data-question-heading]');
    const passage = practiceRoot.querySelector('[data-question-passage]');
    const text = practiceRoot.querySelector('[data-question-text]');
    const options = practiceRoot.querySelector('[data-option-list]');
    const previous = practiceRoot.querySelector('[data-previous]');
    const next = practiceRoot.querySelector('[data-next]');
    const nav = practiceRoot.querySelector('[data-question-nav]');
    const status = practiceRoot.querySelector('[data-save-status]');
    const progressLabel = practiceRoot.querySelector('[data-progress-label]');
    const progressBar = practiceRoot.querySelector('[data-progress-bar]');
    const value = (candidate) => typeof candidate === 'string' ? candidate : '';
    const recordTime = () => {
        const question = questions[current];
        if (question?.id) durations[question.id] = (durations[question.id] || 0) + Math.max(0, Math.round((Date.now() - enteredAt) / 1000));
        enteredAt = Date.now();
    };
    const updateProgress = () => {
        const answered = Object.keys(saved).length;
        progressLabel.textContent = `${answered} of ${questions.length} answered`;
        progressBar.style.setProperty('--progress', `${questions.length ? (answered / questions.length) * 100 : 0}%`);
        nav.querySelectorAll('button').forEach((button, index) => {
            button.classList.toggle('is-current', index === current);
            button.classList.toggle('is-answered', Boolean(saved[questions[index]?.id]));
        });
    };
    const render = () => {
        const question = questions[current];
        if (!question) { heading.textContent = 'No questions were returned'; text.textContent = 'Please return and start another session.'; return; }
        heading.textContent = `Question ${current + 1} of ${questions.length}`;
        text.textContent = value(question.text || question.question);
        const section = value(question.section || question.passage);
        passage.hidden = !section; passage.textContent = section;
        options.replaceChildren();
        Object.entries(question.options || {}).forEach(([key, label]) => {
            const wrapper = document.createElement('label'); wrapper.className = 'option';
            const input = document.createElement('input'); input.type = 'radio'; input.name = `answers[${question.id}]`; input.value = key; input.checked = saved[question.id] === key;
            const keyNode = document.createElement('span'); keyNode.className = 'option-key'; keyNode.textContent = key;
            const labelNode = document.createElement('span'); labelNode.textContent = String(label);
            input.addEventListener('change', () => { saved[question.id] = key; sessionStorage.setItem(storageKey, JSON.stringify(saved)); status.textContent = 'Answer saved on this device'; updateProgress(); });
            wrapper.append(input, keyNode, labelNode); options.append(wrapper);
        });
        previous.disabled = current === 0; next.textContent = current === questions.length - 1 ? 'Review answers' : 'Save and next';
        status.textContent = saved[question.id] ? 'Answer saved on this device' : 'No answer selected'; updateProgress();
    };
    questions.forEach((question, index) => {
        const button = document.createElement('button'); button.type = 'button'; button.textContent = String(index + 1); button.setAttribute('aria-label', `Go to question ${index + 1}`);
        button.addEventListener('click', () => { recordTime(); current = index; render(); }); nav.append(button);
    });
    previous.addEventListener('click', () => { if (current > 0) { recordTime(); current--; render(); } });
    next.addEventListener('click', () => { if (current < questions.length - 1) { recordTime(); current++; render(); } else nav.querySelector('button:not(.is-answered)')?.focus(); });
    form?.addEventListener('submit', () => {
        recordTime();
        form.querySelectorAll('input[type="radio"]').forEach((input) => { input.disabled = true; });
        Object.entries(saved).forEach(([id, answer]) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = `answers[${id}]`; input.value = String(answer); form.append(input); });
        Object.entries(durations).forEach(([id, seconds]) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = `durations[${id}]`; input.value = String(seconds); form.append(input); });
        sessionStorage.removeItem(storageKey);
    });
    render();
}
