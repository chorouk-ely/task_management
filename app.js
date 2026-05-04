/* 
   TASKFLOW – app.js
   Connecté au backend PHP (register / login) */

const API = {
  register : '/TASK_MANAGEMENT_APP/api/register.php',
  login    : '/TASK_MANAGEMENT_APP/api/login.php',
  tasks: '/TASK_MANAGEMENT_APP/api/tasks.php',
  logout   : '/TASK_MANAGEMENT_APP/api/logout.php'
};

let currentUser   = null;
let tasks         = [];
let currentFilter = 'all';
let currentTab    = 'login';

// ─── Tab switching ────────────────────────────
function switchTab(tab) {
  currentTab = tab;
  const isRegister = tab === 'register';
  document.getElementById('tabLogin').className    = 'tab' + (isRegister ? '' : ' active');
  document.getElementById('tabRegister').className = 'tab' + (isRegister ? ' active' : '');
  document.getElementById('registerFields').style.display = isRegister ? 'block' : 'none';
  document.getElementById('confirmField').style.display   = isRegister ? 'block' : 'none';
  document.getElementById('authBtn').textContent   = isRegister ? 'Create account' : 'Sign in';
  document.getElementById('authTitle').textContent = isRegister ? 'Create account'  : 'Welcome back';
  document.getElementById('authSub').textContent   = isRegister
    ? 'Start managing your tasks today'
    : 'Sign in to your TaskFlow account';
  hideMessages();
}

// ─── Messages ─────────────────────────────────
function showError(msg) {
  const el = document.getElementById('errorMsg');
  el.textContent = msg;
  el.style.display = 'block';
  document.getElementById('successMsg').style.display = 'none';
}

function showSuccess(msg) {
  const el = document.getElementById('successMsg');
  el.textContent = msg;
  el.style.display = 'block';
  document.getElementById('errorMsg').style.display = 'none';
}

function hideMessages() {
  document.getElementById('errorMsg').style.display   = 'none';
  document.getElementById('successMsg').style.display = 'none';
}

// ─── Auth handler ─────────────────────────────
async function handleAuth() {
  const email = document.getElementById('emailInput').value.trim().toLowerCase();
  const pass  = document.getElementById('passInput').value;

  if (!email || !pass) return showError('Please fill in all fields.');

  if (currentTab === 'register') {
    const name    = document.getElementById('regName').value.trim();
    const confirm = document.getElementById('confirmPass').value;
    if (!name)            return showError('Please enter your full name.');
    if (pass.length < 6)  return showError('Password must be at least 6 characters.');
    if (pass !== confirm) return showError('Passwords do not match.');

    try {
      const res  = await fetch(API.register, {
        method  : 'POST',
        headers : { 'Content-Type': 'application/json' },
        body    : JSON.stringify({ name, email, password: pass }),
      });
      const data = await res.json();
      if (data.success) {
        showSuccess('Account created! You can now sign in.');
        setTimeout(() => switchTab('login'), 1600);
      } else {
        showError(data.message || 'Registration failed.');
      }
    } catch (err) {
      showError('Server error. Make sure XAMPP is running.');
    }

  } else {
    try {
      const res  = await fetch(API.login, {
        method  : 'POST',
        headers : { 'Content-Type': 'application/json' },
        body    : JSON.stringify({ email, password: pass }),
      });
      const data = await res.json();
      if (data.success) {
        console.log('Token reçu:', data.token);
        localStorage.setItem('tf_token', data.token);
        localStorage.setItem('tf_user',  JSON.stringify(data.user));
        loginUser(data.user);
      } else {
        showError(data.message || 'Invalid email or password.');
      }
    } catch (err) {
      showError('Server error. Make sure XAMPP is running.');
    }
  }
}

// ─── Demo login ───────────────────────────────
function demoLogin() {
  const demoUser = { id: 0, name: 'Demo User', email: 'demo@taskflow.app' };
  tasks = [
    { id: 1, title: 'Design landing page',  status: 'done',     created_at: '2026-04-20' },
    { id: 2, title: 'Build REST API',        status: 'pending',  created_at: '2026-04-25' },
    { id: 3, title: 'Fix UI bugs',           status: 'progress', created_at: '2026-04-27' },
  ];
  loginUser(demoUser);
}

// ─── Login / Logout ───────────────────────────
function loginUser(user) {
  currentUser = user;
  document.getElementById('userAvatar').textContent = user.name.charAt(0).toUpperCase();
  document.getElementById('userName').textContent   = user.name.split(' ')[0];
  document.getElementById('authScreen').style.display = 'none';
  document.getElementById('dashboard').style.display  = 'block';
  if (user.id !== 0) { loadTasks(); } else { renderTasks(); }
}

function logout() {
  currentUser = null;
  tasks       = [];
  localStorage.removeItem('tf_token');
  localStorage.removeItem('tf_user');
  document.getElementById('authScreen').style.display = 'flex';
  document.getElementById('dashboard').style.display  = 'none';
  document.getElementById('emailInput').value = '';
  document.getElementById('passInput').value  = '';
  hideMessages();
}

// ─── Auto-login si token existe ───────────────
window.addEventListener('load', () => {
  const token = localStorage.getItem('tf_token');
  const user  = localStorage.getItem('tf_user');
  if (token && user) { loginUser(JSON.parse(user)); }
});

// ─── CRUD Tasks via API ───────────────────────
// Modifier loadTasks()
async function loadTasks() {
    const token = localStorage.getItem('tf_token');
    if (!token) return;
    
    try {
        const res = await fetch(API.tasks, {
            method: 'GET',
            headers: { 
                'Authorization': 'Bearer ' + token 
            }
        });
        const data = await res.json();
        if (data.success) { 
            tasks = data.tasks; 
            renderTasks(); 
        } else if (!data.success) {
            console.error('Erreur:', data.message);
            if (data.message.includes('Token')) {
                logout();
            }
        }
    } catch (err) { 
        console.error('Erreur chargement tâches:', err); 
    }
}

// Modifier addTaskToServer()
async function addTaskToServer(title, status,category = '', due_date = '') {
    const token = localStorage.getItem('tf_token');
    if (!token) return;
    
    try {
        const res = await fetch(API.tasks, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({ title, status })
        });
        const data = await res.json();
        if (data.success) { 
            tasks.push(data.task); 
            renderTasks(); 
        } else {
            console.error('Erreur:', data.message);
        }
    } catch (err) {
        console.error('Erreur ajout tâche:', err);
    }
}

// Modifier updateTaskOnServer()
async function updateTaskOnServer(id, status) {
    const token = localStorage.getItem('tf_token');
    if (!token) return;
    
    try {
        await fetch(API.tasks, {
            method: 'PUT',
            headers: { 
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({ id, status }),
        });
    } catch (err) {
        console.error('Erreur mise à jour:', err);
    }
}

// Modifier deleteTaskFromServer()
async function deleteTaskFromServer(id) {
    const token = localStorage.getItem('tf_token');
    if (!token) return;
    
    try {
        await fetch(API.tasks, {
            method: 'DELETE',
            headers: { 
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({ id }),
        });
    } catch (err) {
        console.error('Erreur suppression:', err);
    }
}

// ─── Filters ──────────────────────────────────
function setFilter(f, btn) {
  currentFilter = f;
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  renderTasks();
}
 function renderTasks() {
  const search = (document.getElementById('searchInput').value || '').toLowerCase();
  const filtered = tasks.filter(t => {
    if (currentFilter === 'pending' && t.status === 'done') return false;
    if (currentFilter === 'done' && t.status !== 'done') return false;
    if (search && !t.title.toLowerCase().includes(search)) return false;
    return true;
  });

  document.getElementById('statTotal').textContent = tasks.length;
  document.getElementById('statPending').textContent = tasks.filter(t => t.status !== 'done').length;
  document.getElementById('statDone').textContent = tasks.filter(t => t.status === 'done').length;

  const list = document.getElementById('taskList');
  if (filtered.length === 0) {
    list.innerHTML = `<div class="empty-state">No tasks found. Add one above!</div>`;
    return;
  }

  list.innerHTML = filtered.map(t => {
    const badgeClass = t.status === 'done' ? 'badge-done' : t.status === 'progress' ? 'badge-progress' : 'badge-pending';
    const badgeLabel = t.status === 'done' ? 'Completed' : t.status === 'progress' ? 'In Progress' : 'Pending';
    const date = t.created_at ? t.created_at.split(' ')[0] : '';
    const dueDate = t.due_date ? `<span class="due-date ${isOverdue(t.due_date) ? 'overdue' : ''}">📅 ${t.due_date}</span>` : '';
    const category = t.category ? `<span class="task-category ${t.category}">${t.category}</span>` : '';
    
    return `<div class="task-item" data-id="${t.id}" data-status="${t.status}">
      <div class="task-check ${t.status === 'done' ? 'done' : ''}" onclick="toggleTask(${t.id})"></div>
      <div class="task-info">
        <div class="task-name ${t.status === 'done' ? 'done' : ''}" ondblclick="startEditTitle(${t.id}, '${escapeHtml(t.title)}')">
          <span class="task-title-text">${escapeHtml(t.title)}</span>
          <input type="text" class="edit-title-input" style="display:none" value="${escapeHtml(t.title)}">
        </div>
        <div class="task-meta">
          Added ${date}
          ${dueDate}
          ${category}
        </div>
      </div>
      <span class="task-badge ${badgeClass}">${badgeLabel}</span>
      <button class="del-btn" onclick="deleteTask(${t.id})">🗑️</button>
    </div>`;
  }).join('');
}
// Fonction pour éditer le titre inline
function startEditTitle(taskId, currentTitle) {
  const taskItem = document.querySelector(`.task-item[data-id="${taskId}"]`);
  const titleSpan = taskItem.querySelector('.task-title-text');
  const editInput = taskItem.querySelector('.edit-title-input');
  
  titleSpan.style.display = 'none';
  editInput.style.display = 'inline-block';
  editInput.focus();
  editInput.select();
  
  const saveEdit = async () => {
    const newTitle = editInput.value.trim();
    if (newTitle && newTitle !== currentTitle) {
      await updateTaskTitleOnServer(taskId, newTitle);
      const task = tasks.find(t => t.id === taskId);
      if (task) {
        task.title = newTitle;
        renderTasks();
      }
    } else {
      titleSpan.style.display = 'inline';
      editInput.style.display = 'none';
    }
  };
  
  editInput.onblur = saveEdit;
  editInput.onkeypress = (e) => {
    if (e.key === 'Enter') {
      saveEdit();
    } else if (e.key === 'Escape') {
      titleSpan.style.display = 'inline';
      editInput.style.display = 'none';
    }
  };
}
// Fonction API pour mettre à jour le titre
async function updateTaskTitleOnServer(id, title) {
    const token = localStorage.getItem('tf_token');
    try {
        const res = await fetch(API.tasks, {
            method: 'PUT',
            headers: { 
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({ id, title })
        });
        const data = await res.json();
        if (!data.success) {
            console.error('Erreur mise à jour titre:', data.message);
        }
    } catch (err) {
        console.error('Erreur:', err);
    }
}
// ─── Task actions ─────────────────────────────
async function toggleTask(id) {
  const task = tasks.find(t => t.id === id);
  if (!task) return;
  task.status = task.status === 'done' ? 'pending' : 'done';
  renderTasks();
  if (currentUser.id !== 0) await updateTaskOnServer(id, task.status);
}

async function deleteTask(id) {
  if (!confirm('Delete this task?')) return;
  tasks = tasks.filter(t => t.id !== id);
  renderTasks();
  if (currentUser.id !== 0) await deleteTaskFromServer(id);
}

// ─── Modal ────────────────────────────────────
function openModal() {
  document.getElementById('modalBg').classList.add('open');
  setTimeout(() => document.getElementById('newTaskTitle').focus(), 50);
}

function closeModal() {
  document.getElementById('modalBg').classList.remove('open');
  document.getElementById('newTaskTitle').value  = '';
  document.getElementById('newTaskStatus').value = 'pending';
}

function handleModalBgClick(e) {
  if (e.target === document.getElementById('modalBg')) closeModal();
}

async function addTask() {
  const title  = document.getElementById('newTaskTitle').value.trim();
  const status = document.getElementById('newTaskStatus').value;
  const category = document.getElementById('newTaskCategory').value;
  const due_date = document.getElementById('newTaskDueDate').value;
  if (!title) { document.getElementById('newTaskTitle').focus(); return; }
  closeModal();
  if (currentUser.id !== 0) {
    await addTaskToServer(title, status);
  } else {
    tasks.push({ id: Date.now(), title, status, category, due_date, created_at: new Date().toISOString().split('T')[0] });
    renderTasks();
  }
}

// ─── Keyboard shortcuts ───────────────────────
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeModal();
  if (e.key === 'Enter' && document.activeElement.id === 'newTaskTitle') addTask();
  if (e.key === 'Enter' && ['emailInput','passInput','confirmPass'].includes(document.activeElement.id)) handleAuth();
});

// ─── Helpers ──────────────────────────────────
function escapeHtml(str) {
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
// Mode sombre
function toggleTheme() {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('darkMode', isDark);
    const themeBtn = document.querySelector('.theme-toggle');
    themeBtn.textContent = isDark ? '☀️' : '🌙';
}
// Charger la préférence du mode sombre
function loadThemePreference() {
    const isDark = localStorage.getItem('darkMode') === 'true';
    if (isDark) {
        document.body.classList.add('dark-mode');
        document.querySelector('.theme-toggle').textContent = '☀️';
    }
}