/**
 * 小红书 - 自动生成模块
 * 
 * 自动生成逻辑（支持异步，用户可离开页面）：
 * 1. 启动自动生成任务
 * 2. 后端按顺序一张一张生成图片
 * 3. 图片1的参考图 = 用户上传的参考图
 * 4. 图片N的参考图 = 图片N-1生成的图片
 * 5. 已有图片的位置跳过
 * 6. 前端轮询状态并触发后端处理
 * 
 * 依赖：xiaohongshu-core.js, xiaohongshu-generate.js
 */

// ==================== 自动生成状态 ====================

let autoGenerateState = {
    autoId: null,
    isRunning: false,
    pollingTimer: null
};

// ==================== 启动自动生成 ====================

async function startAutoGenerate() {
    if (autoGenerateState.isRunning) {
        showToast('自动生成正在进行中', 'info');
        return;
    }
    
    // 更新按钮状态
    updateAutoGenerateButton(true, '启动中...');
    
    try {
        // 调用后端启动自动生成
        const res = await fetch('../../api/xiaohongshu/auto_generate.php?a=start', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ work_id: currentWorkId })
        });
        
        const data = await res.json();
        
        if (!data.success) {
            showToast(data.message || '启动失败', 'error');
            updateAutoGenerateButton(false);
            return;
        }
        
        autoGenerateState.autoId = data.data.auto_id;
        autoGenerateState.isRunning = true;
        
        showToast(`开始自动生成 ${data.data.need_generate} 张图片`, 'success');
        
        // 开始轮询
        startAutoGeneratePolling();
        
    } catch (e) {
        console.error('启动自动生成失败:', e);
        showToast('启动失败，请重试', 'error');
        updateAutoGenerateButton(false);
    }
}

// ==================== 停止自动生成 ====================

async function stopAutoGenerate() {
    if (!autoGenerateState.isRunning || !autoGenerateState.autoId) {
        return;
    }
    
    try {
        const res = await fetch('../../api/xiaohongshu/auto_generate.php?a=stop', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ auto_id: autoGenerateState.autoId })
        });
        
        const data = await res.json();
        
        if (data.success) {
            showToast('已停止自动生成', 'info');
        }
        
    } catch (e) {
        console.error('停止自动生成失败:', e);
    }
    
    // 停止轮询
    stopAutoGeneratePolling();
    autoGenerateState.isRunning = false;
    autoGenerateState.autoId = null;
    updateAutoGenerateButton(false);
}

// ==================== 轮询自动生成状态 ====================

function startAutoGeneratePolling() {
    if (autoGenerateState.pollingTimer) {
        clearInterval(autoGenerateState.pollingTimer);
    }
    
    // 立即执行一次
    pollAutoGenerateStatus();
    
    // 每5秒轮询一次
    autoGenerateState.pollingTimer = setInterval(pollAutoGenerateStatus, 5000);
}

function stopAutoGeneratePolling() {
    if (autoGenerateState.pollingTimer) {
        clearInterval(autoGenerateState.pollingTimer);
        autoGenerateState.pollingTimer = null;
    }
}

async function pollAutoGenerateStatus() {
    if (!autoGenerateState.autoId) return;
    
    try {
        // 先触发后端处理
        const processRes = await fetch(`../../api/xiaohongshu/auto_generate.php?a=process&auto_id=${autoGenerateState.autoId}`);
        const processData = await processRes.json();
        
        // 如果有新任务创建，触发任务执行
        if (processData.success && processData.data?.task_id) {
            // 触发任务执行
            fetch(`../../api/xiaohongshu/task.php?a=status&task_id=${processData.data.task_id}`);
        }
        
        // 查询最新状态（在 process 之后查询，确保获取更新后的数据）
        const statusRes = await fetch(`../../api/xiaohongshu/auto_generate.php?a=status&auto_id=${autoGenerateState.autoId}`);
        const statusData = await statusRes.json();
        
        if (!statusData.success || !statusData.data) {
            return;
        }
        
        const status = statusData.data;
        
        // 刷新图片列表（先刷新图片，获取最新的完成数量）
        await refreshGeneratedImages();
        
        // 计算实际完成数量（基于 generatedImages 数组）
        const actualCompletedCount = generatedImages.filter(img => img && img !== 'null').length;
        
        // 更新进度显示（使用实际完成数量）
        updateAutoGenerateProgress(status.current_index, status.total_count, actualCompletedCount);
        
        // 检查是否完成
        if (status.status === 'completed' || status.status === 'failed' || status.status === 'stopped') {
            stopAutoGeneratePolling();
            autoGenerateState.isRunning = false;
            autoGenerateState.autoId = null;
            updateAutoGenerateButton(false);
            
            if (status.status === 'completed') {
                showToast(`自动生成完成！成功 ${actualCompletedCount} 张，失败 ${status.failed_count} 张`, 'success');
            } else if (status.status === 'failed') {
                showToast(status.error_message || '自动生成失败', 'error');
            }
        }
        
    } catch (e) {
        console.error('轮询自动生成状态失败:', e);
    }
}

// ==================== 刷新已生成的图片 ====================

async function refreshGeneratedImages() {
    try {
        const timestamp = Date.now();
        const res = await fetch(`../../api/xiaohongshu/works.php?a=get&id=${currentWorkId}&_t=${timestamp}`);
        const data = await res.json();
        
        if (data.success && data.data) {
            const work = data.data;
            const newImages = JSON.parse(work.images || '[]');
            
            // 更新每张图片的状态
            for (let i = 0; i < currentImageCount; i++) {
                const newImg = newImages[i];
                const oldImg = generatedImages[i];
                
                if (newImg && newImg !== 'null' && newImg !== oldImg) {
                    // 有新图片生成
                    generatedImages[i] = newImg;
                    updateCardToCompleted(i, newImg);
                }
            }
            
            updateCompleteButton();
        }
    } catch (e) {
        console.error('刷新图片失败:', e);
    }
}

// ==================== 检查是否有进行中的自动生成任务 ====================

async function checkAutoGenerateStatus() {
    try {
        const res = await fetch(`../../api/xiaohongshu/auto_generate.php?a=status&work_id=${currentWorkId}`);
        const data = await res.json();
        
        if (data.success && data.data) {
            const status = data.data;
            
            if (status.status === 'pending' || status.status === 'processing') {
                // 有进行中的任务，恢复轮询
                autoGenerateState.autoId = status.auto_id;
                autoGenerateState.isRunning = true;
                updateAutoGenerateButton(true);
                updateAutoGenerateProgress(status.current_index, status.total_count, status.completed_count);
                startAutoGeneratePolling();
                return true;
            }
        }
    } catch (e) {
        console.error('检查自动生成状态失败:', e);
    }
    return false;
}

// ==================== 更新按钮状态 ====================

function updateAutoGenerateButton(isRunning, customText = null) {
    const btn = document.getElementById('auto-generate-btn');
    if (!btn) return;
    
    if (isRunning) {
        btn.innerHTML = customText || `
            <i class="fa-solid fa-stop mr-2"></i>停止自动生成
        `;
        btn.onclick = stopAutoGenerate;
        btn.className = btn.className
            .replace('from-blue-500', 'from-red-500')
            .replace('to-indigo-500', 'to-pink-500')
            .replace('hover:from-blue-600', 'hover:from-red-600')
            .replace('hover:to-indigo-600', 'hover:to-pink-600')
            .replace('shadow-blue-500/25', 'shadow-red-500/25');
    } else {
        btn.innerHTML = `
            <i class="fa-solid fa-play mr-2"></i>开始自动生成全部图片
        `;
        btn.onclick = startAutoGenerate;
        btn.className = btn.className
            .replace('from-red-500', 'from-blue-500')
            .replace('to-pink-500', 'to-indigo-500')
            .replace('hover:from-red-600', 'hover:from-blue-600')
            .replace('hover:to-pink-600', 'hover:to-indigo-600')
            .replace('shadow-red-500/25', 'shadow-blue-500/25');
    }
}

// ==================== 更新进度显示 ====================

function updateAutoGenerateProgress(currentIndex, totalCount, completedCount) {
    const btn = document.getElementById('auto-generate-btn');
    if (!btn || !autoGenerateState.isRunning) return;
    
    // 显示当前正在生成的是第几张
    // 如果已完成数量等于总数，说明全部完成
    // 否则，正在生成的是 completedCount + 1 张
    const displayIndex = completedCount >= totalCount ? totalCount : completedCount + 1;
    
    btn.innerHTML = `
        <i class="fa-solid fa-spinner fa-spin mr-2"></i>
        正在生成 ${displayIndex}/${totalCount} (已完成 ${completedCount})
        <span class="ml-2 text-xs opacity-75">点击停止</span>
    `;
}

// ==================== 页面加载时检查状态 ====================

// 在 loadWorkForGenerate 完成后调用
const originalLoadWorkForGenerate = window.loadWorkForGenerate;
if (originalLoadWorkForGenerate) {
    window.loadWorkForGenerate = async function(workId) {
        await originalLoadWorkForGenerate(workId);
        // 检查是否有进行中的自动生成任务
        await checkAutoGenerateStatus();
    };
}

// ==================== 页面离开时清理 ====================

window.addEventListener('beforeunload', function(e) {
    if (autoGenerateState.isRunning) {
        // 不阻止离开，因为后端会继续处理
        stopAutoGeneratePolling();
    }
});
