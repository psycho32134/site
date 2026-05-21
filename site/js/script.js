
function toggleTheme() {
    const body = document.body;
    const toggleBtn = document.getElementById('themeToggle');
    
    if (body.classList.contains('dark-theme')) {
        body.classList.remove('dark-theme');
        localStorage.setItem('theme', 'light');
        if (toggleBtn) toggleBtn.innerHTML = '🌙 Темная';
    } else {
        body.classList.add('dark-theme');
        localStorage.setItem('theme', 'dark');
        if (toggleBtn) toggleBtn.innerHTML = '☀️ Светлая';
    }
}

function loadSavedTheme() {
    const savedTheme = localStorage.getItem('theme');
    const toggleBtn = document.getElementById('themeToggle');
    
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-theme');
        if (toggleBtn) toggleBtn.innerHTML = '☀️ Светлая';
    } else {
        document.body.classList.remove('dark-theme');
        if (toggleBtn) toggleBtn.innerHTML = '🌙 Темная';
    }
}


function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}


function setupModalCloseOnOutsideClick() {
    window.onclick = function(event) {
        if (event.target.classList && event.target.classList.contains('modal')) {
            event.target.classList.remove('active');
        }
    }
}


function switchTab(tabName) {
    window.location.href = 'dashboard.php?tab=' + tabName;
}

function selectTeam(teamId) {
    window.location.href = 'dashboard.php?team_id=' + teamId + '&tab=teams';
}

function updateTaskStatus(taskId, newStatus, teamId) {
    window.location.href = 'dashboard.php?update_task_status=1&task_id=' + taskId + '&new_status=' + newStatus + '&team_id=' + teamId + '&tab=teams';
}


function updatePersonalTaskStatus(taskId, newStatus) {
    window.location.href = 'dashboard.php?update_personal_status=1&task_id=' + taskId + '&new_status=' + newStatus + '&tab=personal';
}


function deleteTask(taskId, teamId) {
    if (confirm('Удалить эту задачу?')) {
        window.location.href = 'dashboard.php?delete_task=' + taskId + '&team_id=' + teamId + '&tab=teams';
    }
}

function deletePersonalTask(taskId) {
    if (confirm('Удалить эту задачу?')) {
        window.location.href = 'dashboard.php?delete_personal_task=' + taskId + '&tab=personal';
    }
}

let draggedItem = null;

function setupDragAndDrop() {
    document.addEventListener('dragstart', function(e) {
        if (e.target.classList && e.target.classList.contains('task-card')) {
            draggedItem = e.target;
            e.target.classList.add('dragging');
            e.dataTransfer.setData('text/plain', e.target.dataset.taskId);
            e.dataTransfer.effectAllowed = 'move';
        }
    });
    
    document.addEventListener('dragend', function(e) {
        if (e.target.classList && e.target.classList.contains('task-card')) {
            e.target.classList.remove('dragging');
            draggedItem = null;
        }
    });
    
    document.addEventListener('dragover', function(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
    });
    
    document.addEventListener('drop', function(e) {
        e.preventDefault();
        
        let dropTarget = e.target.closest('.task-list');
        if (!dropTarget) return;
        
        const taskId = draggedItem ? draggedItem.dataset.taskId : e.dataTransfer.getData('text/plain');
        if (!taskId) return;
        
        const newStatus = dropTarget.dataset.status;
        if (newStatus) {
            const isPersonal = window.location.href.indexOf('tab=personal') !== -1;
            if (isPersonal) {
                updatePersonalTaskStatus(taskId, newStatus);
            } else {
                const teamIdElement = document.querySelector('[data-team-id]');
                const teamId = teamIdElement ? teamIdElement.dataset.teamId : '';
                updateTaskStatus(taskId, newStatus, teamId);
            }
        }
    });
}

function validateRegistrationForm() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (password && confirmPassword) {
        if (password.value !== confirmPassword.value) {
            alert('Пароли не совпадают');
            return false;
        }
        if (password.value.length < 6) {
            alert('Пароль должен содержать минимум 6 символов');
            return false;
        }
    }
    return true;
}

function validateTeamForm() {
    const teamName = document.getElementById('team_name');
    if (teamName && teamName.value.trim() === '') {
        alert('Введите название команды');
        return false;
    }
    return true;
}

function validateTaskForm() {
    const taskTitle = document.getElementById('task_title');
    if (taskTitle && taskTitle.value.trim() === '') {
        alert('Введите название задачи');
        return false;
    }
    return true;
}


function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        padding: 12px 20px;
        border-radius: 8px;
        color: white;
        z-index: 1000;
        animation: slideIn 0.3s ease;
    `;
    
    if (type === 'success') {
        toast.style.backgroundColor = '#2ed573';
    } else if (type === 'error') {
        toast.style.backgroundColor = '#ff4757';
    } else {
        toast.style.backgroundColor = '#764ba2';
    }
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function() {
    
    loadSavedTheme();
    
    setupModalCloseOnOutsideClick();
    
    if (document.querySelector('.task-card')) {
        setupDragAndDrop();
    }
});
let currentZoom = 1;

function zoomGantt(direction) {
    const timeline = document.getElementById('ganttTimeline');
    if (!timeline) return;
    
    if (direction === 'in') {
        currentZoom = Math.min(currentZoom + 0.2, 2);
    } else {
        currentZoom = Math.max(currentZoom - 0.2, 0.6);
    }
    
    timeline.style.transform = `scaleX(${currentZoom})`;
    timeline.style.transformOrigin = 'left top';
}

function resetGantt() {
    const timeline = document.getElementById('ganttTimeline');
    if (!timeline) return;
    
    currentZoom = 1;
    timeline.style.transform = 'scaleX(1)';
}