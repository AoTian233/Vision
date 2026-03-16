/**
 * 临时邮箱页面 JavaScript
 */

// 当前选中的邮箱
let currentEmailId = null;
let currentEmailAddress = '';
let currentMailId = null;
let currentMailData = null;

// 自动刷新相关
let autoRefreshTimer = null;
let autoRefreshInterval = 10000; // 10秒刷新一次
let isPageVisible = true;
let isRefreshing = false;

// 初始化
function initTempmail(initialEmailId, initialEmailAddress) {
    currentEmailId = initialEmailId;
    currentEmailAddress = initialEmailAddress;
    
    // 检查并移除前端显示的过期邮箱
    checkExpiredEmails();
    
    if (currentEmailId) {
        loadMails(currentEmailId);
    }
    
    // 启动自动刷新
    startAutoRefresh();
    
    // 监听页面可见性变化
    document.addEventListener('visibilitychange', handleVisibilityChange);
    
    // 页面卸载时清理
    window.addEventListener('beforeunload', stopAutoRefresh);
}

// 处理页面可见性变化
function handleVisibilityChange() {
    if (document.hidden) {
        isPageVisible = false;
        stopAutoRefresh();
    } else {
        isPageVisible = true;
        // 页面重新可见时立即刷新一次，然后启动定时器
        if (currentEmailId) {
            silentRefreshMails();
        }
        startAutoRefresh();
    }
}

// 启动自动刷新
function startAutoRefresh() {
    stopAutoRefresh(); // 先清除已有的定时器
    
    if (isPageVisible && currentEmailId) {
        autoRefreshTimer = setInterval(() => {
            if (isPageVisible && currentEmailId && !isRefreshing) {
                silentRefreshMails();
            }
        }, autoRefreshInterval);
    }
}

// 停止自动刷新
function stopAutoRefresh() {
    if (autoRefreshTimer) {
        clearInterval(autoRefreshTimer);
        autoRefreshTimer = null;
    }
}

// 静默刷新邮件（不显示加载状态，只更新有变化的部分）
async function silentRefreshMails() {
    if (!currentEmailId || isRefreshing) return;
    
    isRefreshing = true;
    
    try {
        const res = await fetch(`../../api/tempmail.php?a=mails&email_id=${currentEmailId}`);
        const data = await res.json();
        
        if (data.success) {
            const mails = data.data || [];
            const mailCountEl = document.getElementById('mail-count');
            const mobileMailCountEl = document.getElementById('mobile-mail-count');
            const currentCount = mailCountEl ? (parseInt(mailCountEl.textContent) || 0) : 0;
            
            // 只有邮件数量变化时才更新UI
            if (mails.length !== currentCount) {
                if (mailCountEl) mailCountEl.textContent = mails.length;
                if (mobileMailCountEl) mobileMailCountEl.textContent = mails.length;
                
                // 有新邮件时更新列表
                updateMailList(mails);
                
                // 如果有新邮件，显示提示
                if (mails.length > currentCount) {
                    showToast(`收到 ${mails.length - currentCount} 封新邮件`, 'success');
                }
            }
        } else if (data.message === '邮箱不存在') {
            removeEmailFromList(currentEmailId);
            showToast('该邮箱已过期', 'warning');
        }
    } catch (e) {
        // 静默失败，不显示错误
        console.log('自动刷新失败:', e);
    } finally {
        isRefreshing = false;
    }
}

// 更新邮件列表（保持选中状态）
function updateMailList(mails) {
    const mailList = document.getElementById('mail-list');
    const mobileMailList = document.getElementById('mobile-mail-list');
    
    if (mails.length === 0) {
        const emptyHtml = `
            <div class="p-6 text-center text-gray-400">
                <i class="fa-regular fa-inbox text-3xl mb-2"></i>
                <p class="text-sm">暂无邮件</p>
            </div>
        `;
        if (mailList) mailList.innerHTML = emptyHtml;
        if (mobileMailList) mobileMailList.innerHTML = emptyHtml;
        return;
    }
    
    const desktopHtml = mails.map(mail => `
        <div class="mail-item px-4 py-3 cursor-pointer border-b border-gray-50 ${mail.is_read ? '' : 'unread'} ${currentMailId == mail.id ? 'active' : ''}" 
             data-mail-id="${mail.id}" onclick="selectMail(this, ${mail.id})">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 bg-gray-100 text-gray-500 rounded-full flex items-center justify-center text-xs flex-shrink-0 mt-0.5">
                    <i class="fa-regular fa-envelope${mail.is_read ? '-open' : ''}"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm text-gray-800 truncate">${escapeHtml(mail.subject || '(无主题)')}</div>
                    <div class="text-xs text-gray-400 truncate mt-0.5">${escapeHtml(mail.from_email)}</div>
                    <div class="text-xs text-gray-300 mt-1">${mail.created_at}</div>
                </div>
            </div>
        </div>
    `).join('');
    
    const mobileHtml = mails.map(mail => `
        <div class="mail-item px-4 py-3 cursor-pointer border-b border-gray-50 ${mail.is_read ? '' : 'unread'} ${currentMailId == mail.id ? 'active' : ''}" 
             data-mail-id="${mail.id}" onclick="selectMailMobile(this, ${mail.id})">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-gray-100 text-gray-500 rounded-full flex items-center justify-center text-sm flex-shrink-0">
                    <i class="fa-regular fa-envelope${mail.is_read ? '-open' : ''}"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm text-gray-800 truncate font-medium">${escapeHtml(mail.subject || '(无主题)')}</div>
                    <div class="text-xs text-gray-400 truncate mt-1">${escapeHtml(mail.from_email)}</div>
                    <div class="text-xs text-gray-300 mt-1">${mail.created_at}</div>
                </div>
                <i class="fa-solid fa-chevron-right text-gray-300 text-xs mt-3"></i>
            </div>
        </div>
    `).join('');
    
    if (mailList) mailList.innerHTML = desktopHtml;
    if (mobileMailList) mobileMailList.innerHTML = mobileHtml;
}

// 检查并移除过期邮箱
function checkExpiredEmails() {
    const now = new Date();
    const emailItems = document.querySelectorAll('.email-item');
    
    emailItems.forEach(item => {
        const expireAt = item.dataset.expireAt;
        if (expireAt && expireAt !== '') {
            const expireDate = new Date(expireAt);
            if (expireDate < now) {
                // 邮箱已过期，从列表中移除
                const emailId = item.dataset.emailId;
                item.remove();
                
                // 更新计数
                const countEl = document.getElementById('email-count');
                const currentCount = parseInt(countEl.textContent) || 0;
                countEl.textContent = Math.max(0, currentCount - 1);
                
                // 如果是当前选中的邮箱，重置状态
                if (currentEmailId == emailId) {
                    currentEmailId = null;
                    currentEmailAddress = '';
                }
            }
        }
    });
    
    // 如果当前选中的邮箱被移除了，选中第一个
    if (!currentEmailId) {
        const emailList = document.getElementById('email-list');
        const firstItem = emailList.querySelector('.email-item');
        if (firstItem) {
            currentEmailId = firstItem.dataset.emailId;
            currentEmailAddress = firstItem.dataset.email;
            firstItem.classList.add('active');
            document.getElementById('current-email').textContent = currentEmailAddress;
        } else {
            // 列表为空
            document.getElementById('current-email').textContent = '未选择邮箱';
            emailList.innerHTML = `
                <div class="p-6 text-center text-gray-400">
                    <i class="fa-regular fa-envelope text-3xl mb-2"></i>
                    <p class="text-sm">暂无邮箱</p>
                    <p class="text-xs mt-1">点击上方按钮创建</p>
                </div>
            `;
        }
    }
}

// 选择邮箱
function selectEmail(el) {
    document.querySelectorAll('.email-item').forEach(item => item.classList.remove('active'));
    el.classList.add('active');
    
    currentEmailId = el.dataset.emailId;
    currentEmailAddress = el.dataset.email;
    document.getElementById('current-email').textContent = currentEmailAddress;
    
    currentMailId = null;
    currentMailData = null;
    document.getElementById('mail-header').style.display = 'none';
    document.getElementById('mail-format-bar').style.display = 'none';
    document.getElementById('mail-content-wrap').innerHTML = `
        <div class="h-full flex items-center justify-center text-gray-400">
            <div class="text-center">
                <i class="fa-regular fa-envelope-open text-5xl mb-3"></i>
                <p>选择一封邮件查看内容</p>
            </div>
        </div>
    `;
    
    loadMails(currentEmailId);
    
    // 重启自动刷新（针对新选中的邮箱）
    startAutoRefresh();
}

// 从列表中移除邮箱（用于过期邮箱被删除后的同步）
function removeEmailFromList(emailId) {
    // 移除桌面端
    const emailItem = document.querySelector(`#email-list .email-item[data-email-id="${emailId}"]`);
    if (emailItem) {
        emailItem.remove();
    }
    
    // 移除手机端
    const mobileEmailItem = document.querySelector(`#mobile-email-list .email-item[data-email-id="${emailId}"]`);
    if (mobileEmailItem) {
        mobileEmailItem.remove();
    }
    
    // 更新计数
    const countEl = document.getElementById('email-count');
    const mobileCountEl = document.getElementById('mobile-email-count');
    if (countEl) {
        const currentCount = parseInt(countEl.textContent) || 0;
        countEl.textContent = Math.max(0, currentCount - 1);
    }
    if (mobileCountEl) {
        const currentCount = parseInt(mobileCountEl.textContent) || 0;
        mobileCountEl.textContent = Math.max(0, currentCount - 1);
    }
    
    // 如果删除的是当前选中的邮箱，重置状态
    if (currentEmailId == emailId) {
        currentEmailId = null;
        currentEmailAddress = '';
        
        if (document.getElementById('current-email')) {
            document.getElementById('current-email').textContent = '未选择邮箱';
        }
        if (document.getElementById('mobile-current-email')) {
            document.getElementById('mobile-current-email').textContent = '未选择邮箱';
        }
        if (document.getElementById('mail-count')) {
            document.getElementById('mail-count').textContent = '0';
        }
        if (document.getElementById('mobile-mail-count')) {
            document.getElementById('mobile-mail-count').textContent = '0';
        }
        
        const emptyMailHtml = `
            <div class="p-6 text-center text-gray-400">
                <i class="fa-regular fa-inbox text-3xl mb-2"></i>
                <p class="text-sm">暂无邮件</p>
            </div>
        `;
        if (document.getElementById('mail-list')) {
            document.getElementById('mail-list').innerHTML = emptyMailHtml;
        }
        if (document.getElementById('mobile-mail-list')) {
            document.getElementById('mobile-mail-list').innerHTML = emptyMailHtml;
        }
        
        if (document.getElementById('mail-header')) {
            document.getElementById('mail-header').style.display = 'none';
        }
        if (document.getElementById('mail-format-bar')) {
            document.getElementById('mail-format-bar').style.display = 'none';
        }
        
        const emptyContentHtml = `
            <div class="h-full flex items-center justify-center text-gray-400">
                <div class="text-center">
                    <i class="fa-regular fa-envelope-open text-5xl mb-3"></i>
                    <p>选择一封邮件查看内容</p>
                </div>
            </div>
        `;
        if (document.getElementById('mail-content-wrap')) {
            document.getElementById('mail-content-wrap').innerHTML = emptyContentHtml;
        }
        
        // 自动选中第一个邮箱
        const emailList = document.getElementById('email-list');
        const firstItem = emailList ? emailList.querySelector('.email-item') : null;
        if (firstItem) {
            selectEmail(firstItem);
        }
    }
    
    // 如果列表为空，显示空状态
    const emailList = document.getElementById('email-list');
    const mobileEmailList = document.getElementById('mobile-email-list');
    
    const emptyEmailHtml = `
        <div class="p-6 text-center text-gray-400">
            <i class="fa-regular fa-envelope text-3xl mb-2"></i>
            <p class="text-sm">暂无邮箱</p>
            <p class="text-xs mt-1">点击上方按钮创建</p>
        </div>
    `;
    
    if (emailList && !emailList.querySelector('.email-item')) {
        emailList.innerHTML = emptyEmailHtml;
    }
    if (mobileEmailList && !mobileEmailList.querySelector('.email-item')) {
        mobileEmailList.innerHTML = emptyEmailHtml;
    }
}

// 加载邮件列表
async function loadMails(emailId) {
    const mailList = document.getElementById('mail-list');
    const mobileMailList = document.getElementById('mobile-mail-list');
    
    const loadingHtml = `
        <div class="p-6 text-center text-gray-400">
            <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
            <p class="text-sm">加载中...</p>
        </div>
    `;
    
    if (mailList) mailList.innerHTML = loadingHtml;
    if (mobileMailList) mobileMailList.innerHTML = loadingHtml;
    
    try {
        const res = await fetch(`../../api/tempmail.php?a=mails&email_id=${emailId}`);
        const data = await res.json();
        
        if (data.success) {
            const mails = data.data || [];
            
            // 更新计数
            if (document.getElementById('mail-count')) {
                document.getElementById('mail-count').textContent = mails.length;
            }
            if (document.getElementById('mobile-mail-count')) {
                document.getElementById('mobile-mail-count').textContent = mails.length;
            }
            
            if (mails.length === 0) {
                const emptyHtml = `
                    <div class="p-6 text-center text-gray-400">
                        <i class="fa-regular fa-inbox text-3xl mb-2"></i>
                        <p class="text-sm">暂无邮件</p>
                    </div>
                `;
                if (mailList) mailList.innerHTML = emptyHtml;
                if (mobileMailList) mobileMailList.innerHTML = emptyHtml;
            } else {
                const desktopHtml = mails.map(mail => `
                    <div class="mail-item px-4 py-3 cursor-pointer border-b border-gray-50 ${mail.is_read ? '' : 'unread'}" 
                         data-mail-id="${mail.id}" onclick="selectMail(this, ${mail.id})">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-gray-100 text-gray-500 rounded-full flex items-center justify-center text-xs flex-shrink-0 mt-0.5">
                                <i class="fa-regular fa-envelope${mail.is_read ? '-open' : ''}"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-sm text-gray-800 truncate">${escapeHtml(mail.subject || '(无主题)')}</div>
                                <div class="text-xs text-gray-400 truncate mt-0.5">${escapeHtml(mail.from_email)}</div>
                                <div class="text-xs text-gray-300 mt-1">${mail.created_at}</div>
                            </div>
                        </div>
                    </div>
                `).join('');
                
                const mobileHtml = mails.map(mail => `
                    <div class="mail-item px-4 py-3 cursor-pointer border-b border-gray-50 ${mail.is_read ? '' : 'unread'}" 
                         data-mail-id="${mail.id}" onclick="selectMailMobile(this, ${mail.id})">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 bg-gray-100 text-gray-500 rounded-full flex items-center justify-center text-sm flex-shrink-0">
                                <i class="fa-regular fa-envelope${mail.is_read ? '-open' : ''}"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-sm text-gray-800 truncate font-medium">${escapeHtml(mail.subject || '(无主题)')}</div>
                                <div class="text-xs text-gray-400 truncate mt-1">${escapeHtml(mail.from_email)}</div>
                                <div class="text-xs text-gray-300 mt-1">${mail.created_at}</div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-gray-300 text-xs mt-3"></i>
                        </div>
                    </div>
                `).join('');
                
                if (mailList) mailList.innerHTML = desktopHtml;
                if (mobileMailList) mobileMailList.innerHTML = mobileHtml;
            }
        } else {
            // 邮箱不存在（可能已过期被删除），从列表中移除
            if (data.message === '邮箱不存在') {
                removeEmailFromList(emailId);
                showToast('该邮箱已过期', 'warning');
            } else {
                const errorHtml = `
                    <div class="p-6 text-center text-red-400">
                        <i class="fa-solid fa-exclamation-circle text-2xl mb-2"></i>
                        <p class="text-sm">${data.message || '加载失败'}</p>
                    </div>
                `;
                if (mailList) mailList.innerHTML = errorHtml;
                if (mobileMailList) mobileMailList.innerHTML = errorHtml;
            }
        }
    } catch (e) {
        const errorHtml = `
            <div class="p-6 text-center text-red-400">
                <i class="fa-solid fa-exclamation-circle text-2xl mb-2"></i>
                <p class="text-sm">网络错误</p>
            </div>
        `;
        if (mailList) mailList.innerHTML = errorHtml;
        if (mobileMailList) mobileMailList.innerHTML = errorHtml;
    }
}

// 选择邮件
async function selectMail(el, mailId) {
    document.querySelectorAll('.mail-item').forEach(item => item.classList.remove('active'));
    el.classList.add('active');
    el.classList.remove('unread');
    
    // 更新图标
    const icon = el.querySelector('i');
    if (icon) {
        icon.className = 'fa-regular fa-envelope-open';
    }
    
    currentMailId = mailId;
    
    // 显示加载状态
    document.getElementById('mail-header').style.display = 'none';
    document.getElementById('mail-format-bar').style.display = 'none';
    document.getElementById('mail-content-wrap').innerHTML = `
        <div class="h-full flex items-center justify-center text-gray-400">
            <div class="text-center">
                <i class="fa-solid fa-spinner fa-spin text-3xl mb-3"></i>
                <p>加载邮件内容...</p>
            </div>
        </div>
    `;
    
    try {
        const res = await fetch(`../../api/tempmail.php?a=mail_detail&mail_id=${mailId}`);
        const data = await res.json();
        
        if (data.success) {
            currentMailData = data.data;
            
            document.getElementById('mail-subject').textContent = currentMailData.subject || '(无主题)';
            document.getElementById('mail-from').textContent = currentMailData.from_email;
            document.getElementById('mail-time').textContent = currentMailData.created_at;
            document.getElementById('mail-header').style.display = 'block';
            document.getElementById('mail-format-bar').style.display = 'flex';
            
            // 默认显示HTML格式
            document.querySelector('input[name="mail-format"][value="html"]').checked = true;
            switchMailFormat('html');
        } else {
            document.getElementById('mail-content-wrap').innerHTML = `
                <div class="h-full flex items-center justify-center text-red-400">
                    <div class="text-center">
                        <i class="fa-solid fa-exclamation-circle text-3xl mb-3"></i>
                        <p>${data.message || '加载失败'}</p>
                    </div>
                </div>
            `;
        }
    } catch (e) {
        document.getElementById('mail-content-wrap').innerHTML = `
            <div class="h-full flex items-center justify-center text-red-400">
                <div class="text-center">
                    <i class="fa-solid fa-exclamation-circle text-3xl mb-3"></i>
                    <p>网络错误</p>
                </div>
            </div>
        `;
    }
}

// 切换邮件格式
function switchMailFormat(format) {
    if (!currentMailData) return;
    
    const contentWrap = document.getElementById('mail-content-wrap');
    const mobileContentWrap = document.getElementById('mobile-mail-content-wrap');
    
    let html = '';
    
    if (format === 'html' && currentMailData.body_html) {
        // 过滤掉 script 标签，防止控制台报错
        const safeHtml = currentMailData.body_html
            .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
            .replace(/<script[^>]*>/gi, '')
            .replace(/<\/script>/gi, '');
        
        // 使用 srcdoc
        const iframeContent = `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <style>
                    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; padding: 20px; margin: 0; font-size: 14px; line-height: 1.6; color: #333; }
                    img { max-width: 100%; height: auto; }
                    a { color: #2563eb; }
                    pre, code { white-space: pre-wrap; word-wrap: break-word; }
                </style>
            </head>
            <body>${safeHtml}</body>
            </html>
        `;
        
        html = `<iframe class="w-full h-full border-0" sandbox="allow-same-origin allow-popups" srcdoc="${escapeHtmlAttr(iframeContent)}"></iframe>`;
        
        if (contentWrap) contentWrap.innerHTML = html;
        if (mobileContentWrap) mobileContentWrap.innerHTML = html;
    } else {
        // 纯文本模式
        let textContent = currentMailData.body_text;
        
        // 如果没有纯文本或为空字符串，尝试从 HTML 提取
        if ((!textContent || textContent.trim() === '') && currentMailData.body_html) {
            textContent = htmlToText(currentMailData.body_html);
        }
        
        if (!textContent || textContent.trim() === '') {
            textContent = '(无内容)';
        }
        
        html = `
            <div class="p-6 whitespace-pre-wrap text-gray-700 text-sm leading-relaxed break-all">${escapeHtml(textContent)}</div>
        `;
        if (contentWrap) contentWrap.innerHTML = html;
        if (mobileContentWrap) mobileContentWrap.innerHTML = html;
    }
}

// 从 HTML 提取纯文本
function htmlToText(html) {
    if (!html) return '';
    
    // 创建临时元素
    const temp = document.createElement('div');
    temp.innerHTML = html;
    
    // 移除 script 和 style 标签
    temp.querySelectorAll('script, style').forEach(el => el.remove());
    
    // 处理换行：br 和块级元素前后加换行
    temp.querySelectorAll('br').forEach(el => el.replaceWith('\n'));
    temp.querySelectorAll('p, div, tr, li, h1, h2, h3, h4, h5, h6').forEach(el => {
        el.prepend('\n');
        el.append('\n');
    });
    
    // 获取文本并清理多余空白
    let text = temp.textContent || temp.innerText || '';
    text = text.replace(/\n{3,}/g, '\n\n').trim();
    
    return text;
}

// HTML 属性转义（用于 srcdoc）
function escapeHtmlAttr(str) {
    if (!str) return '';
    return str
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

// 刷新邮件
async function refreshMails() {
    if (!currentEmailId) return;
    
    const icon = document.getElementById('refresh-icon');
    const mobileIcon = document.getElementById('mobile-refresh-icon');
    
    if (icon) icon.classList.add('fa-spin');
    if (mobileIcon) mobileIcon.classList.add('fa-spin');
    
    await loadMails(currentEmailId);
    
    setTimeout(() => {
        if (icon) icon.classList.remove('fa-spin');
        if (mobileIcon) mobileIcon.classList.remove('fa-spin');
    }, 500);
    
    showToast('已刷新', 'success');
}

// 删除邮箱 - 显示确认模态框
let pendingDeleteEmailId = null;
let pendingDeleteBtn = null;

function deleteEmail(emailId, btnEl) {
    pendingDeleteEmailId = emailId;
    pendingDeleteBtn = btnEl;
    document.getElementById('delete-modal').classList.remove('hidden');
}

function hideDeleteModal() {
    document.getElementById('delete-modal').classList.add('hidden');
    pendingDeleteEmailId = null;
    pendingDeleteBtn = null;
}

async function confirmDeleteEmail() {
    if (!pendingDeleteEmailId || !pendingDeleteBtn) return;
    
    const emailId = pendingDeleteEmailId;
    const btnEl = pendingDeleteBtn;
    const emailItem = btnEl.closest('.email-item');
    
    const confirmBtn = document.getElementById('confirm-delete-btn');
    const originalText = confirmBtn.innerHTML;
    confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i>删除中...';
    confirmBtn.disabled = true;
    
    try {
        const res = await fetch('../../api/tempmail.php?a=delete_email', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email_id: emailId })
        });
        const data = await res.json();
        
        if (data.success) {
            hideDeleteModal();
            
            // 如果删除的是当前选中的邮箱，清空右侧内容
            if (currentEmailId == emailId) {
                currentEmailId = null;
                currentEmailAddress = '';
                document.getElementById('current-email').textContent = '未选择邮箱';
                document.getElementById('mail-count').textContent = '0';
                document.getElementById('mail-list').innerHTML = `
                    <div class="p-6 text-center text-gray-400">
                        <i class="fa-regular fa-inbox text-3xl mb-2"></i>
                        <p class="text-sm">暂无邮件</p>
                    </div>
                `;
                document.getElementById('mail-header').style.display = 'none';
                document.getElementById('mail-format-bar').style.display = 'none';
                document.getElementById('mail-content-wrap').innerHTML = `
                    <div class="h-full flex items-center justify-center text-gray-400">
                        <div class="text-center">
                            <i class="fa-regular fa-envelope-open text-5xl mb-3"></i>
                            <p>选择一封邮件查看内容</p>
                        </div>
                    </div>
                `;
            }
            
            // 移除邮箱项
            emailItem.remove();
            
            // 更新计数
            const countEl = document.getElementById('email-count');
            countEl.textContent = Math.max(0, parseInt(countEl.textContent) - 1);
            
            // 如果列表为空，显示空状态
            const emailList = document.getElementById('email-list');
            if (!emailList.querySelector('.email-item')) {
                emailList.innerHTML = `
                    <div class="p-6 text-center text-gray-400">
                        <i class="fa-regular fa-envelope text-3xl mb-2"></i>
                        <p class="text-sm">暂无邮箱</p>
                        <p class="text-xs mt-1">点击上方按钮创建</p>
                    </div>
                `;
            } else {
                // 如果删除的是当前选中的，自动选中第一个
                if (!currentEmailId) {
                    const firstItem = emailList.querySelector('.email-item');
                    if (firstItem) {
                        selectEmail(firstItem);
                    }
                }
            }
            
            showToast('邮箱已删除', 'success');
        } else {
            showToast(data.message || '删除失败', 'error');
        }
    } catch (e) {
        showToast('网络错误', 'error');
    } finally {
        confirmBtn.innerHTML = originalText;
        confirmBtn.disabled = false;
    }
}

// 复制当前邮箱
function copyCurrentEmail() {
    if (!currentEmailAddress) {
        showToast('请先选择邮箱', 'error');
        return;
    }
    
    copyToClipboard(currentEmailAddress);
}

// 通用复制函数
function copyToClipboard(text) {
    // 优先使用 Clipboard API
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('已复制', 'success');
        }).catch(() => {
            fallbackCopy(text);
        });
    } else {
        fallbackCopy(text);
    }
}

// 降级复制方案
function fallbackCopy(text) {
    const input = document.createElement('input');
    input.style.position = 'fixed';
    input.style.opacity = '0';
    input.value = text;
    document.body.appendChild(input);
    input.select();
    input.setSelectionRange(0, 99999);
    try {
        document.execCommand('copy');
        showToast('已复制', 'success');
    } catch (e) {
        showToast('复制失败，请手动复制', 'error');
    }
    document.body.removeChild(input);
}

// 显示创建模态框
function showCreateModal() {
    document.getElementById('create-modal').classList.remove('hidden');
    generateRandomPrefix();
    document.getElementById('email-prefix').focus();
}

// 隐藏创建模态框
function hideCreateModal() {
    document.getElementById('create-modal').classList.add('hidden');
}

// 生成随机前缀
function generateRandomPrefix() {
    const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    let prefix = '';
    prefix += chars.charAt(Math.floor(Math.random() * 26));
    for (let i = 0; i < 7; i++) {
        prefix += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('email-prefix').value = prefix;
    updateEmailPreview();
}

// 更新邮箱预览
function updateEmailPreview() {
    const prefix = document.getElementById('email-prefix').value.trim();
    const domain = document.getElementById('email-domain').value;
    const preview = document.getElementById('email-preview');
    
    if (prefix && domain) {
        preview.textContent = prefix + '@' + domain;
    } else {
        preview.textContent = '-';
    }
}

// 更新价格显示
function updatePrice() {
    const expireTime = document.querySelector('input[name="expire_time"]:checked').value;
    const price = window.emailPrices[expireTime] || 0.1;
    document.getElementById('create-price').textContent = '¥' + price.toFixed(2);
}

// 复制邮箱预览
function copyEmailPreview() {
    const preview = document.getElementById('email-preview').textContent;
    if (preview === '-') {
        showToast('请先输入邮箱前缀', 'error');
        return;
    }
    
    copyToClipboard(preview);
}


// 创建邮箱
async function createEmail(e) {
    e.preventDefault();
    
    const prefix = document.getElementById('email-prefix').value.trim();
    const domain = document.getElementById('email-domain').value;
    const expireTime = document.querySelector('input[name="expire_time"]:checked').value;
    const btn = document.getElementById('create-btn');
    
    if (!prefix) {
        showToast('请输入邮箱前缀', 'error');
        return;
    }
    
    if (!/^[a-zA-Z0-9._]+$/.test(prefix)) {
        showToast('邮箱前缀只能包含字母、数字、下划线和点', 'error');
        return;
    }
    
    if (!domain) {
        showToast('请选择域名', 'error');
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>创建中...';
    
    try {
        const res = await fetch('../../api/tempmail.php?a=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ prefix, domain, expire_time: expireTime })
        });
        const data = await res.json();
        
        if (data.success) {
            showToast('邮箱创建成功', 'success');
            hideCreateModal();
            
            const newEmail = data.data;
            const expireText = getExpireText(newEmail.expire_at);
            
            // 更新桌面端列表
            const emailList = document.getElementById('email-list');
            if (emailList) {
                const emptyState = emailList.querySelector('.text-center');
                if (emptyState) {
                    emailList.innerHTML = '';
                }
                
                const newItem = document.createElement('div');
                newItem.className = 'email-item px-4 py-3 cursor-pointer border-b border-gray-50';
                newItem.dataset.emailId = newEmail.id;
                newItem.dataset.email = newEmail.email;
                newItem.dataset.expireAt = newEmail.expire_at || '';
                newItem.onclick = function() { selectEmail(this); };
                newItem.innerHTML = `
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0">
                            <i class="fa-regular fa-envelope"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-gray-800 truncate">${escapeHtml(newEmail.email)}</div>
                            <div class="text-xs text-gray-400">${expireText}</div>
                        </div>
                        <button class="delete-btn text-gray-300 hover:text-red-500 transition-colors p-1" 
                                onclick="event.stopPropagation(); deleteEmail(${newEmail.id}, this)" 
                                title="删除邮箱">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </div>
                `;
                emailList.insertBefore(newItem, emailList.firstChild);
            }
            
            // 更新手机端列表
            const mobileEmailList = document.getElementById('mobile-email-list');
            if (mobileEmailList) {
                const mobileEmptyState = mobileEmailList.querySelector('.text-center');
                if (mobileEmptyState) {
                    mobileEmailList.innerHTML = '';
                }
                
                const mobileNewItem = document.createElement('div');
                mobileNewItem.className = 'email-item px-4 py-3 cursor-pointer border-b border-gray-50';
                mobileNewItem.dataset.emailId = newEmail.id;
                mobileNewItem.dataset.email = newEmail.email;
                mobileNewItem.dataset.expireAt = newEmail.expire_at || '';
                mobileNewItem.onclick = function() { selectEmailMobile(this); };
                mobileNewItem.innerHTML = `
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-sm flex-shrink-0">
                            <i class="fa-regular fa-envelope"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-gray-800 truncate">${escapeHtml(newEmail.email)}</div>
                            <div class="text-xs text-gray-400 mt-0.5">${expireText}</div>
                        </div>
                        <button class="delete-btn text-gray-400 hover:text-red-500 transition-colors p-2" 
                                onclick="event.stopPropagation(); deleteEmail(${newEmail.id}, this)" 
                                title="删除邮箱">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </div>
                `;
                mobileEmailList.insertBefore(mobileNewItem, mobileEmailList.firstChild);
            }
            
            // 更新计数
            const countEl = document.getElementById('email-count');
            const mobileCountEl = document.getElementById('mobile-email-count');
            if (countEl) countEl.textContent = parseInt(countEl.textContent) + 1;
            if (mobileCountEl) mobileCountEl.textContent = parseInt(mobileCountEl.textContent) + 1;
            
            // 选中新创建的邮箱
            const newDesktopItem = emailList ? emailList.querySelector('.email-item') : null;
            if (newDesktopItem) {
                selectEmail(newDesktopItem);
            }
            
            // 手机端也选中
            const newMobileItem = mobileEmailList ? mobileEmailList.querySelector('.email-item') : null;
            if (newMobileItem) {
                mobileEmailList.querySelectorAll('.email-item').forEach(item => item.classList.remove('active'));
                newMobileItem.classList.add('active');
            }
            
            if (data.new_balance !== undefined) {
                const newBalanceStr = '¥' + parseFloat(data.new_balance).toFixed(2);
                // 更新顶部 header 的余额
                const headerBalanceEl = document.querySelector('.text-gray-500.text-xs');
                if (headerBalanceEl) {
                    headerBalanceEl.textContent = '余额: ' + newBalanceStr;
                }
                // 更新模态框中的当前余额
                const modalBalanceEl = document.getElementById('modal-balance');
                if (modalBalanceEl) {
                    modalBalanceEl.textContent = newBalanceStr;
                }
                // 保存当前余额供后续使用
                window.currentBalance = parseFloat(data.new_balance);
            }
        } else {
            showToast(data.message || '创建失败', 'error');
        }
    } catch (e) {
        showToast('网络错误', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '创建';
    }
}

// 获取过期时间文本
function getExpireText(expireAt) {
    if (!expireAt) {
        return '永久有效';
    }
    const date = new Date(expireAt);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${month}/${day} ${hours}:${minutes} 过期`;
}

// HTML转义
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Toast提示
function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500',
        warning: 'bg-yellow-500'
    };
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        info: 'fa-info-circle',
        warning: 'fa-exclamation-triangle'
    };
    
    toast.className = `${colors[type] || colors.info} text-white px-4 py-3 rounded-lg shadow-lg flex items-center gap-2 transform translate-x-full transition-transform duration-300`;
    toast.innerHTML = `<i class="fa-solid ${icons[type] || icons.info}"></i><span>${escapeHtml(message)}</span>`;
    
    container.appendChild(toast);
    
    requestAnimationFrame(() => {
        toast.classList.remove('translate-x-full');
    });
    
    setTimeout(() => {
        toast.classList.add('translate-x-full');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}
