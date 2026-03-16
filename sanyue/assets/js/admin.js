/**
 * 后端管理系统 - 局部加载脚本
 */

// 侧边栏状态监听（不依赖jQuery，立即执行）
(function() {
    'use strict';

    var pageContainer = document.getElementById('page-container');
    if (!pageContainer) return;

    // 监听侧边栏切换，保存状态到 localStorage
    var observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.attributeName === 'class') {
                if (pageContainer.classList.contains('sidebar-mini')) {
                    localStorage.setItem('oneuiSidebarMini', 'on');
                } else {
                    localStorage.setItem('oneuiSidebarMini', 'off');
                }
            }
        });
    });

    observer.observe(pageContainer, { attributes: true });
})();

// jQuery 相关功能（等待 jQuery 加载）
document.addEventListener('DOMContentLoaded', function() {
    if (typeof jQuery === 'undefined') return;

    (function($) {
        'use strict';

        // 菜单点击事件 - 局部加载
        $(document).on('click', '.menu-link', function(e) {
            e.preventDefault();
            
            var url = $(this).attr('href');
            var $link = $(this);
            
            // 如果是外部链接或锚点，直接跳转
            if (url.indexOf('http') === 0 || url.indexOf('#') === 0) {
                window.location.href = url;
                return;
            }
            
            // 添加 AJAX 参数
            url += (url.indexOf('?') > -1 ? '&' : '?') + 'ajax=1';
            
            // 加载内容
            loadContent(url, $link);
        });

        // 加载内容函数
        function loadContent(url, $link) {
            $.ajax({
                url: url,
                method: 'GET',
                beforeSend: function() {
                    // 显示加载状态
                    $('#content-area').html('<div class="text-center py-5"><i class="fa fa-spinner fa-spin fa-3x text-primary"></i><p class="mt-3">加载中...</p></div>');
                    
                    // 更新菜单激活状态
                    if ($link) {
                        $('.nav-main-link').removeClass('active');
                        $link.addClass('active');
                    }
                },
                success: function(response) {
                    // 插入内容
                    $('#content-area').html(response);
                    
                    // 更新浏览器地址栏（不刷新页面）
                    if (history.pushState) {
                        history.pushState(null, null, url.replace('&ajax=1', '').replace('?ajax=1', ''));
                    }
                },
                error: function() {
                    $('#content-area').html(
                        '<div class="alert alert-danger">' +
                        '<i class="fa fa-exclamation-triangle me-2"></i>' +
                        '加载失败，请重试' +
                        '</div>'
                    );
                }
            });
        }

        // 浏览器前进后退按钮支持
        window.addEventListener('popstate', function() {
            location.reload();
        });

        // 表单提交防抖处理
        $(document).on('submit', 'form', function(e) {
            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"], input[type="submit"]');
            
            // 如果按钮已禁用，阻止提交
            if ($submitBtn.prop('disabled')) {
                e.preventDefault();
                return false;
            }
            
            // 禁用提交按钮
            $submitBtn.prop('disabled', true);
            
            // 保存原始文本
            var originalText = $submitBtn.html();
            
            // 改变按钮状态
            $submitBtn.html('<i class="fa fa-spinner fa-spin me-1"></i>处理中...');
            
            // 如果是 AJAX 表单，不阻止默认行为
            if ($form.hasClass('ajax-form')) {
                return true;
            }
            
            // 3秒后恢复按钮（防止卡死）
            setTimeout(function() {
                $submitBtn.prop('disabled', false);
                $submitBtn.html(originalText);
            }, 3000);
        });

        // 按钮点击防抖
        $(document).on('click', '.btn-submit', function(e) {
            var $btn = $(this);
            
            // 如果按钮已禁用，阻止点击
            if ($btn.prop('disabled')) {
                e.preventDefault();
                return false;
            }
            
            // 禁用按钮
            $btn.prop('disabled', true);
            
            // 保存原始文本
            var originalText = $btn.html();
            
            // 改变按钮状态
            $btn.html('<i class="fa fa-spinner fa-spin me-1"></i>处理中...');
            
            // 2秒后恢复按钮
            setTimeout(function() {
                $btn.prop('disabled', false);
                $btn.html(originalText);
            }, 2000);
        });

    })(jQuery);
});
