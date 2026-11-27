const STORAGE_KEYS = {
    quizzes: 'quizportal_quizzes',
    history: 'quizportal_history',
    subjects: 'quizportal_subjects',
    users: 'quizportal_users',
    role: 'quizportal_role'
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

const SAMPLE_SUBJECTS = [
    { id: 'sub_1', name: 'Zoology', department: 'Life Sciences' },
    { id: 'sub_2', name: 'Ecology', department: 'Environmental Studies' },
    { id: 'sub_3', name: 'Biology', department: 'Biological Sciences' }
];

const SAMPLE_USERS = [
    { id: 'usr_1', name: 'Amina Rahman', code: 'STU-101', role: 'Student', active: true },
    { id: 'usr_2', name: 'Imam Mehdi', code: 'STU-102', role: 'Student', active: true },
    { id: 'usr_3', name: 'Dr. Farhana Karim', code: 'FAC-201', role: 'Teacher', active: true }
];

const VIEW_TITLES = {
    dashboard: 'Dashboard',
    quizzes: 'Available Quizzes',
    results: 'My Results',
    admin: 'Create Quiz',
    manageQuizzes: 'Manage Quizzes',
    classResults: 'Class Results',
    subjects: 'Department Subjects',
    users: 'Department Users',
    quiz: 'Quiz'
};

const ROLE_CONFIG = {
    student: {
        heroTag: 'WELCOME BACK',
        heroTitle: 'Learn. Practice. Improve.',
        heroDesc: 'Check your quizzes and track your progress.',
        heroBtn: 'Explore quizzes →',
        heroTarget: 'quizzes'
    },
    teacher: {
        heroTag: 'TEACHER WORKSPACE',
        heroTitle: 'Create. Manage. Evaluate.',
        heroDesc: 'Build multiple-choice quizzes and review class performance.',
        heroBtn: 'Create a quiz →',
        heroTarget: 'admin'
    },
    admin: {
        heroTag: 'ADMINISTRATION',
        heroTitle: 'Organize. Oversee. Maintain.',
        heroDesc: 'Manage department subjects, demo users, and quiz records.',
        heroBtn: 'Manage subjects →',
        heroTarget: 'subjects'
    }
};

let quizzes = loadStored(STORAGE_KEYS.quizzes, SAMPLE_QUIZZES);
let history = loadStored(STORAGE_KEYS.history, []);
let subjects = loadStored(STORAGE_KEYS.subjects, SAMPLE_SUBJECTS);
let users = loadStored(STORAGE_KEYS.users, SAMPLE_USERS);
let currentRole = localStorage.getItem(STORAGE_KEYS.role) || 'student';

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
    localStorage.setItem(STORAGE_KEYS.subjects, JSON.stringify(subjects));
    localStorage.setItem(STORAGE_KEYS.users, JSON.stringify(users));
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

function applyRole(role) {
    currentRole = ROLE_CONFIG[role] ? role : 'student';
    localStorage.setItem(STORAGE_KEYS.role, currentRole);
    $('#roleSelect').value = currentRole;

    document.querySelectorAll('.nav[data-roles]').forEach(btn => {
        const allowed = btn.dataset.roles.split(',');
        btn.classList.toggle('hidden', !allowed.includes(currentRole));
    });

    const activeNav = document.querySelector('.nav.active');
    if (activeNav && activeNav.classList.contains('hidden')) {
        go('dashboard');
    } else {
        renderDashboard();
    }
}

function go(view) {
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
    if (view === 'admin') initCreateForm();
    if (view === 'manageQuizzes') renderManageQuizzes();
    if (view === 'classResults') renderClassResults();
    if (view === 'subjects') renderSubjects();
    if (view === 'users') renderUsers();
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
    const cfg = ROLE_CONFIG[currentRole];
    $('#heroTag').textContent = cfg.heroTag;
    $('#heroTitle').textContent = cfg.heroTitle;
    $('#heroDesc').textContent = cfg.heroDesc;
    $('#heroBtn').textContent = cfg.heroBtn;
    $('#heroBtn').dataset.goto = cfg.heroTarget;

    const avg = history.length
        ? Math.round(history.reduce((sum, item) => sum + item.score, 0) / history.length)
        : 0;
    const totalQuestions = quizzes.reduce((sum, q) => sum + q.questions.length, 0);

    if (currentRole === 'teacher') {
        $('#stat1Label').textContent = 'Total Quizzes';
        $('#stat2Label').textContent = 'Total Questions';
        $('#stat3Label').textContent = 'Class Attempts';
        $('#available').textContent = quizzes.length;
        $('#completed').textContent = totalQuestions;
        $('#average').textContent = history.length;
    } else if (currentRole === 'admin') {
        $('#stat1Label').textContent = 'Active Subjects';
        $('#stat2Label').textContent = 'Department Users';
        $('#stat3Label').textContent = 'Total Quizzes';
        $('#available').textContent = subjects.length;
        $('#completed').textContent = users.length;
        $('#average').textContent = quizzes.length;
    } else {
        $('#stat1Label').textContent = 'Available Quizzes';
        $('#stat2Label').textContent = 'Quizzes Completed';
        $('#stat3Label').textContent = 'Average Score';
        $('#available').textContent = quizzes.length;
        $('#completed').textContent = history.length;
        $('#average').textContent = `${avg}%`;
    }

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

function renderSubjectSuggestions() {
    const datalist = $('#subjectSuggestions');
    if (!datalist) return;
    datalist.innerHTML = subjects
        .map(sub => `<option value="${escapeHtml(sub.name)}"></option>`)
        .join('');
}

function createQuestionBlockHtml(index) {
    return `
        <div class="question-block" data-q-index="${index}">
            <div class="question-block-head">
                <strong>Question ${index + 1} <span class="req" aria-hidden="true">*</span></strong>
                ${index > 0 ? '<button type="button" class="outline remove-q-btn">Remove</button>' : ''}
            </div>
            <label>Question text <span class="req" aria-hidden="true">*</span>
                <textarea class="q-text" rows="2" required placeholder="Enter the multiple-choice question"></textarea>
            </label>
            <div class="options">
                <label>Option A <span class="req" aria-hidden="true">*</span>
                    <input class="q-opt-0" required>
                </label>
                <label>Option B <span class="req" aria-hidden="true">*</span>
                    <input class="q-opt-1" required>
                </label>
                <label>Option C <span class="req" aria-hidden="true">*</span>
                    <input class="q-opt-2" required>
                </label>
                <label>Option D <span class="req" aria-hidden="true">*</span>
                    <input class="q-opt-3" required>
                </label>
            </div>
            <label>Correct answer <span class="req" aria-hidden="true">*</span>
                <select class="q-correct">
                    <option value="0">Option A</option>
                    <option value="1">Option B</option>
                    <option value="2">Option C</option>
                    <option value="3">Option D</option>
                </select>
            </label>
        </div>
    `;
}

function refreshQuestionNumbers() {
    document.querySelectorAll('#questionBlocks .question-block').forEach((block, idx) => {
        block.dataset.qIndex = idx;
        const heading = block.querySelector('.question-block-head strong');
        if (heading) {
            heading.innerHTML = `Question ${idx + 1} <span class="req" aria-hidden="true">*</span>`;
        }
    });
}

function initCreateForm() {
    hideNotice('#formFeedback');
    renderSubjectSuggestions();
    const container = $('#questionBlocks');
    if (container && !container.children.length) {
        container.innerHTML = createQuestionBlockHtml(0);
    }
}

function renderManageQuizzes() {
    hideNotice('#manageQuizFeedback');
    if (!quizzes.length) {
        $('#manageQuizList').innerHTML = '<div class="empty">No quizzes available.</div>';
        return;
    }

    $('#manageQuizList').innerHTML = quizzes.map(item => `
        <div class="result">
            <div>
                <b>${escapeHtml(item.title)}</b>
                <p>${escapeHtml(item.category)} · ${item.questions.length} question${item.questions.length === 1 ? '' : 's'} · ${Number(item.duration)} min</p>
            </div>
            <div class="btn-group">
                <button type="button" class="secondary" onclick="startQuiz('${escapeHtml(item.id)}')">Preview</button>
                <button type="button" class="outline" onclick="deleteQuiz('${escapeHtml(item.id)}')">Delete</button>
            </div>
        </div>
    `).join('');
}

function deleteQuiz(id) {
    const target = quizzes.find(q => q.id === id);
    if (!target) return;
    if (!confirm(`Delete quiz "${target.title}"?`)) return;

    quizzes = quizzes.filter(q => q.id !== id);
    saveState();
    renderManageQuizzes();
    renderDashboard();
    showNotice('#manageQuizFeedback', `Deleted quiz "${target.title}".`);
}

function renderClassResults() {
    const filterSelect = $('#resultFilter');
    const selectedTitle = filterSelect.value;
    const uniqueTitles = [...new Set(history.map(item => item.title))];

    filterSelect.innerHTML = '<option value="">All quizzes</option>'
        + uniqueTitles.map(t => `<option value="${escapeHtml(t)}" ${t === selectedTitle ? 'selected' : ''}>${escapeHtml(t)}</option>`).join('');

    const filtered = selectedTitle ? history.filter(item => item.title === selectedTitle) : history;
    $('#clearAllResultsBtn').disabled = history.length === 0;

    if (!filtered.length) {
        $('#classResultList').innerHTML = '<div class="empty">No attempts recorded yet.</div>';
        return;
    }

    $('#classResultList').innerHTML = filtered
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

function renderSubjects() {
    if (!subjects.length) {
        $('#subjectList').innerHTML = '<div class="empty">No subjects added yet.</div>';
        return;
    }

    $('#subjectList').innerHTML = subjects.map(sub => `
        <div class="result">
            <div>
                <b>${escapeHtml(sub.name)}</b>
                <p>Department: ${escapeHtml(sub.department)}</p>
            </div>
            <button type="button" class="outline" onclick="deleteSubject('${escapeHtml(sub.id)}')">Remove</button>
        </div>
    `).join('');
}

function deleteSubject(id) {
    subjects = subjects.filter(sub => sub.id !== id);
    saveState();
    renderSubjects();
    renderDashboard();
}

function renderUsers() {
    if (!users.length) {
        $('#userList').innerHTML = '<div class="empty">No department users added yet.</div>';
        return;
    }

    $('#userList').innerHTML = users.map(usr => `
        <div class="result">
            <div>
                <b>${escapeHtml(usr.name)}</b> <span class="${usr.active ? 'badge-active' : 'badge-inactive'}">${usr.active ? 'Active' : 'Inactive'}</span>
                <p>${escapeHtml(usr.role)} · ID: ${escapeHtml(usr.code)}</p>
            </div>
            <div class="btn-group">
                <button type="button" class="secondary" onclick="toggleUserStatus('${escapeHtml(usr.id)}')">${usr.active ? 'Deactivate' : 'Activate'}</button>
                <button type="button" class="outline" onclick="deleteUser('${escapeHtml(usr.id)}')">Remove</button>
            </div>
        </div>
    `).join('');
}

function toggleUserStatus(id) {
    users = users.map(usr => usr.id === id ? { ...usr, active: !usr.active } : usr);
    saveState();
    renderUsers();
}

function deleteUser(id) {
    users = users.filter(usr => usr.id !== id);
    saveState();
    renderUsers();
    renderDashboard();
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

    const resultView = currentRole === 'student' ? 'results' : 'classResults';

    $('#quizStage').innerHTML = `
        <div class="quiz-shell">
            <div style="text-align:center">
                <h2>${timedOut ? 'Time is up — Quiz submitted' : 'Quiz completed 🎉'}</h2>
                <p>${escapeHtml(activeQuiz.title)}</p>
                <h1 style="color:var(--purple);font-size:50px">${score}%</h1>
                <p>${correct} out of ${total} correct answers</p>
                <button type="button" class="primary" onclick="go('${resultView}')">See results</button>
                <button type="button" class="outline" onclick="go('${currentRole === 'admin' ? 'manageQuizzes' : 'quizzes'}')">Back to quizzes</button>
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

$('#roleSelect').addEventListener('change', event => {
    applyRole(event.target.value);
});

$('#search').addEventListener('input', renderQuizList);
$('#resultFilter').addEventListener('change', renderClassResults);

$('#clear').addEventListener('click', () => {
    if (!history.length) return;
    if (confirm('Clear all results saved in this browser?')) {
        history = [];
        saveState();
        renderResults();
        renderDashboard();
    }
});

$('#clearAllResultsBtn').addEventListener('click', () => {
    if (!history.length) return;
    if (confirm('Clear all class results saved in this browser?')) {
        history = [];
        saveState();
        renderClassResults();
        renderDashboard();
    }
});

$('#resetQuizzesBtn').addEventListener('click', () => {
    if (confirm('Restore default sample quizzes? Custom quizzes will be removed.')) {
        quizzes = JSON.parse(JSON.stringify(SAMPLE_QUIZZES));
        saveState();
        renderManageQuizzes();
        renderDashboard();
        showNotice('#manageQuizFeedback', 'Sample quizzes restored.');
    }
});

$('#addQuestionBtn').addEventListener('click', () => {
    const container = $('#questionBlocks');
    const nextIndex = container.children.length;
    container.insertAdjacentHTML('beforeend', createQuestionBlockHtml(nextIndex));
});

$('#questionBlocks').addEventListener('click', event => {
    if (!event.target.classList.contains('remove-q-btn')) return;
    event.target.closest('.question-block').remove();
    refreshQuestionNumbers();
});

$('#createForm').addEventListener('submit', event => {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);

    const title = String(formData.get('title') || '').trim();
    const category = String(formData.get('category') || '').trim();
    const description = String(formData.get('description') || '').trim();
    const duration = Number(formData.get('duration'));

    const blocks = [...document.querySelectorAll('#questionBlocks .question-block')];
    const parsedQuestions = blocks.map(block => ({
        q: block.querySelector('.q-text').value.trim(),
        options: [0, 1, 2, 3].map(i => block.querySelector(`.q-opt-${i}`).value.trim()),
        correct: Number(block.querySelector('.q-correct').value)
    }));

    const hasInvalidQuestion = parsedQuestions.some(item => !item.q || item.options.some(opt => !opt));

    if (!title || !category || !Number.isFinite(duration) || duration < 1 || !parsedQuestions.length || hasInvalidQuestion) {
        showNotice('#formFeedback', 'Please fill in all required quiz and question fields.');
        return;
    }

    hideNotice('#formFeedback');

    quizzes.unshift({
        id: 'created_' + Date.now(),
        title,
        category,
        description,
        duration,
        questions: parsedQuestions
    });

    saveState();
    form.reset();
    $('#questionBlocks').innerHTML = createQuestionBlockHtml(0);
    go('quizzes');
    showNotice('#quizFeedback', `Quiz "${title}" (${parsedQuestions.length} question${parsedQuestions.length === 1 ? '' : 's'}) saved in this browser.`);
});

$('#subjectForm').addEventListener('submit', event => {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    const name = String(formData.get('subjectName') || '').trim();
    const department = String(formData.get('department') || '').trim();
    if (!name || !department) return;

    subjects.push({ id: 'sub_' + Date.now(), name, department });
    saveState();
    form.reset();
    renderSubjects();
    renderDashboard();
});

$('#userForm').addEventListener('submit', event => {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    const name = String(formData.get('fullName') || '').trim();
    const code = String(formData.get('userCode') || '').trim();
    const role = String(formData.get('userRole') || 'Student');
    if (!name || !code) return;

    users.push({ id: 'usr_' + Date.now(), name, code, role, active: true });
    saveState();
    form.reset();
    renderUsers();
    renderDashboard();
});

applyRole(currentRole);
