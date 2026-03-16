<!-- Header -->
<header id="page-header">
    <div class="content-header">
        <!-- Left Section -->
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-alt-secondary me-2 d-lg-none" data-toggle="layout" data-action="sidebar_toggle">
                <i class="fa fa-fw fa-bars"></i>
            </button>
            <button type="button" class="btn btn-sm btn-alt-secondary me-2 d-none d-lg-inline-block" data-toggle="layout" data-action="sidebar_mini_toggle">
                <i class="fa fa-fw fa-ellipsis-v"></i>
            </button>
        </div>

        <!-- Right Section -->
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-alt-secondary me-2" data-toggle="layout" data-action="dark_mode_toggle">
                <i class="fa fa-fw fa-moon"></i>
            </button>

            <!-- User Dropdown -->
            <div class="dropdown d-inline-block ms-2">
                <button type="button" class="btn btn-sm btn-alt-secondary d-flex align-items-center" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <img class="rounded-circle" src="<?php echo $_SESSION['admin_avatar'] ?? '/sanyue/assets/media/avatars/avatar10.jpg'; ?>" alt="" style="width: 21px;">
                    <span class="d-none d-sm-inline-block ms-2"><?php echo $_SESSION['admin_name'] ?? '管理员'; ?></span>
                    <i class="fa fa-fw fa-angle-down d-none d-sm-inline-block opacity-50 ms-1 mt-1"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-md dropdown-menu-end p-0 border-0" aria-labelledby="page-header-user-dropdown">
                    <div class="p-3 text-center bg-body-light border-bottom rounded-top">
                        <img class="img-avatar img-avatar48 img-avatar-thumb" src="<?php echo $_SESSION['admin_avatar'] ?? '/sanyue/assets/media/avatars/avatar10.jpg'; ?>" alt="">
                        <p class="mt-2 mb-0 fw-medium"><?php echo $_SESSION['admin_name'] ?? '管理员'; ?></p>
                        <p class="mb-0 text-muted fs-sm fw-medium">管理员</p>
                    </div>
                    <div class="p-2">
                        <a class="dropdown-item d-flex align-items-center justify-content-between" href="/sanyue/profile.php">
                            <span class="fs-sm fw-medium">个人资料</span>
                        </a>
                    </div>
                    <div role="separator" class="dropdown-divider m-0"></div>
                    <div class="p-2">
                        <a class="dropdown-item d-flex align-items-center justify-content-between" href="#" onclick="doLogout(); return false;">
                            <span class="fs-sm fw-medium">退出登录</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<!-- END Header -->

<script>
function doLogout() {
    fetch('/sanyue/api/auth.php?a=logout')
        .then(function() { window.location.href = '/sanyue/login.php'; })
        .catch(function() { window.location.href = '/sanyue/login.php'; });
}
</script>
