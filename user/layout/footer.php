        </main>
        <!-- END Main Container -->

        <!-- Footer -->
        <footer id="page-footer" class="bg-body-light">
            <div class="content py-3">
                <div class="row fs-sm">
                    <div class="col-sm-6 order-sm-2 py-1 text-center text-sm-end">
                        Powered by <a class="fw-semibold" href="javascript:void(0)"><?php echo Settings::get('site_name', '用户中心'); ?></a>
                    </div>
                    <div class="col-sm-6 order-sm-1 py-1 text-center text-sm-start">
                        <span class="text-muted"><?php echo Settings::get('site_copyright', ''); ?></span>
                    </div>
                </div>
            </div>
        </footer>
        <!-- END Footer -->
    </div>
    <!-- END Page Container -->

    <script src="/sanyue/assets/js/oneui.app.min.js"></script>
    <script>
    async function logout() {
        try {
            const res = await fetch('/user/api/auth.php?a=logout');
            const data = await res.json();
            window.location.href = '/user/login.php';
        } catch (e) {
            window.location.href = '/user/login.php';
        }
    }
    </script>
