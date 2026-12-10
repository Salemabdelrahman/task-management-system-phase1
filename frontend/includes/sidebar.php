<aside class="sidebar">
    <div class="sidebar-header">
        <div class="d-flex align-items-center gap-3">
            <div class="logo-box">
                <i class="fas fa-layer-group fa-lg"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0" style="color: #f8fafc; letter-spacing: -0.5px;">إدارة المهام</h5>
                <small class="text-white-50" style="font-size: 0.7rem;">النظام الإداري المتكامل</small>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-menu">
        <div class="menu-label px-3 mb-2 mt-2 text-uppercase text-white-50 fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">القائمة الرئيسية</div>
        
        <?php if(in_array($role, ['admin', 'manager'])): ?>
        <a href="dashboard.php" class="nav-link <?= (isset($currentPage) && $currentPage == 'dashboard') ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i> <span>لوحة التحكم</span>
        </a>
        <?php endif; ?>
        
        <a href="tasks.php" class="nav-link <?= (isset($currentPage) && $currentPage == 'tasks') ? 'active' : '' ?>">
            <i class="fas fa-check-double"></i> <span>إدارة المهام</span>
        </a>
        
        <a href="chat.php" class="nav-link <?= (isset($currentPage) && $currentPage == 'chat') ? 'active' : '' ?>">
            <i class="fas fa-comment-dots"></i> <span>الدردشة</span>
        </a>
        
        <?php if($role === 'admin' || $role === 'manager' || true): // Keeping File Library for all as previously seen ?>
        <a href="files.php" class="nav-link <?= (isset($currentPage) && $currentPage == 'files') ? 'active' : '' ?>">
            <i class="fas fa-folder-open"></i> <span>مكتبة الملفات</span>
        </a>
        <?php endif; ?>

        <?php if($role === 'admin'): ?>
        <div class="menu-label px-3 mb-2 mt-4 text-uppercase text-white-50 fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">الإدارة والنظام</div>
        <a href="departments.php" class="nav-link <?= (isset($currentPage) && $currentPage == 'departments') ? 'active' : '' ?>">
            <i class="fas fa-building"></i> <span>إدارة الأقسام</span>
        </a>
        <a href="users.php" class="nav-link <?= (isset($currentPage) && $currentPage == 'users') ? 'active' : '' ?>">
            <i class="fas fa-user-friends"></i> <span>الموظفين</span>
        </a>
        <?php elseif($role === 'manager'): ?>
        <div class="menu-label px-3 mb-2 mt-4 text-uppercase text-white-50 fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">إدارة القسم</div>
        <a href="users.php" class="nav-link <?= (isset($currentPage) && $currentPage == 'users') ? 'active' : '' ?>">
            <i class="fas fa-users-cog"></i> <span>موظفي القسم</span>
        </a>
        <?php endif; ?>
    </nav>
    
    <div class="mt-auto">
        <div class="user-role-card p-3 rounded-4 border-0" style="background: rgba(255, 255, 255, 0.05);">
            <div class="d-flex align-items-center gap-2">
                <div class="role-badge bg-primary bg-opacity-20 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                    <i class="fas fa-shield-alt" style="font-size: 0.8rem;"></i>
                </div>
                <div>
                    <small class="text-white-50 d-block" style="font-size: 0.7rem; line-height: 1;">مستوى الصلاحية:</small>
                    <strong class="text-white" style="font-size: 0.85rem;"><?php echo translateRole($role); ?></strong>
                </div>
            </div>
        </div>
    </div>
</aside>
