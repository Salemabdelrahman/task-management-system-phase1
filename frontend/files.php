<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();

$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Fetch Departments for Filter (Server-Side)
$deptStmt = $pdo->query("SELECT id, name FROM departments ORDER BY id ASC");
$allDepartments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مكتبة الملفات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Special styles for the Files Page Design */
        .file-stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            border: 1px solid #f0f0f0;
        }
        .file-stat-icon {
            width: 50px; height: 50px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
        }
        .bg-blue-light { background-color: #e3f2fd; color: #1976d2; }
        .bg-green-light { background-color: #e8f5e9; color: #2e7d32; }
        .bg-orange-light { background-color: #fff3e0; color: #ef6c00; }
        
        .filter-bar {
            background: white;
            padding: 1rem;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            border: 1px solid #f0f0f0;
            margin-bottom: 2rem;
        }
        
        .file-card {
            background: white;
            border-radius: 12px;
            border: 1px solid #eee;
            padding: 1.25rem;
            transition: all 0.3s ease;
        }
        .file-card:hover {
            border-color: #dbeafe; /* Subtle blue border */
        }
        .file-icon-square {
            width: 45px; height: 45px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
        }
        .file-action-btn {
            border-radius: 8px;
            padding: 8px 0;
            font-weight: 500;
        }
        .btn-download {
            background-color: #f8fbff;
            color: #2196f3;
            border: 1px solid #bbdefb;
            flex-grow: 1;
        }
        .btn-download:hover { background-color: #e3f2fd; color: #1565c0; }
        
        .btn-delete {
            width: 40px;
            background-color: #fff5f5;
            color: #f44336;
            border: 1px solid #ffcdd2;
            margin-right: 10px;
        }
        .btn-delete:hover { background-color: #ffebee; color: #d32f2f; }

        .form-control-search {
            background-color: #f9fafb;
            border: 1px solid #eee;
            padding: 0.6rem 1rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'files';
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Navbar -->
            <nav class="top-navbar">
                <!-- Right Side (Title) -->
                <div>
                    <h4 class="mb-0">مكتبة الملفات</h4>
                    <small class="text-muted">إدارة جميع الملفات المرفوعة</small>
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
            <div class="d-flex justify-content-between align-items-center mb-4 pt-2">
                <div class="d-flex align-items-center gap-3">
                     <button class="btn btn-primary px-4 py-2" data-bs-toggle="modal" data-bs-target="#uploadModal">
                        <i class="fas fa-upload me-2"></i> رفع ملف جديد
                    </button>
                </div>
                
                <div class="text-end">
                    <h5 class="fw-bold mb-0">قائمة الملفات</h5>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="file-stat-card">
                        <div class="text-end">
                            <small class="text-muted d-block mb-1">ملفات اليوم</small>
                            <h3 class="mb-0">0</h3>
                        </div>
                        <div class="file-stat-icon bg-orange-light">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="file-stat-card">
                        <div class="text-end">
                            <small class="text-muted d-block mb-1">الحجم الإجمالي</small>
                            <h3 class="mb-0" dir="ltr">3 MB</h3>
                        </div>
                        <div class="file-stat-icon bg-green-light">
                            <i class="fas fa-hdd"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="file-stat-card">
                        <div class="text-end">
                            <small class="text-muted d-block mb-1">إجمالي الملفات</small>
                            <h3 class="mb-0" id="totalFilesDisplay">-</h3>
                        </div>
                        <div class="file-stat-icon bg-blue-light">
                            <i class="fas fa-file"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar d-flex gap-3 align-items-center flex-wrap">
                <div class="flex-grow-1 position-relative">
                    <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" id="searchInput" class="form-control form-control-search ps-5" placeholder="البحث عن ملف...">
                </div>
                <!-- Dept Filter (Server-Side Rendered) -->
                <?php 
                $isAdmin = ($role === 'admin' || ($_SESSION['department_id'] ?? 0) == 1);
                $displayStyle = $isAdmin ? 'block' : 'none';
                ?>
                <div style="min-width: 150px; display: <?php echo $displayStyle; ?>;" id="deptFilterContainer">
                    <select class="form-select form-control-search" id="deptFilter" onchange="loadFiles(1)">
                        <option value="">جميع الأقسام</option>
                        <?php foreach($allDepartments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="min-width: 150px;">
                    <select class="form-select form-control-search">
                        <option value="">جميع الأنواع</option>
                        <option value="PDF">PDF</option>
                        <option value="Word">Word</option>
                        <option value="Excel">Excel</option>
                        <option value="Image">صور</option>
                    </select>
                </div>
                <button class="btn btn-outline-secondary px-4" onclick="document.getElementById('searchInput').value=''">
                    <i class="fas fa-times me-2"></i> مسح
                </button>
            </div>

            <!-- Files Grid -->
            <div class="row g-4" id="filesGrid">
                <!-- Loaded via JS -->
            </div>
            
            <!-- Pagination Container -->
            <div id="paginationContainer" class="col-12 d-flex justify-content-center py-4"></div>
        </main>
    </div>

    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">رفع ملف جديد</h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="uploadForm">
                        <div class="mb-3">
                            <label class="form-label">اسم الملف</label>
                            <input type="text" id="fileName" class="form-control" placeholder="أدخل اسم الملف" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">اختر الملف</label>
                            <input type="file" id="fileInput" class="form-control" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" onclick="uploadFile()" class="btn btn-primary">رفع</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentPage = 1;
        const limit = 10; // Increased limit to show more files 

        document.addEventListener('DOMContentLoaded', function() {
            loadFiles(currentPage);

            document.getElementById('searchInput').addEventListener('keyup', function(e) {
                const term = e.target.value.toLowerCase();
                 document.querySelectorAll('.file-card').forEach(card => {
                    const name = card.querySelector('h6').textContent.toLowerCase();
                    const parent = card.closest('.col-12');
                    if(name.includes(term)) parent.style.display = 'block';
                    else parent.style.display = 'none';
                });
            });
        });

        function uploadFile() {
            const nameInput = document.getElementById('fileName');
            const fileInput = document.getElementById('fileInput');
            
            if(!nameInput.value || !fileInput.files[0]) {
                alert('يرجى إدخال اسم الملف واختيار ملف.');
                return;
            }

            const formData = new FormData();
            formData.append('name', nameInput.value);
            formData.append('file', fileInput.files[0]);

            // Disable button
            const btn = document.querySelector('#uploadModal .btn-primary');
            const originalText = btn.innerText;
            btn.innerText = 'جاري الرفع...';
            btn.disabled = true;

            fetch('../backend/api/upload_file.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    // Close modal
                    const modalEl = document.getElementById('uploadModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    modal.hide();
                    
                    // Reset form
                    document.getElementById('uploadForm').reset();
                    
                    // Reload grid
                    loadFiles(1);
                } else {
                    alert('فشل الرفع: ' + (data.error || 'خطأ غير معروف'));
                }
            })
            .catch(err => alert('حدث خطأ في الاتصال'))
            .finally(() => {
                btn.innerText = originalText;
                btn.disabled = false;
            });
        }
        
        function loadFiles(page) {
            currentPage = page;
            const grid = document.getElementById('filesGrid');
            const deptVal = document.getElementById('deptFilter').value;
            
            grid.innerHTML = '<div class="col-12 text-center py-5"><div class="spinner-border text-primary"></div></div>';

            fetch(`../backend/api/files.php?page=${page}&limit=${limit}&dept_filter=${deptVal}`)
                .then(response => response.json())
                .then(response => {
                    const data = response.data;
                    const meta = response.pagination;
                    
                    // Show Filter for Admin
                    if (response.is_admin) {
                        document.getElementById('deptFilterContainer').style.display = 'block';
                    }

                    grid.innerHTML = '';
                    if(document.getElementById('totalFilesDisplay')) {
                         document.getElementById('totalFilesDisplay').textContent = meta.total_items;
                    }

                    if (data.length === 0) {
                        grid.innerHTML = '<div class="col-12 text-center py-5"><p class="text-muted">لا توجد ملفات.</p></div>';
                        renderPagination(meta);
                        return;
                    }

                    data.forEach((file) => {
                        let iconClass = 'fa-file';
                        let bgClass = 'bg-blue-light';
                        let textClass = 'text-primary';

                        if(file.type.includes('PDF')) { iconClass = 'fa-file-pdf'; bgClass = 'bg-danger bg-opacity-10'; textClass = 'text-danger'; }
                        if(file.type.includes('Excel')) { iconClass = 'fa-file-excel'; bgClass = 'bg-success bg-opacity-10'; textClass = 'text-success'; }
                        if(file.type.includes('Image')) { iconClass = 'fa-image'; bgClass = 'bg-green-light'; textClass = 'text-success'; }
                        if(file.type.includes('Word')) { iconClass = 'fa-file-word'; bgClass = 'bg-primary bg-opacity-10'; textClass = 'text-primary'; }

                        let deptBadge = '';
                        if (file.dept_name) {
                            deptBadge = `<span class="badge bg-info text-dark ms-2 mb-2 d-inline-block">${file.dept_name}</span>`;
                        }

                        const html = `
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="file-card h-100 position-relative">
                                    <div class="d-flex justify-content-between mb-2">
                                        <div class="text-start overflow-hidden pe-2 w-100">
                                            ${deptBadge}
                                            <h6 class="mb-1 text-truncate" title="${file.name}" dir="ltr" style="text-align: right;">${file.name}</h6>
                                            <p class="mb-0 text-muted small" dir="ltr" style="text-align: right;">${file.size}</p>
                                        </div>
                                        <div class="file-icon-square ${bgClass} ${textClass} flex-shrink-0">
                                            <i class="fas ${iconClass}"></i>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
                                        <small class="text-muted" dir="ltr">${new Date(file.upload_date).toISOString().split('T')[0]}</small>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="text-end lh-1">
                                                <small class="text-dark fw-semibold d-block">${file.uploader_name || 'Admin'}</small>
                                            </div>
                                            <div class="bg-secondary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width:24px;height:24px;font-size:10px;">
                                                <i class="fas fa-user text-secondary"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex">
                                        <button onclick="deleteFile(${file.id})" class="btn btn-delete d-flex align-items-center justify-content-center">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        <a href="../backend/download.php?id=${file.id}" target="_blank" class="btn btn-download file-action-btn d-flex align-items-center justify-content-center gap-2 text-decoration-none">
                                            تحميل <i class="fas fa-download"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        `;
                        grid.innerHTML += html;
                    });

                    renderPagination(meta);
                })
                .catch(e => console.error(e));
        }

        function renderPagination(meta) {
            let container = document.getElementById('paginationContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'paginationContainer';
                container.className = 'col-12 d-flex justify-content-center py-4';
                document.getElementById('filesGrid').after(container);
            }

            if (meta.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '<nav><ul class="pagination">';
            
            html += `<li class="page-item ${meta.current_page == 1 ? 'disabled' : ''}">
                        <button class="page-link" onclick="loadFiles(${meta.current_page - 1})">السابق</button>
                     </li>`;
            
            for (let i = 1; i <= meta.total_pages; i++) {
                html += `<li class="page-item ${i == meta.current_page ? 'active' : ''}">
                            <button class="page-link" onclick="loadFiles(${i})">${i}</button>
                         </li>`;
            }

            html += `<li class="page-item ${meta.current_page == meta.total_pages ? 'disabled' : ''}">
                        <button class="page-link" onclick="loadFiles(${meta.current_page + 1})">التالي</button>
                     </li>`;

            html += '</ul></nav>';
            container.innerHTML = html;
        }

        function deleteFile(id) {
            if(!confirm('هل أنت متأكد من حذف هذا الملف؟')) return;

            fetch('../backend/api/delete_file.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    loadFiles(currentPage); 
                } else {
                    alert('حدث خطأ أثناء الحذف');
                }
            });
        }
    </script>
</body>
</html>
