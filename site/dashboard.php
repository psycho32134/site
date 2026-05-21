<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

$teams = getUserTeams($user_id);
$selected_team_id = isset($_GET['team_id']) ? $_GET['team_id'] : (isset($teams[0]) ? $teams[0]['id'] : null);
$personal_tasks = getPersonalTasks($user_id);

$personal_tasks_by_status = [
    'pending' => [],
    'in_progress' => [],
    'completed' => []
];

foreach ($personal_tasks as $task) {
    $status = $task['status'];
    if (isset($personal_tasks_by_status[$status])) {
        $personal_tasks_by_status[$status][] = $task;
    }
}

$current_team = null;
$team_tasks = [];
$user_role = 'member';

if ($selected_team_id) {
    foreach ($teams as $t) {
        if ($t['id'] == $selected_team_id) {
            $current_team = $t;
            $user_role = $t['user_role'] ?? 'member';
            break;
        }
    }
    $team_tasks = getTeamTasks($selected_team_id);
}

$team_tasks_by_status = [
    'pending' => [],
    'in_progress' => [],
    'completed' => []
];

foreach ($team_tasks as $task) {
    $status = $task['status'];
    if (isset($team_tasks_by_status[$status])) {
        $team_tasks_by_status[$status][] = $task;
    }
}

if (isset($_GET['update_task_status']) && isset($_GET['task_id']) && isset($_GET['new_status'])) {
    $task_id = $_GET['task_id'];
    $new_status = $_GET['new_status'];
    updateTaskStatus($task_id, $new_status);
    header("Location: dashboard.php?team_id=" . $selected_team_id . "&tab=teams");
    exit();
}

if (isset($_GET['update_personal_status']) && isset($_GET['task_id']) && isset($_GET['new_status'])) {
    $task_id = $_GET['task_id'];
    $new_status = $_GET['new_status'];
    updatePersonalTaskStatus($task_id, $new_status);
    header("Location: dashboard.php?tab=personal");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_team'])) {
    $name = trim($_POST['team_name']);
    $description = trim($_POST['team_description']);
    
    if (!empty($name)) {
        $db = new Database();
        $team_id = $db->createTeam($name, $description, $user_id);
        
        if ($team_id) {
            header("Location: dashboard.php?team_id=" . $team_id);
            exit();
        } else {
            $error = "Ошибка создания команды";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_task']) && $selected_team_id) {
    $title = trim($_POST['task_title']);
    $description = trim($_POST['task_description']);
    $priority = $_POST['task_priority'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    
    if (!empty($title)) {
        $db = new Database();
        $result = $db->createTask([
            'title' => $title,
            'description' => $description,
            'priority' => (int)$priority,
            'status' => 'pending',
            'team_id' => $selected_team_id,
            'user_id' => $user_id,
            'due_date' => $due_date
        ]);
        
        if (!isset($result['error'])) {
            header("Location: dashboard.php?team_id=" . $selected_team_id);
            exit();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_personal_task'])) {
    $title = trim($_POST['personal_task_title']);
    $description = trim($_POST['personal_task_description']);
    $priority = $_POST['personal_task_priority'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    
    if (!empty($title)) {
        $db = new Database();
        $result = $db->createPersonalTask([
            'user_id' => $user_id,
            'title' => $title,
            'description' => $description,
            'priority' => (int)$priority,
            'status' => 'pending',
            'due_date' => $due_date
        ]);
        
        if (!isset($result['error'])) {
            header("Location: dashboard.php?tab=personal");
            exit();
        } else {
            $error = "Ошибка создания задачи: " . ($result['message'] ?? 'Неизвестная ошибка');
        }
    }
}

if (isset($_GET['delete_task'])) {
    $task_id = $_GET['task_id'];
    $db = new Database();
    $db->deleteTask($task_id);
    header("Location: dashboard.php?team_id=" . $selected_team_id);
    exit();
}

if (isset($_GET['delete_personal_task'])) {
    $task_id = $_GET['delete_personal_task'];
    $db = new Database();
    $db->deletePersonalTask($task_id);
    header("Location: dashboard.php?tab=personal");
    exit();
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'teams';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZTask - Панель управления</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard">
        <header class="dashboard-header">
            <div class="container">
                <div class="logo">
                    <h1>⚡ ZTask</h1>
                </div>
                <div class="user-info">
                    <button class="theme-toggle" onclick="toggleTheme()" id="themeToggle">🌙 Темная</button>
                    <span>👋 Добро пожаловать, <?php echo htmlspecialchars($_SESSION['full_name'] ?: $_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">🚪 Выйти</a>
                </div>
            </div>
        </header>
        
        <main class="dashboard-content">
            <div class="container">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <div id="teams-tab" class="tab-content <?php echo $active_tab == 'teams' ? 'active' : ''; ?>">
                    <section class="projects-section">
                        <div class="section-header">
                            <h2>👥 Мои команды</h2>
                            <button class="btn-add" onclick="openModal('teamModal')">+ Новая команда</button>
                        </div>
                        
                        <div class="projects-grid">
                            <?php if (empty($teams)): ?>
                                <p style="color: #666; grid-column: 1/-1; text-align: center; padding: 40px;">
                                    У вас пока нет команд. Создайте первую команду!
                                </p>
                            <?php else: ?>
                                <?php foreach ($teams as $team): ?>
                                    <div class="project-card <?php echo ($selected_team_id == $team['id']) ? 'selected' : ''; ?>" 
                                        onclick="selectTeam('<?php echo $team['id']; ?>')">
                                        <h3>👥 <?php echo htmlspecialchars($team['name']); ?></h3>
                                        <p class="project-description">
                                            <?php echo htmlspecialchars($team['description'] ?: 'Нет описания'); ?>
                                        </p>
                                        <div class="project-meta">
                                            <span>👑 <?php echo ($team['user_role'] == 'owner') ? 'Руководитель' : 'Участник'; ?></span>
                                            <span>📅 Создана: <?php echo date('d.m.Y', strtotime($team['created_at'])); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                    
                    <?php if ($current_team): ?>
                    <section class="project-tasks-board" data-team-id="<?php echo $selected_team_id; ?>">
                        <div class="section-header">
                            <h2>📊 Задачи команды: <?php echo htmlspecialchars($current_team['name']); ?></h2>
                            <button class="btn-add" onclick="openModal('taskModal')">+ Новая задача</button>
                            <?php if ($user_role == 'owner'): ?>
                                <span class="badge" style="background: #dc3545; color: white; padding: 5px 10px; border-radius: 20px;">👑 Вы руководитель</span>
                            <?php else: ?>
                                <span class="badge" style="background: #198754; color: white; padding: 5px 10px; border-radius: 20px;">👤 Участник</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="board-columns">
                            <div class="column" data-status="pending">
                                <div class="column-header">
                                    <h3>📝 Нужно сделать</h3>
                                    <span class="task-count"><?php echo count($team_tasks_by_status['pending']); ?></span>
                                </div>
                                <div class="task-list" id="pending-tasks" data-status="pending">
                                    <?php foreach ($team_tasks_by_status['pending'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="updateTaskStatus('<?php echo $task['id']; ?>', 'in_progress', '<?php echo $selected_team_id; ?>')">▶ В работу</button>
                                                <button class="btn-small btn-danger" onclick="deleteTask('<?php echo $task['id']; ?>', '<?php echo $selected_team_id; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="column" data-status="in_progress">
                                <div class="column-header">
                                    <h3>⚡ В процессе</h3>
                                    <span class="task-count"><?php echo count($team_tasks_by_status['in_progress']); ?></span>
                                </div>
                                <div class="task-list" id="inprogress-tasks" data-status="in_progress">
                                    <?php foreach ($team_tasks_by_status['in_progress'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="updateTaskStatus('<?php echo $task['id']; ?>', 'completed', '<?php echo $selected_team_id; ?>')">✅ Завершить</button>
                                                <button class="btn-small" onclick="updateTaskStatus('<?php echo $task['id']; ?>', 'pending', '<?php echo $selected_team_id; ?>')">◀ Назад</button>
                                                <button class="btn-small btn-danger" onclick="deleteTask('<?php echo $task['id']; ?>', '<?php echo $selected_team_id; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="column" data-status="completed">
                                <div class="column-header">
                                    <h3>✅ Завершено</h3>
                                    <span class="task-count"><?php echo count($team_tasks_by_status['completed']); ?></span>
                                </div>
                                <div class="task-list" id="completed-tasks" data-status="completed">
                                    <?php foreach ($team_tasks_by_status['completed'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>" style="opacity: 0.7;">
                                            <div class="task-header">
                                                <span class="task-title">✅ <?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="updateTaskStatus('<?php echo $task['id']; ?>', 'in_progress', '<?php echo $selected_team_id; ?>')">🔄 Вернуть</button>
                                                <button class="btn-small btn-danger" onclick="deleteTask('<?php echo $task['id']; ?>', '<?php echo $selected_team_id; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </section>
                    <?php endif; ?>
                </div>
                
                <div id="personal-tab" class="tab-content <?php echo $active_tab == 'personal' ? 'active' : ''; ?>">
                    <section class="personal-tasks-list">
                        <div class="section-header">
                            <h2>👤 Личные задачи</h2>
                            <button class="btn-add" onclick="openModal('personalTaskModal')">+ Новая личная задача</button>
                        </div>
                        
                        <div class="board-columns">
                            <div class="column">
                                <div class="column-header">
                                    <h3>📝 Нужно сделать</h3>
                                    <span class="task-count"><?php echo count($personal_tasks_by_status['pending']); ?></span>
                                </div>
                                <div class="task-list">
                                    <?php foreach ($personal_tasks_by_status['pending'] as $task): ?>
                                        <div class="task-card">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="updatePersonalTaskStatus('<?php echo $task['id']; ?>', 'in_progress')">▶ В работу</button>
                                                <button class="btn-small btn-danger" onclick="deletePersonalTask('<?php echo $task['id']; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="column">
                                <div class="column-header">
                                    <h3>⚡ В процессе</h3>
                                    <span class="task-count"><?php echo count($personal_tasks_by_status['in_progress']); ?></span>
                                </div>
                                <div class="task-list">
                                    <?php foreach ($personal_tasks_by_status['in_progress'] as $task): ?>
                                        <div class="task-card">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="updatePersonalTaskStatus('<?php echo $task['id']; ?>', 'completed')">✅ Завершить</button>
                                                <button class="btn-small" onclick="updatePersonalTaskStatus('<?php echo $task['id']; ?>', 'pending')">◀ Назад</button>
                                                <button class="btn-small btn-danger" onclick="deletePersonalTask('<?php echo $task['id']; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="column">
                                <div class="column-header">
                                    <h3>✅ Завершено</h3>
                                    <span class="task-count"><?php echo count($personal_tasks_by_status['completed']); ?></span>
                                </div>
                                <div class="task-list">
                                    <?php foreach ($personal_tasks_by_status['completed'] as $task): ?>
                                        <div class="task-card" style="opacity: 0.7;">
                                            <div class="task-header">
                                                <span class="task-title">✅ <?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small btn-danger" onclick="deletePersonalTask('<?php echo $task['id']; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
                
                <!-- Остальные вкладки (gantt, analytics, settings, calendar) остаются без изменений -->
                <div id="gantt-tab" class="tab-content <?php echo $active_tab == 'gantt' ? 'active' : ''; ?>">
                    <div class="gantt-container">
                        <div class="gantt-header">
                            <h2>📊 Диаграмма Ганта - Проект: Учебный проект</h2>
                            <div class="gantt-controls">
                                <button class="btn-small" onclick="zoomGantt('in')">🔍 Увеличить</button>
                                <button class="btn-small" onclick="zoomGantt('out')">🔍 Уменьшить</button>
                                <button class="btn-small" onclick="resetGantt()">⟳ Сброс</button>
                            </div>
                        </div>
                        <div class="gantt-wrapper">
                            <div class="gantt-timeline" id="ganttTimeline">
                                <!-- Заголовок с датами -->
                                <div class="gantt-header-row">
                                    <div class="gantt-task-name">Задачи</div>
                                    <div class="gantt-dates">
                                        <div class="gantt-date">Апр 10</div>
                                        <div class="gantt-date">Апр 11</div>
                                        <div class="gantt-date">Апр 12</div>
                                        <div class="gantt-date">Апр 13</div>
                                        <div class="gantt-date">Апр 14</div>
                                        <div class="gantt-date">Апр 15</div>
                                        <div class="gantt-date">Апр 16</div>
                                        <div class="gantt-date">Апр 17</div>
                                        <div class="gantt-date">Апр 18</div>
                                        <div class="gantt-date">Апр 19</div>
                                        <div class="gantt-date">Апр 20</div>
                                        <div class="gantt-date">Апр 21</div>
                                        <div class="gantt-date">Апр 22</div>
                                        <div class="gantt-date">Апр 23</div>
                                        <div class="gantt-date">Апр 24</div>
                                        <div class="gantt-date">Апр 25</div>
                                        <div class="gantt-date">Апр 26</div>
                                    </div>
                                </div>
                                
                                <!-- Задача 1 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">📖</span> Изучить документацию
                                        <span class="task-progress">75%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-blue" style="width: 60%; left: 0%;" title="Изучить документацию: 10.04 - 20.04">
                                            <span class="bar-label">10.04 - 20.04</span>
                                        </div>
                                        <div class="gantt-progress" style="width: 75%; left: 0%;"></div>
                                    </div>
                                </div>
                                
                                <!-- Задача 2 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">📺</span> Просмотреть видеоуроки
                                        <span class="task-progress">100%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-green" style="width: 40%; left: 10%;" title="Просмотреть видеоуроки: 12.04 - 18.04">
                                            <span class="bar-label">12.04 - 18.04</span>
                                        </div>
                                        <div class="gantt-progress" style="width: 100%; left: 10%;"></div>
                                    </div>
                                </div>
                                
                                <!-- Задача 3 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">✍️</span> Выполнить тестовое задание
                                        <span class="task-progress">30%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-purple" style="width: 30%; left: 30%;" title="Выполнить тестовое задание: 16.04 - 25.04">
                                            <span class="bar-label">16.04 - 25.04</span>
                                        </div>
                                        <div class="gantt-progress" style="width: 30%; left: 30%;"></div>
                                    </div>
                                </div>
                                
                                <!-- Задача 4 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">📊</span> Подготовить отчет
                                        <span class="task-progress">50%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-orange" style="width: 25%; left: 50%;" title="Подготовить отчет: 15.04 - 21.04">
                                            <span class="bar-label">15.04 - 21.04</span>
                                        </div>
                                        <div class="gantt-progress" style="width: 50%; left: 50%;"></div>
                                    </div>
                                </div>
                                
                                <!-- Задача 5 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">🤝</span> Провести встречу с командой
                                        <span class="task-progress">0%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-cyan" style="width: 10%; left: 55%;" title="Провести встречу с командой: 16.04">
                                            <span class="bar-label">16.04</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Задача 6 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">📧</span> Ответить на письма
                                        <span class="task-progress">100%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-green" style="width: 15%; left: 0%;" title="Ответить на письма: 10.04 - 12.04">
                                            <span class="bar-label">10.04 - 12.04</span>
                                        </div>
                                        <div class="gantt-progress" style="width: 100%; left: 0%;"></div>
                                    </div>
                                </div>
                                
                                <!-- Задача 7 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">🛒</span> Купить продукты
                                        <span class="task-progress">0%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-pink" style="width: 8%; left: 70%;" title="Купить продукты: 20.04">
                                            <span class="bar-label">20.04</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Задача 8 -->
                                <div class="gantt-row">
                                    <div class="gantt-task-name">
                                        <span class="task-indent">🏥</span> Записаться к врачу
                                        <span class="task-progress">100%</span>
                                    </div>
                                    <div class="gantt-bars">
                                        <div class="gantt-bar bar-green" style="width: 5%; left: 25%;" title="Записаться к врачу: 13.04">
                                            <span class="bar-label">13.04</span>
                                        </div>
                                        <div class="gantt-progress" style="width: 100%; left: 25%;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="gantt-legend">
                            <div class="legend-title">📋 Обозначения:</div>
                            <div class="legend-item"><div class="legend-color bar-blue"></div> Плановая работа</div>
                            <div class="legend-item"><div class="legend-color bar-green"></div> Завершено</div>
                            <div class="legend-item"><div class="legend-color bar-purple"></div> В процессе</div>
                            <div class="legend-item"><div class="legend-color bar-orange"></div> Отчетность</div>
                            <div class="legend-item"><div class="legend-color bar-cyan"></div> Встречи</div>
                            <div class="legend-item"><div class="legend-color bar-pink"></div> Личные дела</div>
                            <div class="legend-item"><div class="legend-progress"></div> Прогресс выполнения</div>
                        </div>
                        
                        <div class="gantt-note">
                            💡 *Диаграмма Ганта находится в разработке. Это демонстрационный пример визуализации сроков задач.
                        </div>
                    </div>
                </div>
                
                <div id="analytics-tab" class="tab-content <?php echo $active_tab == 'analytics' ? 'active' : ''; ?>">
                    <div class="gantt-placeholder">
                        <h3>📈 Аналитика и отчеты</h3>
                        <p>Функция находится в разработке. Здесь будет отображаться статистика по проектам и задачам.</p>
                        <p>🎯 Планируется: графики выполнения задач, отчеты по исполнителям, анализ загрузки команды.</p>
                    </div>
                </div>
                
                <div id="settings-tab" class="tab-content <?php echo $active_tab == 'settings' ? 'active' : ''; ?>">
                    <div class="gantt-placeholder">
                        <h3>⚙️ Настройки профиля</h3>
                        <p>Функция находится в разработке. Здесь можно будет настроить уведомления, сменить пароль и управлять профилем.</p>
                        <p>🎯 Планируется: смена пароля, настройка уведомлений, выбор темы оформления.</p>
                    </div>
                </div>
                
                <div id="calendar-tab" class="tab-content <?php echo $active_tab == 'calendar' ? 'active' : ''; ?>">
                    <div class="gantt-placeholder">
                        <h3>📅 Календарь задач</h3>
                        <p>Функция находится в разработке. Здесь будет отображаться календарь с дедлайнами задач.</p>
                        <p>🎯 Планируется: отображение задач по дням, добавление событий, синхронизация с Google Calendar.</p>
                    </div>
                </div>
                
            </div>
        </main>
        <footer class="dashboard-footer">
            <div class="container">
                <div class="tabs">
                    <button class="tab-link <?php echo $active_tab == 'teams' ? 'active' : ''; ?>" onclick="switchTab('teams')">👥 Мои команды</button>
                    <button class="tab-link <?php echo $active_tab == 'personal' ? 'active' : ''; ?>" onclick="switchTab('personal')">👤 Личные задачи</button>
                    <button class="tab-link <?php echo $active_tab == 'gantt' ? 'active' : ''; ?>" onclick="switchTab('gantt')">📊 Диаграмма Ганта</button>
                    <button class="tab-link <?php echo $active_tab == 'analytics' ? 'active' : ''; ?>" onclick="switchTab('analytics')">📈 Аналитика</button>
                    <button class="tab-link <?php echo $active_tab == 'calendar' ? 'active' : ''; ?>" onclick="switchTab('calendar')">📅 Календарь</button>
                    <button class="tab-link <?php echo $active_tab == 'settings' ? 'active' : ''; ?>" onclick="switchTab('settings')">⚙️ Настройки</button>
                </div>
            </div>
        </footer>
    </div>

    <div id="teamModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Создать новую команду</h3>
                <button class="close-modal" onclick="closeModal('teamModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="team_name">Название команды *</label>
                    <input type="text" id="team_name" name="team_name" required>
                </div>
                <div class="form-group">
                    <label for="team_description">Описание</label>
                    <textarea id="team_description" name="team_description" rows="4"></textarea>
                </div>
                <button type="submit" name="add_team" class="btn btn-block">Создать команду</button>
            </form>
        </div>
    </div>
    
    <div id="taskModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Создать новую задачу</h3>
                <button class="close-modal" onclick="closeModal('taskModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="task_title">Название задачи *</label>
                    <input type="text" id="task_title" name="task_title" required>
                </div>
                <div class="form-group">
                    <label for="task_description">Описание</label>
                    <textarea id="task_description" name="task_description" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label for="task_priority">Приоритет</label>
                    <select id="task_priority" name="task_priority">
                        <option value="3">🟢 Низкий</option>
                        <option value="2" selected>🟡 Средний</option>
                        <option value="1">🔴 Высокий</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="due_date">Срок выполнения</label>
                    <input type="date" id="due_date" name="due_date">
                </div>
                <button type="submit" name="add_task" class="btn btn-block">Создать задачу</button>
            </form>
        </div>
    </div>
    
    <div id="personalTaskModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Новая личная задача</h3>
                <button class="close-modal" onclick="closeModal('personalTaskModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="personal_task_title">Название *</label>
                    <input type="text" id="personal_task_title" name="personal_task_title" required>
                </div>
                <div class="form-group">
                    <label for="personal_task_description">Описание</label>
                    <textarea id="personal_task_description" name="personal_task_description" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label for="personal_task_priority">Приоритет</label>
                    <select id="personal_task_priority" name="personal_task_priority">
                        <option value="3">🟢 Низкий</option>
                        <option value="2" selected>🟡 Средний</option>
                        <option value="1">🔴 Высокий</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="due_date">Срок выполнения</label>
                    <input type="date" id="due_date" name="due_date">
                </div>
                <button type="submit" name="add_personal_task" class="btn btn-block">Создать задачу</button>
            </form>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>