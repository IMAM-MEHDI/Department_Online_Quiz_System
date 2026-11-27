const STORAGE_KEYS = {
    quizzes: 'quizportal_quizzes',
    history: 'quizportal_history'
};

const SAMPLE_QUIZZES = [
    {
        id: '1',
        title: 'Animal Taxonomy Basics',
        category: 'Zoology',
        description: 'Taxonomic hierarchy, nomenclature and classification.',
        duration: 8,
        questions: [
            {
                q: 'Which is the basic unit of biological classification?',
                options: ['Kingdom', 'Species', 'Phylum', 'Family'],
                correct: 1
            },
            {
                q: 'Who introduced binomial nomenclature?',
                options: ['Darwin', 'Aristotle', 'Carolus Linnaeus', 'Mendel'],
                correct: 2
            },
            {
                q: 'Which rank is directly above species?',
                options: ['Genus', 'Family', 'Order', 'Class'],
                correct: 0
            },
            {
                q: 'The scientific name of humans is:',
                options: ['Homo erectus', 'Homo sapiens', 'Pan sapiens', 'Hominidae sapiens'],
                correct: 1
            }
        ]
    },
    {
        id: '2',
        title: 'Ecology Fundamentals',
        category: 'Ecology',
        description: 'Ecosystem, population, community and ecological interactions.',
        duration: 7,
        questions: [
            {
                q: 'Who coined the term ecology?',
                options: ['Ernst Haeckel', 'Charles Darwin', 'E. P. Odum', 'A. G. Tansley'],
                correct: 0
            },
            {
                q: 'Same-species individuals living in an area form a:',
                options: ['Community', 'Ecosystem', 'Population', 'Biome'],
                correct: 2
            },
            {
                q: 'Which is commonly used as an indicator of air pollution?',
                options: ['Earthworm', 'Lichen', 'Frog', 'Butterfly'],
                correct: 1
            },
            {
                q: 'A keystone species has:',
                options: [
                    'No community impact',
                    'Disproportionately large ecological impact',
                    'Largest body size',
                    'Highest population density'
                ],
                correct: 1
            }
        ]
    },
    {
        id: '3',
        title: 'Cell Biology',
        category: 'Biology',
        description: 'Cell structures, organelles and fundamental cell processes.',
        duration: 6,
        questions: [
            {
                q: 'Which organelle is called the powerhouse of the cell?',
                options: ['Ribosome', 'Golgi body', 'Mitochondrion', 'Lysosome'],
                correct: 2
            },
            {
                q: 'Cell membrane is mainly made of:',
                options: ['Cellulose', 'Phospholipid bilayer', 'DNA and RNA', 'Chitin'],
                correct: 1
            },
            {
                q: 'Most eukaryotic genetic material is housed in the:',
                options: ['Nucleus', 'Vacuole', 'Centrosome', 'Cell wall'],
                correct: 0
            },
            {
                q: 'Protein synthesis occurs at:',
                options: ['Lysosomes', 'Ribosomes', 'Peroxisomes', 'Vacuoles'],
                correct: 1
            }
        ]
    }
];

const VIEW_TITLES = {
    dashboard: 'Dashboard',
    quizzes: 'Available Quizzes',
    results: 'My Results',
    admin: 'Create Quiz',
    quiz: 'Quiz'
};

let quizzes = loadStored(STORAGE_KEYS.quizzes, SAMPLE_QUIZZES);
let history = loadStored(STORAGE_KEYS.history, []);
let activeQuiz = null;
let questionIndex = 0;
let selectedAnswers = [];
let remainingSeconds = 0;
let timerId = null;

const $ = selector => document.querySelector(selector);

function loadStored(key, fallback) {
    try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
}

function saveState() {
    localStorage.setItem(STORAGE_KEYS.quizzes, JSON.stringify(quizzes));
    localStorage.setItem(STORAGE_KEYS.history, JSON.stringify(history));
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[ch]));
}

function stopTimer() {
    if (timerId !== null) {
        clearInterval(timerId);
        timerId = null;
    }
}

function go(view) {
    // Stop any running quiz timer when leaving the quiz attempt screen.
    if (view !== 'quiz') {
        stopTimer();
    }

    document.querySelectorAll('.view').forEach(section => section.classList.add('hidden'));
    const targetView = $('#' + view);
    if (targetView) {
        targetView.classList.remove('hidden');
    }

    document.querySelectorAll('.nav').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.view === view);
    });

    $('#pageTitle').textContent = VIEW_TITLES[view] || view;

    if (view === 'dashboard') renderDashboard();
    if (view === 'quizzes') renderQuizList();
    if (view === 'results') renderResults();
    if (view === 'admin') hideNotice('#formFeedback');
}

function showNotice(selector, message) {
    const el = $(selector);
    if (!el) return;
    el.textContent = message;
    el.classList.remove('hidden');
}

function hideNotice(selector) {
    const el = $(selector);
    if (!el) return;
    el.textContent = '';
    el.classList.add('hidden');
}

function renderQuizCard(quizItem) {
    const count = quizItem.questions.length;
    const questionLabel = `${count} question${count === 1 ? '' : 's'}`;
    return `
        <div class="card">
            <span class="tag">${escapeHtml(quizItem.category)}</span>
            <h4>${escapeHtml(quizItem.title)}</h4>
            <p>${escapeHtml(quizItem.description || 'Practice and check your knowledge.')}</p>
            <div class="meta">◷ ${Number(quizItem.duration)} min &nbsp; · &nbsp; ${questionLabel}</div>
            <button type="button" class="primary" onclick="startQuiz('${escapeHtml(quizItem.id)}')">Start quiz →</button>
        </div>
    `;
}

function renderDashboard() {
    const avg = history.length
        ? Math.round(history.reduce((sum, item) => sum + item.score, 0) / history.length)
        : 0;

    $('#available').textContent = quizzes.length;
    $('#completed').textContent = history.length;
    $('#average').textContent = `${avg}%`;
    $('#featured').innerHTML = quizzes.slice(0, 3).map(renderQuizCard).join('')
        || '<div class="empty">No quizzes yet.</div>';
}

function renderQuizList() {
    const query = ($('#search').value || '').trim().toLowerCase();
    const filtered = quizzes.filter(item => {
        const searchable = [item.title, item.category, item.description]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();
        return searchable.includes(query);
    });

    $('#quizList').innerHTML = filtered.map(renderQuizCard).join('')
        || '<div class="empty">No matching quizzes.</div>';
}

function renderResults() {
    const clearBtn = $('#clear');
    if (clearBtn) {
        clearBtn.disabled = history.length === 0;
    }

    if (!history.length) {
        $('#resultList').innerHTML = '<div class="empty">No attempts yet. Start a quiz to see your results.</div>';
        return;
    }

    $('#resultList').innerHTML = history
        .slice()
        .reverse()
        .map(item => `
            <div class="result">
                <div>
                    <b>${escapeHtml(item.title)}</b>
                    <p>${escapeHtml(item.date)} · ${item.correct}/${item.total} correct</p>
                </div>
                <span class="score">${item.score}%</span>
            </div>
        `)
        .join('');
}

function formatTime(totalSeconds) {
    const mins = Math.floor(totalSeconds / 60);
    const secs = totalSeconds % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}

function startQuiz(id) {
    activeQuiz = quizzes.find(item => item.id === id);
    if (!activeQuiz || !activeQuiz.questions || !activeQuiz.questions.length) return;

    hideNotice('#quizFeedback');
    questionIndex = 0;
    selectedAnswers = Array(activeQuiz.questions.length).fill(null);
    remainingSeconds = Math.max(1, Number(activeQuiz.duration) || 1) * 60;

    go('quiz');
    renderQuestion();

    stopTimer();
    timerId = setInterval(() => {
        remainingSeconds--;
        if (remainingSeconds <= 0) {
            stopTimer();
            finishQuiz(true);
            return;
        }
        const timerEl = document.querySelector('.timer');
        if (timerEl) {
            timerEl.textContent = formatTime(remainingSeconds);
            timerEl.classList.toggle('low', remainingSeconds <= 60);
        }
    }, 1000);
}

function renderQuestion(validationMessage = '') {
    const current = activeQuiz.questions[questionIndex];
    const total = activeQuiz.questions.length;
    const progressPct = ((questionIndex + 1) / total) * 100;
    const isLast = questionIndex === total - 1;

    $('#quizStage').innerHTML = `
        <div class="quiz-shell">
            <div class="quiztop">
                <div>
                    <span class="tag">${escapeHtml(activeQuiz.category)}</span>
                    <h3>${escapeHtml(activeQuiz.title)}</h3>
                </div>
                <span class="timer ${remainingSeconds <= 60 ? 'low' : ''}">${formatTime(remainingSeconds)}</span>
            </div>
            <div class="progress"><div style="width:${progressPct}%"></div></div>
            <small>Question ${questionIndex + 1} of ${total}</small>
            <div class="qtitle">${escapeHtml(current.q)}</div>
            ${validationMessage ? `<div class="notice error" role="alert">${escapeHtml(validationMessage)}</div>` : ''}
            ${current.options.map((opt, idx) => `
                <button type="button" class="answer ${selectedAnswers[questionIndex] === idx ? 'selected' : ''}" onclick="selectOption(${idx})">
                    ${'ABCD'[idx]}. ${escapeHtml(opt)}
                </button>
            `).join('')}
            <div class="actions">
                <button type="button" class="outline" onclick="prevQuestion()" ${questionIndex === 0 ? 'disabled' : ''}>← Previous</button>
                <button type="button" class="primary" onclick="${isLast ? 'submitQuiz()' : 'nextQuestion()'}">
                    ${isLast ? 'Submit quiz' : 'Next →'}
                </button>
            </div>
        </div>
    `;
}

function selectOption(optionIndex) {
    selectedAnswers[questionIndex] = optionIndex;
    renderQuestion();
}

function nextQuestion() {
    if (selectedAnswers[questionIndex] === null) {
        renderQuestion('Please select an answer before continuing.');
        return;
    }
    questionIndex++;
    renderQuestion();
}

function prevQuestion() {
    if (questionIndex > 0) {
        questionIndex--;
        renderQuestion();
    }
}

function submitQuiz() {
    if (selectedAnswers[questionIndex] === null) {
        renderQuestion('Please select an answer before submitting.');
        return;
    }
    finishQuiz(false);
}

function finishQuiz(timedOut = false) {
    stopTimer();
    const total = activeQuiz.questions.length;
    const correct = activeQuiz.questions.reduce(
        (count, question, idx) => count + (selectedAnswers[idx] === question.correct ? 1 : 0),
        0
    );
    const score = Math.round((correct / total) * 100);

    history.push({
        title: activeQuiz.title,
        correct,
        total,
        score,
        date: new Date().toLocaleString()
    });
    saveState();

    $('#quizStage').innerHTML = `
        <div class="quiz-shell">
            <div style="text-align:center">
                <h2>${timedOut ? 'Time is up — Quiz submitted' : 'Quiz completed 🎉'}</h2>
                <p>${escapeHtml(activeQuiz.title)}</p>
                <h1 style="color:var(--purple);font-size:50px">${score}%</h1>
                <p>${correct} out of ${total} correct answers</p>
                <button type="button" class="primary" onclick="go('results')">See results</button>
                <button type="button" class="outline" onclick="go('quizzes')">Other quizzes</button>
            </div>
            <h3>Answer review</h3>
            ${activeQuiz.questions.map((question, idx) => {
                const chosen = selectedAnswers[idx];
                const isCorrect = chosen === question.correct;
                const chosenText = chosen === null ? 'Not answered' : question.options[chosen];
                return `
                    <div class="review">
                        <b>${idx + 1}. ${escapeHtml(question.q)}</b>
                        <p style="color:${isCorrect ? '#239b66' : '#d45c5c'}">
                            Your answer: ${escapeHtml(chosenText)}
                        </p>
                        <p style="color:#239b66">
                            Correct answer: ${escapeHtml(question.options[question.correct])}
                        </p>
                    </div>
                `;
            }).join('')}
        </div>
    `;

    renderDashboard();
}

document.querySelectorAll('[data-view]').forEach(btn => {
    btn.addEventListener('click', () => go(btn.dataset.view));
});

document.querySelectorAll('[data-goto]').forEach(btn => {
    btn.addEventListener('click', () => go(btn.dataset.goto));
});

$('#search').addEventListener('input', renderQuizList);

$('#clear').addEventListener('click', () => {
    if (!history.length) return;
    if (confirm('Clear all results saved in this browser?')) {
        history = [];
        saveState();
        renderResults();
        renderDashboard();
    }
});

$('#createForm').addEventListener('submit', event => {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);

    const title = String(formData.get('title') || '').trim();
    const category = String(formData.get('category') || '').trim();
    const description = String(formData.get('description') || '').trim();
    const duration = Number(formData.get('duration'));
    const question = String(formData.get('question') || '').trim();
    const options = ['a', 'b', 'c', 'd'].map(key => String(formData.get(key) || '').trim());
    const correct = Number(formData.get('correct'));

    if (!title || !category || !question || options.some(opt => !opt) || !Number.isFinite(duration) || duration < 1) {
        showNotice('#formFeedback', 'Please fill in all required fields with valid values.');
        return;
    }

    hideNotice('#formFeedback');

    quizzes.unshift({
        id: 'created_' + Date.now(),
        title,
        category,
        description,
        duration,
        questions: [{ q: question, options, correct }]
    });

    saveState();
    form.reset();
    go('quizzes');
    showNotice('#quizFeedback', `Quiz "${title}" saved in this browser.`);
});

renderDashboard();
