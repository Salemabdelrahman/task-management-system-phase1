<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();
$role = $_SESSION['role'];
$username = $_SESSION['username'];
$userId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المهام</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            --chat-bg: #f0f2f5;
            --chat-mine: #005c4b; /* WhatsApp-like dark green for sent */
            --chat-other: #ffffff;
            --accent-color: #3b82f6;
        }
        
        /* Spacing overrides for compactness */
        .top-navbar {
            margin-bottom: 0.5rem !important;
        }
        .main-content {
            padding: 0.5rem 1.25rem 0 1.25rem !important;
        }
        .mb-4 {
            margin-bottom: 0.5rem !important;
        }
        .mb-3 {
            margin-bottom: 0.25rem !important;
        }
        .stat-card {
            margin-bottom: 0.5rem;
        }
        .row.g-3, .row.g-2 {
            --bs-gutter-y: 0.5rem;
        }

        /* --- Premium Stats Cards --- */
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 0.5rem 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            border: 1px solid rgba(226, 232, 240, 0.8);
            display: flex; align-items: center; gap: 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        .stat-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem;
        }
        
        /* --- Task Cards --- */
        .task-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.04);
            border: 1px solid #f1f5f9;
            margin-bottom: 0.6rem;
            padding: 0.5rem 1rem;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
        }
        .task-card::before {
            content: ''; position: absolute; top: 0; right: 0; bottom: 0; width: 4px;
            background: #cbd5e1; /* Default border color */
        }
        .priority-high::before { background: #ef4444; }
        .priority-urgent::before { background: #dc2626; }
        .priority-medium::before { background: #f59e0b; }
        .priority-low::before { background: #10b981; }

        .task-card:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.06);
            transform: translateY(-1px);
        }

            letter-spacing: 0.3px;
        }
        .status-badge { 
            padding: 4px 10px; 
            border-radius: 20px; 
            font-size: 0.75rem; 
            font-weight: 600; 
            letter-spacing: 0.3px;
        }
        .status-todo { background: #f3f4f6; color: #4b5563; }
        .status-in_progress { background: #e0f2fe; color: #0284c7; }
        .status-review { background: #fef3c7; color: #d97706; }
        .status-done { background: #dcfce7; color: #16a34a; }

        /* --- Premium Modal --- */
        .modal-content {
            border: none;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .modal-header-premium {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .modal-header-premium .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
            opacity: 0.8;
        }
        
        /* --- Chat Interface --- */
        .chat-layout { height: 500px; display: flex; flex-direction: column; }
        
        .chat-sidebar-info {
            background: #f8fafc;
            border-left: 1px solid #e2e8f0;
            padding: 1.5rem;
            overflow-y: auto;
        }

        .chat-area {
            background-color: #efeae2; /* WhatsApp-like background */
            background-image: url("https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png"); /* Subtle pattern */
            flex-grow: 1;
            overflow-y: auto;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .message-bubble { 
            max-width: 80%; 
            padding: 0.75rem 1rem; 
            border-radius: 12px; 
            font-size: 0.95rem; 
            position: relative;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
            line-height: 1.5;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .message-mine { 
            align-self: flex-end; 
            background-color: #d9fdd3; 
            color: #111b21; 
            border-top-left-radius: 0;
        }
        .message-other { 
            align-self: flex-start; 
            background-color: #ffffff; 
            color: #111b21; 
            border-top-right-radius: 0;
        }
        
        .message-meta {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 4px;
            margin-top: 4px;
            font-size: 0.7rem;
            color: #667781;
        }

        .chat-input-wrapper {
            background: #f0f2f5;
            padding: 1rem;
            display: flex;
            gap: 0.75rem;
            align-items: center;
            border-top: 1px solid #e2e8f0;
            position: sticky;
            bottom: 0;
            z-index: 10;
        }
        /* Force colors with ID selector for max specificity */
        #chatInput.chat-input-field {
            border: 1px solid #ced4da;
            border-radius: 24px;
            padding: 0.75rem 1.25rem;
            box-shadow: none;
            background-color: #ffffff !important;
            color: #000000 !important;
            flex-grow: 1;
            opacity: 1 !important; /* Ensure not transparent */
        }
        #chatInput.chat-input-field::placeholder { 
            color: #6c757d !important; 
            opacity: 1; 
        }
        #chatInput.chat-input-field:focus { 
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); 
            outline: none; 
            border-color: var(--accent-color);
            background-color: #ffffff !important;
            color: #000000 !important;
        }

        
        .btn-send {
            width: 45px; height: 45px;
            border-radius: 50%;
            background: var(--primary-gradient);
            color: white;
            border: none;
            display: flex; align-items: center; justify-content: center;
            transition: transform 0.2s;
        }
        .btn-send:hover { transform: scale(1.1); }
        .btn-send:active { transform: scale(0.95); }

        /* Avatar styles */
        .msg-avatar {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: #cbd5e1;
            font-size: 0.7rem;
            display: flex; align-items: center; justify-content: center;
            color: #475569;
            font-weight: bold;
            flex-shrink: 0;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'tasks';
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Navbar -->
            <nav class="top-navbar">
                <!-- Right Side (Title) -->
                <div>
                    <h4 class="mb-0">إدارة المهام</h4>
                    <small class="text-muted">متابعة وإدارة المهام اليومية للفريق</small>
                </div>

                <!-- Left Side (User & Notify) -->
                <div class="d-flex align-items-center gap-3">
                    <div class="dropdown">
                        <button class="btn btn-light rounded-circle position-relative" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge" style="display:none;">0</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 notification-list" style="width: 300px; max-height: 400px; overflow-y: auto;">
                            <!-- Loaded via JS -->
                        </ul>
                    </div>
                    
                    <!-- USER DROPDOWN -->
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-dark" data-bs-toggle="dropdown">
                            <div class="text-end">
                                <div class="fw-bold"><?php echo htmlspecialchars($username); ?></div>
                                <small class="text-muted"><?php echo translateRole($role); ?></small>
                            </div>
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                <?php echo strtoupper(substr($username,0,1)); ?>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><h6 class="dropdown-header">حسابي</h6></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i> الملف الشخصي</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> تسجيل خروج</a></li>
                        </ul>
                    </div>
                </div>
            </nav>

            <!-- Header Actions -->
            <div class="d-flex justify-content-between align-items-center mb-2 pt-1">
                <div class="text-end">
                    <h5 class="fw-bold mb-0">قائمة المهام</h5>
                </div>
                <div>
                    <?php if(in_array($role, ['admin', 'manager'])): ?>
                    <button class="btn btn-primary btn-sm px-4 py-2 rounded-pill shadow" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                        <i class="fas fa-plus me-1"></i> إضافة مهمة
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="row g-3 mb-4 text-end">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-clipboard-list"></i></div>
                        <div>
                            <h4 class="mb-0 fw-bold" id="statTotal">--</h4>
                            <small class="text-muted fw-bold">إجمالي المهام</small>
                        </div>
                    </div>
                </div>
                <!-- ... other stats ... -->
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle"></i></div>
                        <div>
                            <h4 class="mb-0 fw-bold" id="statDone">--</h4>
                            <small class="text-muted fw-bold">مكتملة</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-spinner"></i></div>
                        <div>
                            <h4 class="mb-0 fw-bold" id="statInProgress">--</h4>
                            <small class="text-muted fw-bold">جارية</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-secondary bg-opacity-10 text-secondary"><i class="fas fa-clock"></i></div>
                        <div>
                            <h4 class="mb-0 fw-bold" id="statTodo">--</h4>
                            <small class="text-muted fw-bold">قيد الانتظار</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar d-flex gap-3 align-items-center flex-wrap mb-4 bg-white p-3 rounded-4 shadow-sm border">
                <div class="flex-grow-1 position-relative">
                    <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" id="searchInput" class="form-control form-control-search ps-5 rounded-pill" placeholder="بحث في المهام...">
                </div>
                <div>
                     <select class="form-select rounded-pill" id="priorityFilter">
                        <option value="">كل الأولويات</option>
                        <option value="urgent">عاجل</option>
                        <option value="high">مرتفع</option>
                        <option value="medium">متوسط</option>
                        <option value="low">منخفض</option>
                    </select>
                </div>
                <div>
                     <select class="form-select rounded-pill" id="statusFilter">
                        <option value="">كل الحالات</option>
                        <option value="todo">قيد الانتظار</option>
                        <option value="in_progress">جاري العمل</option>
                        <option value="review">مراجعة</option>
                        <option value="done">مكتملة</option>
                    </select>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <small class="text-muted text-nowrap">النتائج:</small>
                    <select class="form-select form-select-sm rounded-pill" id="limitFilter" style="width: 80px;">
                        <option value="3" selected>3</option>
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>

            <!-- Tasks List -->
            <div id="tasksList">
                <!-- Loaded via JS -->
                 <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div id="paginationContainer" class="d-flex justify-content-center py-2"></div>

        </main>
    </div>

    <!-- Add Task Modal -->
    <div class="modal fade" id="addTaskModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
             <div class="modal-content">
                <div class="modal-header-premium">
                    <h5 class="modal-title fw-bold">إضافة مهمة جديدة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="addTaskForm">
                        <div class="mb-3">
                            <label class="form-label fw-bold">عنوان المهمة</label>
                            <input type="text" name="title" class="form-control form-control-lg" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">الوصف</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">الأولوية</label>
                                <select name="priority" class="form-select">
                                    <option value="low">منخفض</option>
                                    <option value="medium" selected>متوسط</option>
                                    <option value="high">مرتفع</option>
                                    <option value="urgent">عاجل</option>
                                </select>
                            </div>
                             <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">تاريخ الاستحقاق</label>
                                <input type="date" name="due_date" class="form-control">
                            </div>
                        </div>
                        <?php if(in_array($role, ['admin', 'manager'])): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">تعيين إلى</label>
                            <select name="assigned_to" id="assignedToSelect" class="form-select">
                                <option value="">اختيار موظف...</option>
                                <!-- Loaded via JS -->
                            </select>
                        </div>
                         <?php if($role === 'admin'): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">القسم</label>
                            <select name="department_id" id="departmentSelect" class="form-select">
                                <option value="">اختيار قسم...</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" onclick="submitTask()" class="btn btn-primary rounded-pill px-4">حفظ المهمة</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Premium Task Chat & Details Modal -->
    <div class="modal fade" id="taskChatModal" tabindex="-1" aria-hidden="true" data-bs-keyboard="false">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content h-100">
                <div class="modal-header-premium d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="modal-title fw-bold mb-1" id="chatTaskTitleHeader">تفاصيل المهمة</h5>
                        <p class="mb-0 small opacity-75">المحادثة والتفاصيل</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="row g-0 h-100">
                        
                        <!-- Details Side (Right) -->
                        <div class="col-lg-4 chat-sidebar-info order-lg-2">
                             <h5 class="fw-bold mb-3 text-primary" id="chatTaskTitle">--</h5>
                             
                             <div class="card border-0 shadow-sm mb-4">
                                 <div class="card-body bg-white rounded-3">
                                     <p class="text-muted mb-0" id="chatTaskDesc" style="white-space: pre-wrap;">--</p>
                                 </div>
                             </div>

                             <h6 class="fw-bold small text-uppercase text-muted mb-3">معلومات المهمة</h6>
                             
                             <ul class="list-unstyled d-flex flex-column gap-3">
                                 <li class="d-flex align-items-center justify-content-between">
                                     <span class="text-muted"><i class="fas fa-toggle-on me-2"></i> الحالة</span>
                                     <span id="chatTaskStatus" class="fw-bold"></span>
                                 </li>
                                  <li class="d-flex align-items-center justify-content-between">
                                     <span class="text-muted"><i class="fas fa-flag me-2"></i> الأولوية</span>
                                     <span id="chatTaskPriority" class="fw-bold"></span>
                                 </li>
                                 <li class="d-flex align-items-center justify-content-between">
                                     <span class="text-muted"><i class="fas fa-calendar me-2"></i> الاستحقاق</span>
                                     <span id="chatTaskDate" class="fw-bold"></span>
                                 </li>
                                 <li class="d-flex align-items-center justify-content-between">
                                     <span class="text-muted"><i class="fas fa-user me-2"></i> المسؤول</span>
                                     <span id="chatTaskAssignee" class="fw-bold text-primary"></span>
                                 </li>
                             </ul>
                             
                             <hr class="my-4 text-muted opacity-25">
                             
                             <div class="alert alert-info border-0 bg-primary bg-opacity-10 text-primary small">
                                 <i class="fas fa-info-circle me-1"></i>
                                 يمكنك استخدام هذه المحادثة للتواصل اللحظي مع المسؤولين عن هذه المهمة.
                             </div>
                        </div>

                        <!-- Chat Side (Left) -->
                        <div class="col-lg-8 chat-layout order-lg-1 border-end">
                            <div class="chat-area" id="chatMessagesBox">
                                <!-- Messages will render here -->
                            </div>
                            <div class="chat-input-wrapper">
                                <input type="text" id="chatInput" class="form-control chat-input-field flex-grow-1" 
                                       placeholder="اكتب رسالتك هنا..." onkeypress="handleChatEnter(event)" autocomplete="off">
                                <button class="btn-send shadow" onclick="sendChatMessage()">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Status Modal -->
     <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">تحديث الحالة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="editTaskId">
                    <select id="newStatus" class="form-select form-select-lg">
                        <option value="todo">قيد الانتظار</option>
                        <option value="in_progress">جاري العمل</option>
                        <option value="review">مراجعة</option>
                        <option value="done">مكتملة</option>
                    </select>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" onclick="updateTaskStatus()" class="btn btn-primary w-100 rounded-pill">حفظ التغيير</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script>
        let currentPage = 1;
        let limit = 3;
        const userRole = '<?php echo $role; ?>';
        const currentUserId = <?php echo $_SESSION['user_id']; ?>;

        // Custom Ringing Sound
        const ringSound = new Audio('https://assets.mixkit.co/active_storage/sfx/2354/2354-preview.m4a'); // Professional Notification sound
        
        document.addEventListener('DOMContentLoaded', function() {
            loadTasks(1);
            if(userRole !== 'employee') loadAssignableUsers();
            if(userRole === 'admin') loadDepartments();

            // Bind filters
            document.getElementById('searchInput').addEventListener('keyup', () => loadTasks(1));
            document.getElementById('statusFilter').addEventListener('change', () => loadTasks(1));
            document.getElementById('priorityFilter').addEventListener('change', () => loadTasks(1));
            document.getElementById('limitFilter').addEventListener('change', function() {
                limit = this.value;
                loadTasks(1);
            });

            // Setup Sound Listener for Tasks (Polling separately or hook into notifications)
            setInterval(checkNewTaskUpdates, 10000); // Check every 10s for new tasks
        });

        // --- Task CRUD & Display ---
        function loadTasks(page) {
            currentPage = page;
            let url = `../backend/api/tasks.php?page=${page}&limit=${limit}`;
            
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;
            const priority = document.getElementById('priorityFilter').value;

            if(search) url += `&search=${search}`;
            if(status) url += `&status=${status}`;
            if(priority) url += `&priority=${priority}`;

            fetch(url)
            .then(res => res.json())
            .then(response => {
                if(response.error) { alert(response.error); return; }
                renderStats(response.stats);
                renderTasks(response.data);
                renderPagination(response.pagination);
            })
            .catch(err => {
                console.error(err);
                document.getElementById('tasksList').innerHTML = '<div class="text-center text-danger py-5">حدث خطأ أثناء تحميل المهام</div>';
            });
        }

        function renderStats(stats) {
            if(!stats) return;
            document.getElementById('statTotal').innerText = stats.total || 0;
            document.getElementById('statDone').innerText = stats.done || 0;
            document.getElementById('statInProgress').innerText = stats.in_progress || 0;
            document.getElementById('statTodo').innerText = stats.todo || 0;
        }

        function renderTasks(tasks) {
            const container = document.getElementById('tasksList');
            container.innerHTML = '';

            if(tasks.length === 0) {
                 container.innerHTML = '<div class="text-center py-5 text-muted opacity-50"><i class="fas fa-clipboard-list fa-3x mb-3 d-block"></i>لا توجد مهام مطابقة</div>';
                 return;
            }

            tasks.forEach(task => {
                const priorityClass = `priority-${task.priority}`; 
                const statusClass = `status-${task.status}`; 
                
                let actions = '';
                if(userRole !== 'employee') { 
                     actions += `<button class="btn btn-light text-danger rounded-circle shadow-sm" style="width:32px;height:32px;padding:0" onclick="deleteTask(${task.id})"><i class="fas fa-trash small"></i></button>`;
                }
                
                const html = `
                <div class="task-card ${priorityClass}">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <h6 class="fw-bold mb-0" style="font-size:1rem">${task.title}</h6>
                             <div class="d-flex align-items-center gap-2 text-muted small" style="font-size:0.8rem; font-weight: 600;">
                                <i class="fas fa-clock"></i> <span style="color: #1e293b;">${task.due_date ? formatDateTime(task.due_date) : 'بلا تاريخ'}</span>
                             </div>
                        </div>
                        <span class="status-badge ${statusClass}">${translateStatus(task.status)}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-end mt-1">
                         <div class="d-flex gap-3 text-secondary small">
                            <span title="الموظف المسؤول"><i class="fas fa-user-circle me-1"></i> ${task.assigned_to_name || 'غير معين'}</span>
                            ${userRole === 'admin' ? `<span title="القسم"><i class="fas fa-building me-1"></i> ${task.department_name || '--'}</span>` : ''}
                        </div>
                        
                        <div class="d-flex gap-2">
                             <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="openStatusModal(${task.id}, '${task.status}')">
                                <i class="fas fa-sync-alt me-1"></i> الحالة
                            </button>
                            <button class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" onclick='openTaskChat(${JSON.stringify(task)})'>
                                <i class="fas fa-comments me-1"></i> التفاصيل
                            </button>
                            ${actions}
                        </div>
                    </div>
                </div>`;
                container.innerHTML += html;
            });
        }

        // --- Chat Logic ---
        let currentChatTaskId = 0;
        let chatPollInterval = null;
        let renderedMessageIds = new Set();

        function openTaskChat(task) {
            currentChatTaskId = task.id;
            renderedMessageIds.clear();
            document.getElementById('chatMessagesBox').innerHTML = '';
            // Header: Show Title in the main purple header
            document.getElementById('chatTaskTitleHeader').innerText = task.title;

            // Info Sidebar
            document.getElementById('chatTaskTitle').innerText = task.title;
            
            // Description handling
            const desc = task.description && task.description.trim() !== '' ? task.description : 'لا يوجد وصف لهذه المهمة.';
            document.getElementById('chatTaskDesc').innerText = desc;
            
            document.getElementById('chatTaskStatus').innerText = translateStatus(task.status);
            document.getElementById('chatTaskPriority').innerText = translatePriority(task.priority);
            document.getElementById('chatTaskDate').innerText = task.due_date ? formatDateTime(task.due_date) : '--';
            document.getElementById('chatTaskAssignee').innerText = task.assigned_to_name || 'غير معين';

            // Show Modal
            new bootstrap.Modal(document.getElementById('taskChatModal')).show();

            // Load & Poll
            loadChatMessages(true);
            if (chatPollInterval) clearInterval(chatPollInterval);
            chatPollInterval = setInterval(() => loadChatMessages(false), 3000); // 3s fast poll
        }

        // Stop polling on close using jQuery/Bootstrap event
        const taskChatModalEl = document.getElementById('taskChatModal');
        taskChatModalEl.addEventListener('hidden.bs.modal', event => {
             clearInterval(chatPollInterval);
             currentChatTaskId = 0;
        });

        function loadChatMessages(scrollToBottom = false) {
            if(!currentChatTaskId) return;
            fetch(`../backend/api/task_chat.php?action=get_messages&task_id=${currentChatTaskId}`)
            .then(res => res.json())
            .then(data => {
                const box = document.getElementById('chatMessagesBox');
                if(!data.messages) return;

                const wasAtBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 100;
                let newMessagesAdded = false;

                data.messages.forEach(msg => {
                    if (!renderedMessageIds.has(msg.id)) {
                        // Remove placeholder or temporary optimistic message if needed
                        // For simplicity, we just check if it's the first real message
                        if (renderedMessageIds.size === 0) box.innerHTML = '';

                        const isMine = msg.user_id == currentUserId;
                        const cls = isMine ? 'message-mine' : 'message-other';
                        const time = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                        
                        box.innerHTML += `
                            <div class="d-flex ${isMine ? 'justify-content-end' : 'justify-content-start'} w-100 msg-item" data-id="${msg.id}">
                                <div class="message-bubble ${cls}">
                                    ${!isMine ? `<div class="fw-bold text-primary small mb-1">${msg.username}</div>` : ''}
                                    <div>${msg.message}</div>
                                    <div class="message-meta">
                                        <span>${time}</span>
                                        ${isMine ? '<i class="fas fa-check-double text-primary small"></i>' : ''}
                                    </div>
                                </div>
                            </div>
                        `;
                        renderedMessageIds.add(msg.id);
                        newMessagesAdded = true;
                    }
                });

                if(data.messages.length === 0 && renderedMessageIds.size === 0) {
                    box.innerHTML = '<div class="text-center text-muted mt-5 opacity-50"><i class="far fa-comments fa-3x mb-3"></i><p>لا توجد رسائل بعد.. ابدأ المحادثة!</p></div>';
                }

                if(newMessagesAdded && (scrollToBottom || wasAtBottom)) {
                    box.scrollTop = box.scrollHeight;
                }
            });
        }

        function sendChatMessage() {
            const input = document.getElementById('chatInput');
            const msg = input.value.trim();
            if(!msg || !currentChatTaskId) return;

            // Optimistic UI Update (Instant Show)
            const box = document.getElementById('chatMessagesBox');
            if(box.innerHTML.includes('لا توجد رسائل')) box.innerHTML = ''; // Clear placeholder

            const tempTime = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            const tempHtml = `
                 <div class="d-flex justify-content-end w-100">
                    <div class="message-bubble message-mine" style="opacity: 0.7">
                        <div>${msg}</div>
                        <div class="message-meta">
                            <span>${tempTime}</span>
                            <i class="fas fa-clock text-muted small"></i>
                        </div>
                    </div>
                </div>
            `;
            box.innerHTML += tempHtml;
            box.scrollTop = box.scrollHeight;
            
            input.value = ''; // Clear Input

            // Send to Server
            fetch('../backend/api/task_chat.php?action=send_message&task_id=' + currentChatTaskId, {
                method: 'POST',
                body: JSON.stringify({message: msg})
            })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    loadChatMessages(true); // Refresh to get real ID/Status and fix opacity
                } else {
                    alert('فشل الإرسال: ' + res.error);
                }
            });
        }

        function handleChatEnter(e) {
            if(e.key === 'Enter') sendChatMessage();
        }

        // --- Notification Sound Logic ---
        let lastTaskCount = 0;
        function checkNewTaskUpdates() {
             // Polling for total tasks count or specific unread tasks
             // Ideally API should return "new_tasks_since_timestamp"
             // Using statistic diff as a simple trigger
             fetch('../backend/api/tasks.php?limit=1')
             .then(r => r.json())
             .then(d => {
                 if(d.stats && d.stats.total > lastTaskCount && lastTaskCount !== 0) {
                     // Play Ringing Sound
                     ringSound.play().catch(e => console.log('Sound blocked', e));
                     
                     // Show Toast or Update UI
                     loadTasks(currentPage); 
                 }
                 if(d.stats) lastTaskCount = d.stats.total;
             });
        }

        // --- Helpers ---
        function submitTask() {
            const form = document.getElementById('addTaskForm');
            const data = new FormData(form);
            
            // Get the due_date and append current time from client device
            const dueDateInput = form.querySelector('[name="due_date"]');
            if (dueDateInput && dueDateInput.value) {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                const dateWithTime = `${dueDateInput.value} ${hours}:${minutes}:${seconds}`;
                
                console.log('Original date:', dueDateInput.value);
                console.log('Current time:', `${hours}:${minutes}:${seconds}`);
                console.log('Final datetime:', dateWithTime);
                
                data.set('due_date', dateWithTime);
            }
            
            fetch('../backend/api/tasks.php', { method: 'POST', body: data })
            .then(res => res.json())
            .then(response => {
                if(response.success) {
                    bootstrap.Modal.getInstance(document.getElementById('addTaskModal')).hide();
                    form.reset();
                    loadTasks(1);
                    ringSound.play(); // Play sound on success too
                } else {
                    alert('Error: ' + response.error);
                }
            });
        }

        function deleteTask(id) {
            if(!confirm('حذف؟')) return;
            fetch('../backend/api/tasks.php', {
                method: 'DELETE',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            }).then(r=>r.json()).then(d=>{ if(d.success) loadTasks(1); });
        }
        function openStatusModal(id, s) {
            document.getElementById('editTaskId').value = id;
            document.getElementById('newStatus').value = s;
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }
        function updateTaskStatus() {
            const id = document.getElementById('editTaskId').value;
            const stat = document.getElementById('newStatus').value;
            fetch('../backend/api/tasks.php', {
                 method: 'PUT',
                 headers: {'Content-Type': 'application/json'},
                 body: JSON.stringify({id: id, status: stat})
            }).then(r=>r.json()).then(d=>{
                 if(d.success) {
                     bootstrap.Modal.getInstance(document.getElementById('statusModal')).hide();
                     loadTasks(currentPage);
                 }
            });
        }

        // --- Translation Helpers ---
        function translateStatus(s) { const m = {'todo':'قيد الانتظار','in_progress':'جاري العمل','review':'مراجعة','done':'مكتملة'}; return m[s]||s; }
        function translatePriority(p) { const m = {'low':'منخفض','medium':'متوسط','high':'مرتفع','urgent':'عاجل'}; return m[p]||p; }
        function translateRole(r){ const m = {'admin':'مدير عام','manager':'مدير قسم','employee':'موظف'}; return m[r]||r; }
        
        function formatDateTime(dateStr) {
            if (!dateStr) return '';
            
            // Parse as local time by replacing space with 'T' for ISO format
            // This prevents JavaScript from treating it as UTC
            const localDateStr = dateStr.replace(' ', 'T');
            const date = new Date(localDateStr);
            
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            
            console.log('Formatting:', dateStr, '→', `${year}/${month}/${day} - ${hours}:${minutes}`);
            
            return `${year}/${month}/${day} - ${hours}:${minutes}`;
        }
        
        function loadAssignableUsers() {
            fetch('../backend/api/users.php?limit=100').then(r=>r.json()).then(d=>{
                const s = document.getElementById('assignedToSelect');
                 s.innerHTML = '<option value="">اختيار موظف...</option>';
                 d.data.forEach(u=> s.innerHTML +=`<option value="${u.id}">${u.username}</option>`);
            });
        }
        function loadDepartments() {
            fetch('../backend/api/departments.php').then(r=>r.json()).then(d=>{
                 const s = document.getElementById('departmentSelect');
                 d.forEach(dep=> s.innerHTML += `<option value="${dep.id}">${dep.name}</option>`);
            });
        }
        
        function renderPagination(meta) {
            let container = document.getElementById('paginationContainer');
            if (meta.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '<nav><ul class="pagination pagination-sm shadow-sm p-2 bg-white rounded-pill">';
            
            // Previous
            html += `<li class="page-item ${meta.current_page == 1 ? 'disabled' : ''}">
                        <button class="page-link rounded-circle mx-1 border-0" onclick="loadTasks(${meta.current_page - 1})"><i class="fas fa-chevron-right"></i></button>
                     </li>`;
            
            for (let i = 1; i <= meta.total_pages; i++) {
                html += `<li class="page-item ${i == meta.current_page ? 'active' : ''}">
                            <button class="page-link rounded-circle mx-1 border-0 ${i == meta.current_page ? 'shadow-sm' : ''}" onclick="loadTasks(${i})">${i}</button>
                         </li>`;
            }

            // Next
            html += `<li class="page-item ${meta.current_page == meta.total_pages ? 'disabled' : ''}">
                        <button class="page-link rounded-circle mx-1 border-0" onclick="loadTasks(${meta.current_page + 1})"><i class="fas fa-chevron-left"></i></button>
                     </li>`;

            html += '</ul></nav>';
            container.innerHTML = html;
        }
    </script>
</body>
</html>
