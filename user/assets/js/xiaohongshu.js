/**
 * 小红书作品页面 JS
 */

// 全局变量
let works = [];
let refImages = [];
let topics = [];
let storyboards = [];
let deleteWorkId = null;
let currentView = 'list'; // list | create | plan | generate
let currentWorkId = null;
let currentImageCount = 4;
let currentWork = null; // 当前作品完整数据
let generateMode = 'manual'; // manual | auto
let generatedImages = []; // 已生成的图片

// 页面加载
document.addEventListener('DOMContentLoaded', function() {
    loadWorks();
    document.getElementById('create-form')?.addEventListener('submit', handleStep1Submit);
    document.getElementById('plan-form')?.addEventListener('submit', handleStep2Submit);
});

// 页面卸载时停止所有轮询
window.addEventListener('beforeunload', function() {
    if (typeof stopAllPolling === 'function') {
        stopAllPolling();
    }
});

// ==================== 视图切换 ====================

// 停止所有轮询定时器
function stopAllPolling() {
    // 停止任务轮询
    for (const key in pollingTimers) {
        clearInterval(pollingTimers[key]);
        delete pollingTimers[key];
    }
    // 停止图片检查轮询
    for (const key in imageCheckTimers) {
        clearInterval(imageCheckTimers[key]);
        delete imageCheckTimers[key];
    }
    // 停止分镜轮询
    if (storyboardPollingTimer) {
        clearInterval(storyboardPollingTimer);
        storyboardPollingTimer = null;
    }
    // 清理计数器
    pollingRetryCount = {};
    pollingStartTime = {};
    imageCheckStartTime = {};
}

function showListView() {
    // 离开其他页面时停止轮询
    stopAllPolling();
    
    currentView = 'list';
    currentWorkId = null;
    document.getElementById('list-view').classList.remove('hidden');
    document.getElementById('create-view').classList.add('hidden');
    document.getElementById('plan-view')?.classList.add('hidden');
    document.getElementById('generate-view')?.classList.add('hidden');
    document.getElementById('breadcrumb-title').textContent = '我的作品';
    resetCreateForm();
}

function showCreateView(workId = null) {
    // 离开生图页面时停止轮询
    stopAllPolling();
    
    currentView = 'create';
    currentWorkId = workId;
    document.getElementById('list-view').classList.add('hidden');
    document.getElementById('create-view').classList.remove('hidden');
    document.getElementById('plan-view')?.classList.add('hidden');
    document.getElementById('generate-view')?.classList.add('hidden');
    
    if (workId) {
        document.getElementById('breadcrumb-title').textContent = '编辑作品';
        document.getElementById('create-view-title').textContent = '编辑作品';
        loadWorkForEdit(workId);
    } else {
        document.getElementById('breadcrumb-title').textContent = '创建作品';
        document.getElementById('create-view-title').textContent = '创建作品';
        resetCreateForm();
    }
}

function showPlanView(workId) {
    // 离开生图页面时停止轮询
    stopAllPolling();
    
    currentView = 'plan';
    currentWorkId = workId;
    document.getElementById('list-view').classList.add('hidden');
    document.getElementById('create-view').classList.add('hidden');
    document.getElementById('plan-view')?.classList.remove('hidden');
    document.getElementById('generate-view')?.classList.add('hidden');
    document.getElementById('breadcrumb-title').textContent = '创作方案';
    
    loadWorkForPlan(workId);
}

function showGenerateView(workId) {
    currentView = 'generate';
    currentWorkId = workId;
    document.getElementById('list-view').classList.add('hidden');
    document.getElementById('create-view').classList.add('hidden');
    document.getElementById('plan-view')?.classList.add('hidden');
    document.getElementById('generate-view')?.classList.remove('hidden');
    document.getElementById('breadcrumb-title').textContent = '生成图片';
    
    loadWorkForGenerate(workId);
}

function backToStep2() {
    if (currentWorkId) {
        showPlanView(currentWorkId);
    }
}

function backToStep1() {
    if (currentWorkId) {
        showCreateView(currentWorkId);
    } else {
        showListView();
    }
}

function resetCreateForm() {
    document.getElementById('work-id').value = '';
    document.getElementById('image-count').value = 4;
    document.getElementById('work-description').value = '';
    document.getElementById('desc-count').textContent = '0';
    refImages = [];
    renderRefPreview();
    
    // 重置比例选择（默认3:4）
    document.querySelectorAll('.ratio-option').forEach(el => el.classList.remove('selected'));
    document.querySelector('.ratio-option[data-ratio="3:4"]')?.classList.add('selected');
    document.getElementById('image-ratio').value = '3:4';
    
    // 重置画质选择（默认1k）
    document.querySelectorAll('.quality-option').forEach(el => el.classList.remove('selected'));
    document.querySelector('.quality-option[data-quality="1k"]')?.classList.add('selected');
    document.getElementById('image-quality').value = '1k';
    
    // 隐藏"下一步"按钮（新建作品时）
    const nextStepBtn = document.getElementById('next-step-btn');
    if (nextStepBtn) {
        nextStepBtn.classList.add('hidden');
    }
}

// 加载作品用于编辑（第一步）
async function loadWorkForEdit(workId) {
    const work = works.find(w => w.id == workId);
    if (!work) return;
    
    document.getElementById('work-id').value = work.id;
    document.getElementById('image-count').value = work.image_count || 4;
    document.getElementById('work-description').value = work.description || '';
    updateDescCount();
    refImages = JSON.parse(work.ref_images || '[]');
    renderRefPreview();
    
    // 设置比例
    const ratio = work.image_ratio || '3:4';
    document.querySelectorAll('.ratio-option').forEach(el => {
        el.classList.toggle('selected', el.dataset.ratio === ratio);
    });
    document.getElementById('image-ratio').value = ratio;
    
    // 设置画质
    const quality = work.image_quality || '1k';
    document.querySelectorAll('.quality-option').forEach(el => {
        el.classList.toggle('selected', el.dataset.quality === quality);
    });
    document.getElementById('image-quality').value = quality;
    
    // 根据 step 显示/隐藏"下一步"按钮
    const nextStepBtn = document.getElementById('next-step-btn');
    if (nextStepBtn) {
        if (work.step >= 2) {
            nextStepBtn.classList.remove('hidden');
        } else {
            nextStepBtn.classList.add('hidden');
        }
    }
}

// 跳转到下一步（不重新生成方案）
function goToNextStep() {
    const workId = document.getElementById('work-id').value;
    if (workId) {
        const work = works.find(w => w.id == workId);
        if (work && work.step >= 3) {
            // 已有第三步数据，跳转到生成图片
            showGenerateView(workId);
        } else {
            // 跳转到创作方案
            showPlanView(workId);
        }
    }
}

// 加载作品用于方案编辑（第二步）
async function loadWorkForPlan(workId) {
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=get&id=' + workId);
        const data = await res.json();
        
        if (data.success && data.data) {
            const work = data.data;
            currentImageCount = work.image_count || 4;
            currentWorkId = workId;
            
            document.getElementById('plan-work-id').value = work.id;
            document.getElementById('plan-title').value = work.title || '';
            document.getElementById('plan-content').value = work.content || '';
            updateTitleCount();
            updateContentCount();
            
            topics = JSON.parse(work.topics || '[]');
            renderTopics();
            
            // 解析分镜数据
            let rawStoryboards = JSON.parse(work.storyboards || '[]');
            storyboards = [];
            
            // 处理分镜数据：可能是对象数组或字符串数组
            for (let i = 0; i < currentImageCount; i++) {
                if (i < rawStoryboards.length) {
                    const sb = rawStoryboards[i];
                    if (typeof sb === 'object' && sb !== null) {
                        // 新格式：对象，包含 scene_description, prompt 等
                        storyboards.push(sb);
                    } else {
                        // 旧格式：字符串
                        storyboards.push({ scene_description: sb || '' });
                    }
                } else {
                    storyboards.push({ scene_description: '' });
                }
            }
            
            renderStoryboards();
            
            // 只有当分镜数据为空时，才检查是否有正在执行的分镜生成任务
            if (rawStoryboards.length === 0 || !rawStoryboards[0]) {
                checkStoryboardTask(workId);
            }
        }
    } catch (e) {
        console.error('加载作品失败:', e);
        showToast('加载失败', 'error');
    }
}

// 检查分镜生成任务状态
async function checkStoryboardTask(workId) {
    try {
        const res = await fetch(`../../api/xiaohongshu/task.php?a=status&work_id=${workId}&type=storyboard`);
        const data = await res.json();
        
        if (data.success && data.data && data.data.length > 0) {
            // 找到最新的分镜任务
            const latestTask = data.data[0];
            
            if (latestTask.status === 'pending' || latestTask.status === 'processing') {
                // 有正在执行的任务，开始轮询
                startStoryboardPolling(latestTask.id, workId);
            }
        }
    } catch (e) {
        console.error('检查分镜任务失败:', e);
    }
}

// ==================== 表单控件 ====================

// 选择比例
function selectRatio(el) {
    document.querySelectorAll('.ratio-option').forEach(opt => opt.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('image-ratio').value = el.dataset.ratio;
}

// 选择画质
function selectQuality(el) {
    document.querySelectorAll('.quality-option').forEach(opt => opt.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('image-quality').value = el.dataset.quality;
}

// 更新描述字数统计
function updateDescCount() {
    const textarea = document.getElementById('work-description');
    const countEl = document.getElementById('desc-count');
    if (textarea && countEl) {
        countEl.textContent = textarea.value.length;
    }
}

// 更新标题字数统计
function updateTitleCount() {
    const input = document.getElementById('plan-title');
    const countEl = document.getElementById('title-count');
    if (input && countEl) {
        countEl.textContent = input.value.length;
    }
}

// 更新内容字数统计
function updateContentCount() {
    const textarea = document.getElementById('plan-content');
    const countEl = document.getElementById('content-count');
    if (textarea && countEl) {
        countEl.textContent = textarea.value.length;
    }
}

// ==================== 参考图上传 ====================

async function handleRefUpload(input) {
    const files = Array.from(input.files);
    if (files.length === 0) return;
    
    if (refImages.length + files.length > 5) {
        showToast('最多只能上传5张参考图', 'error');
        return;
    }
    
    for (const file of files) {
        if (!file.type.startsWith('image/')) {
            showToast('请选择图片文件', 'error');
            continue;
        }
        
        if (file.size > 5 * 1024 * 1024) {
            showToast('图片大小不能超过5MB', 'error');
            continue;
        }
        
        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', 'ref');
        
        try {
            const res = await fetch('../../api/xiaohongshu/works.php?a=upload', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.success) {
                refImages.push(data.data.url);
                renderRefPreview();
            } else {
                showToast(data.message || '上传失败', 'error');
            }
        } catch (e) {
            showToast('上传失败', 'error');
        }
    }
    
    input.value = '';
}

function renderRefPreview() {
    const container = document.getElementById('ref-container');
    if (!container) return;
    
    container.innerHTML = '';
    
    refImages.forEach((url, idx) => {
        const imgDiv = document.createElement('div');
        imgDiv.className = 'relative group w-28 h-28';
        imgDiv.innerHTML = `
            <img src="${url}" class="w-full h-full object-cover rounded-xl border border-gray-200">
            <button type="button" onclick="removeRefImage(${idx})" class="absolute top-1 right-1 w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
            <div class="absolute bottom-0 left-0 right-0 bg-black/60 text-white text-xs py-1 text-center rounded-b-xl">
                参考图${idx + 1}
            </div>
        `;
        container.appendChild(imgDiv);
    });
    
    if (refImages.length < 5) {
        const uploadDiv = document.createElement('div');
        uploadDiv.className = 'w-28 h-28 border-2 border-dashed border-gray-200 rounded-xl flex flex-col items-center justify-center hover:border-red-400 transition-colors cursor-pointer';
        uploadDiv.onclick = () => document.getElementById('ref-input').click();
        uploadDiv.innerHTML = `
            <i class="fa-solid fa-plus text-2xl text-gray-300 mb-1"></i>
            <span class="text-gray-400 text-xs">添加图片</span>
        `;
        container.appendChild(uploadDiv);
    }
}

function removeRefImage(index) {
    refImages.splice(index, 1);
    renderRefPreview();
}

// ==================== 话题标签 ====================

function addTopic() {
    const input = document.getElementById('topic-input');
    const topic = input.value.trim().replace(/^#/, '');
    
    if (!topic) return;
    if (topics.includes(topic)) {
        showToast('话题已存在', 'error');
        return;
    }
    if (topics.length >= 10) {
        showToast('最多添加10个话题', 'error');
        return;
    }
    
    topics.push(topic);
    renderTopics();
    input.value = '';
}

function removeTopic(index) {
    topics.splice(index, 1);
    renderTopics();
}

function renderTopics() {
    const container = document.getElementById('topics-container');
    if (!container) return;
    
    container.innerHTML = topics.map((topic, idx) => `
        <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-50 text-red-500 rounded-full text-sm">
            #${escapeHtml(topic)}
            <button type="button" onclick="removeTopic(${idx})" class="hover:text-red-700 ml-1">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </span>
    `).join('');
}

// ==================== 分镜方案 ====================

function renderStoryboards() {
    const container = document.getElementById('storyboards-container');
    if (!container) return;
    
    container.innerHTML = '';
    
    for (let i = 0; i < currentImageCount; i++) {
        const sb = storyboards[i] || {};
        const sceneName = sb.scene_name || `场景 ${i + 1}`;
        const sceneDesc = sb.scene_description || '';
        const composition = sb.composition || '';
        const atmosphere = sb.atmosphere || '';
        const prompt = sb.prompt || '';
        
        const div = document.createElement('div');
        div.className = 'bg-gray-50 rounded-xl p-4 space-y-3';
        div.innerHTML = `
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-red-500 text-white rounded-lg flex items-center justify-center text-sm font-medium">
                    ${i + 1}
                </div>
                <input type="text" id="scene-name-${i}" value="${escapeHtml(sceneName)}"
                       class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm font-medium focus:outline-none focus:border-red-500"
                       placeholder="场景名称"
                       oninput="updateStoryboardField(${i}, 'scene_name', this.value)">
            </div>
            
            <div>
                <label class="block text-xs text-gray-500 mb-1">场景描述</label>
                <textarea id="scene-desc-${i}" rows="2" 
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-red-500 resize-none bg-white"
                          placeholder="描述这张图片的场景、人物、动作等..."
                          oninput="updateStoryboardField(${i}, 'scene_description', this.value)">${escapeHtml(sceneDesc)}</textarea>
            </div>
            
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">构图建议</label>
                    <input type="text" id="composition-${i}" value="${escapeHtml(composition)}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-red-500"
                           placeholder="拍摄角度、景别..."
                           oninput="updateStoryboardField(${i}, 'composition', this.value)">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">氛围描述</label>
                    <input type="text" id="atmosphere-${i}" value="${escapeHtml(atmosphere)}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-red-500"
                           placeholder="光线、色调、情绪..."
                           oninput="updateStoryboardField(${i}, 'atmosphere', this.value)">
                </div>
            </div>
            
            <div>
                <label class="block text-xs text-gray-500 mb-1">生图提示词</label>
                <textarea id="prompt-${i}" rows="3" 
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-red-500 resize-y bg-white font-mono text-xs"
                          placeholder="详细描述画面内容、人物、场景、构图、光线、氛围..."
                          oninput="updateStoryboardField(${i}, 'prompt', this.value)">${escapeHtml(prompt)}</textarea>
            </div>
        `;
        container.appendChild(div);
    }
}

function updateStoryboardField(index, field, value) {
    if (!storyboards[index]) {
        storyboards[index] = {};
    }
    storyboards[index][field] = value;
}

function updateStoryboard(index, value) {
    // 兼容旧代码
    if (!storyboards[index]) {
        storyboards[index] = {};
    }
    storyboards[index].scene_description = value;
}

// ==================== 第一步表单提交 ====================

// 分镜生成任务轮询
let storyboardPollingTimer = null;

async function handleStep1Submit(e) {
    e.preventDefault();
    
    const description = document.getElementById('work-description').value.trim();
    
    if (!description) {
        showToast('请输入创作需求描述', 'error');
        return;
    }
    
    const btn = document.getElementById('submit-btn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>保存中...';
    
    const workIdInput = document.getElementById('work-id').value;
    const formData = {
        id: workIdInput || undefined,
        image_count: parseInt(document.getElementById('image-count').value),
        image_ratio: document.getElementById('image-ratio').value,
        image_quality: document.getElementById('image-quality').value,
        ref_images: refImages,
        description: description,
        step: 1
    };
    
    try {
        // 第一步：保存基础数据
        const action = formData.id ? 'update_step1' : 'create';
        console.log('第一步请求:', action, formData);
        
        const res = await fetch('../../api/xiaohongshu/works.php?a=' + action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });
        const data = await res.json();
        console.log('第一步返回:', data);
        
        if (!data.success) {
            showToast(data.message || '保存失败', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
            return;
        }
        
        // 获取作品ID
        const workId = formData.id ? parseInt(formData.id) : (data.data && data.data.id ? parseInt(data.data.id) : null);
        console.log('作品ID:', workId);
        
        if (!workId) {
            showToast('获取作品ID失败', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
            return;
        }
        
        // 第二步：创建分镜生成任务（异步）
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles fa-spin mr-2"></i>AI生成中...';
        showToast('正在生成创作方案，可以离开页面，稍后回来查看', 'info');
        
        console.log('创建分镜生成任务, work_id:', workId);
        const taskRes = await fetch('../../api/xiaohongshu/task.php?a=create_storyboard', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ work_id: workId })
        });
        
        const taskText = await taskRes.text();
        console.log('创建任务原始返回:', taskText);
        
        let taskData;
        try {
            taskData = JSON.parse(taskText);
        } catch (parseErr) {
            console.error('JSON解析失败:', parseErr);
            showToast('服务器返回格式错误', 'error');
            await loadWorks();
            showPlanView(workId);
            return;
        }
        
        console.log('创建任务返回:', taskData);
        
        if (taskData.success) {
            const taskId = taskData.data.task_id;
            const status = taskData.data.status;
            
            if (status === 'completed') {
                // 任务已完成
                showToast('创作方案生成成功！', 'success');
                await loadWorks();
                showPlanView(workId);
            } else if (status === 'failed') {
                // 任务失败
                showToast(taskData.data.error_message || 'AI生成失败，请手动编辑', 'error');
                await loadWorks();
                showPlanView(workId);
            } else {
                // 任务正在执行，跳转到第二步并开始轮询
                await loadWorks();
                showPlanView(workId);
                startStoryboardPolling(taskId, workId);
            }
        } else {
            showToast(taskData.message || '创建任务失败', 'error');
            await loadWorks();
            showPlanView(workId);
        }
    } catch (e) {
        console.error('生成创作方案错误:', e);
        showToast('网络错误，请稍后重试', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// 开始轮询分镜生成任务
function startStoryboardPolling(taskId, workId) {
    // 清除之前的轮询
    if (storyboardPollingTimer) {
        clearInterval(storyboardPollingTimer);
    }
    
    // 显示生成中提示
    const container = document.getElementById('storyboards-container');
    if (container) {
        container.innerHTML = `
            <div class="text-center py-8">
                <i class="fa-solid fa-spinner fa-spin text-3xl text-red-500 mb-3"></i>
                <p class="text-gray-600">AI 正在生成创作方案...</p>
                <p class="text-gray-400 text-sm mt-1">约需 30-60 秒，可以离开页面稍后回来</p>
            </div>
        `;
    }
    
    storyboardPollingTimer = setInterval(async () => {
        try {
            const res = await fetch(`../../api/xiaohongshu/task.php?a=status&task_id=${taskId}`);
            const data = await res.json();
            
            if (data.success && data.data) {
                const task = data.data;
                
                if (task.status === 'completed') {
                    clearInterval(storyboardPollingTimer);
                    storyboardPollingTimer = null;
                    
                    showToast('创作方案生成成功！', 'success');
                    // 重新加载作品数据
                    await loadWorks();
                    loadWorkForPlan(workId);
                    
                } else if (task.status === 'failed') {
                    clearInterval(storyboardPollingTimer);
                    storyboardPollingTimer = null;
                    
                    showToast(task.error_message || 'AI生成失败，请手动编辑', 'error');
                    // 显示空的分镜编辑区
                    renderStoryboards();
                }
            }
        } catch (e) {
            console.error('轮询任务状态失败:', e);
        }
    }, 3000);
}

// ==================== 第二步表单提交 ====================

async function handleStep2Submit(e) {
    e.preventDefault();
    
    const title = document.getElementById('plan-title').value.trim();
    const content = document.getElementById('plan-content').value.trim();
    
    if (!title) {
        showToast('请输入小红书标题', 'error');
        return;
    }
    
    if (!content) {
        showToast('请输入文案内容', 'error');
        return;
    }
    
    // 检查分镜是否都填写了（检查 scene_description 或 prompt）
    for (let i = 0; i < currentImageCount; i++) {
        const sb = storyboards[i];
        if (!sb || (!sb.scene_description && !sb.prompt)) {
            showToast(`请填写第 ${i + 1} 张图片的分镜描述`, 'error');
            return;
        }
    }
    
    const btn = document.getElementById('plan-submit-btn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>保存中...';
    
    const formData = {
        id: document.getElementById('plan-work-id').value,
        title: title,
        content: content,
        topics: topics,
        storyboards: storyboards.slice(0, currentImageCount),
        step: 2
    };
    
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=update_step2', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });
        const data = await res.json();
        
        if (data.success) {
            showToast('保存成功！', 'success');
            await loadWorks();
            // 跳转到第三步：生成图片
            showGenerateView(currentWorkId);
        } else {
            showToast(data.message || '操作失败', 'error');
        }
    } catch (e) {
        showToast('操作失败，请稍后重试', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// ==================== 作品列表 ====================

async function loadWorks() {
    const loadingState = document.getElementById('loading-state');
    const worksContainer = document.getElementById('works-container');
    const emptyState = document.getElementById('empty-state');
    
    if (loadingState) loadingState.classList.remove('hidden');
    if (worksContainer) worksContainer.innerHTML = '';
    if (emptyState) emptyState.classList.add('hidden');
    
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=list');
        const data = await res.json();
        
        if (data.success) {
            works = data.data || [];
            renderWorks();
        } else {
            showToast(data.message || '加载失败', 'error');
        }
    } catch (e) {
        showToast('加载失败，请稍后重试', 'error');
    } finally {
        if (loadingState) loadingState.classList.add('hidden');
    }
}

function renderWorks() {
    const container = document.getElementById('works-container');
    const emptyState = document.getElementById('empty-state');
    
    if (!container) return;
    
    if (works.length === 0) {
        container.innerHTML = '';
        if (emptyState) emptyState.classList.remove('hidden');
        return;
    }
    
    if (emptyState) emptyState.classList.add('hidden');
    container.innerHTML = works.map(work => createWorkCard(work)).join('');
}

function createWorkCard(work) {
    const images = JSON.parse(work.images || '[]');
    const topicsList = JSON.parse(work.topics || '[]');
    const createdAt = formatTime(work.created_at);
    
    // 状态标签
    let statusHtml = '';
    if (work.step == 1) {
        statusHtml = '<span class="absolute top-2 left-2 bg-yellow-500 text-white text-xs px-2 py-0.5 rounded">草稿</span>';
    } else if (work.step == 2) {
        statusHtml = '<span class="absolute top-2 left-2 bg-blue-500 text-white text-xs px-2 py-0.5 rounded">待生成</span>';
    } else if (work.step == 3 || work.status == 'completed') {
        statusHtml = '<span class="absolute top-2 left-2 bg-green-500 text-white text-xs px-2 py-0.5 rounded">已完成</span>';
    }
    
    // 图片展示
    let imageHtml = '';
    if (images.length > 0) {
        imageHtml = `
            <div class="image-slider aspect-[4/3] bg-gray-100 rounded-t-xl relative" data-id="${work.id}">
                <div class="slides h-full">
                    ${images.map(img => `
                        <div class="slide h-full">
                            <img src="${img}" alt="" class="w-full h-full object-cover">
                        </div>
                    `).join('')}
                </div>
                ${images.length > 1 ? `
                    <div class="dots">
                        ${images.map((_, idx) => `<div class="dot ${idx === 0 ? 'active' : ''}" onclick="slideToImage(${work.id}, ${idx})"></div>`).join('')}
                    </div>
                ` : ''}
                <div class="absolute top-2 right-2 bg-black/50 text-white text-xs px-2 py-1 rounded">
                    ${images.length}张
                </div>
                ${statusHtml}
            </div>
        `;
    } else {
        imageHtml = `
            <div class="aspect-[4/3] bg-gradient-to-br from-red-50 to-pink-50 rounded-t-xl flex flex-col items-center justify-center relative">
                <i class="fa-solid fa-file-lines text-3xl text-red-300 mb-2"></i>
                <span class="text-red-400 text-sm">${work.step == 1 ? '待编辑方案' : '待生成图片'}</span>
                ${statusHtml}
            </div>
        `;
    }
    
    // 话题标签
    const topicsHtml = topicsList.length > 0 ? `
        <div class="flex flex-wrap gap-1.5 mb-3">
            ${topicsList.slice(0, 3).map(t => `<span class="topic-tag">#${escapeHtml(t)}</span>`).join('')}
            ${topicsList.length > 3 ? `<span class="text-gray-400 text-xs">+${topicsList.length - 3}</span>` : ''}
        </div>
    ` : '';
    
    // 根据步骤显示不同的编辑按钮
    let editAction;
    if (work.step == 1) {
        editAction = `showCreateView(${work.id})`;
    } else if (work.step == 2) {
        editAction = `showGenerateView(${work.id})`;
    } else {
        // step == 3 或已完成，也跳转到生成图片页面查看
        editAction = `showGenerateView(${work.id})`;
    }
    
    return `
        <div class="work-card bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            ${imageHtml}
            <div class="p-4">
                <h3 class="font-semibold text-gray-800 mb-2 line-clamp-1">${escapeHtml(work.title || '未命名作品')}</h3>
                <p class="text-gray-500 text-sm mb-3 line-clamp-2">${escapeHtml(work.description || '暂无描述')}</p>
                ${topicsHtml}
                <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                    <span class="text-gray-400 text-xs">
                        <i class="fa-regular fa-clock mr-1"></i>${createdAt}
                    </span>
                    <div class="flex items-center gap-2">
                        <button onclick="${editAction}" class="text-blue-500 hover:text-blue-600 text-sm" title="编辑">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        <button onclick="deleteWork(${work.id})" class="text-red-500 hover:text-red-600 text-sm" title="删除">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// ==================== 图片轮播 ====================

function slideToImage(workId, index) {
    const slider = document.querySelector(`.image-slider[data-id="${workId}"]`);
    if (!slider) return;
    
    const slides = slider.querySelector('.slides');
    const dots = slider.querySelectorAll('.dot');
    
    slides.style.transform = `translateX(-${index * 100}%)`;
    dots.forEach((dot, i) => dot.classList.toggle('active', i === index));
}

// ==================== 删除作品 ====================

function deleteWork(id) {
    deleteWorkId = id;
    document.getElementById('delete-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeDeleteModal() {
    document.getElementById('delete-modal').classList.add('hidden');
    document.body.style.overflow = '';
    deleteWorkId = null;
}

async function confirmDelete() {
    if (!deleteWorkId) return;
    
    const btn = document.getElementById('confirm-delete-btn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i>删除中...';
    
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: deleteWorkId })
        });
        const data = await res.json();
        
        if (data.success) {
            showToast('删除成功', 'success');
            closeDeleteModal();
            loadWorks();
        } else {
            showToast(data.message || '删除失败', 'error');
        }
    } catch (e) {
        showToast('删除失败，请稍后重试', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// ==================== 工具函数 ====================

function formatTime(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) return '刚刚';
    if (diff < 3600000) return Math.floor(diff / 60000) + '分钟前';
    if (diff < 86400000) return Math.floor(diff / 3600000) + '小时前';
    if (diff < 2592000000) return Math.floor(diff / 86400000) + '天前';
    
    return date.toLocaleDateString('zh-CN');
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// ==================== 侧边栏和菜单 ====================

document.getElementById('mobile-menu-btn')?.addEventListener('click', function() {
    document.getElementById('mobile-sidebar').classList.remove('-translate-x-full');
    document.getElementById('mobile-overlay').classList.remove('hidden');
});

function closeMobileMenu() {
    document.getElementById('mobile-sidebar').classList.add('-translate-x-full');
    document.getElementById('mobile-overlay').classList.add('hidden');
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('collapsed');
    localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
}

(function() {
    const collapsed = localStorage.getItem('sidebar_collapsed') === 'true';
    if (collapsed) {
        document.getElementById('sidebar')?.classList.add('collapsed');
    }
})();

// ==================== 联系客服 ====================

function openContactModal() {
    document.getElementById('contact-modal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeContactModal() {
    document.getElementById('contact-modal').classList.add('hidden');
    document.body.style.overflow = '';
}

function copyWechat(wechat) {
    navigator.clipboard.writeText(wechat).then(() => {
        showToast('微信号已复制', 'success');
    }).catch(() => {
        showToast('复制失败', 'error');
    });
}

// ==================== 退出登录 ====================

async function logout() {
    if (!confirm('确定要退出登录吗？')) return;
    
    try {
        const res = await fetch('../../api/auth.php?a=logout', { method: 'POST' });
        const data = await res.json();
        if (data.success) {
            window.location.href = '../../login.php';
        }
    } catch (e) {
        window.location.href = '../../login.php';
    }
}

// ==================== Toast 提示 ====================

function showToast(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500'
    };
    
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 ${colors[type]} text-white px-4 py-2 rounded-lg shadow-lg z-[100] text-sm`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s';
        setTimeout(() => toast.remove(), 300);
    }, 2000);
}

// ==================== 键盘事件 ====================

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeContactModal();
        closeDeleteModal();
    }
});

// ==================== 第三步：生成图片 ====================

// 加载作品用于生成图片
async function loadWorkForGenerate(workId) {
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=get&id=' + workId);
        const data = await res.json();
        
        if (data.success && data.data) {
            currentWork = data.data;
            currentImageCount = currentWork.image_count || 4;
            
            // 解析数据
            storyboards = JSON.parse(currentWork.storyboards || '[]');
            refImages = JSON.parse(currentWork.ref_images || '[]');
            let rawImages = JSON.parse(currentWork.images || '[]');
            
            // 过滤无效的图片值（null, "null", 空字符串等）
            generatedImages = rawImages.map(img => {
                if (!img || img === 'null' || img === '') return null;
                return img;
            });
            
            // 确保 generatedImages 数组长度正确
            while (generatedImages.length < currentImageCount) {
                generatedImages.push(null);
            }
            
            renderImageCards();
            updateCompleteButton();
            
            // 检查是否有正在执行的任务
            checkPendingTasks(workId);
        }
    } catch (e) {
        console.error('加载作品失败:', e);
        showToast('加载失败', 'error');
    }
}

// 检查正在执行的任务
async function checkPendingTasks(workId) {
    try {
        const res = await fetch(`../../api/xiaohongshu/task.php?a=status&work_id=${workId}`);
        const data = await res.json();
        
        if (data.success && data.data) {
            for (const task of data.data) {
                // 只处理图片生成任务
                if (task.task_type !== 'image') continue;
                
                const imageIndex = task.image_index;
                
                // 如果图片已经存在，跳过这个任务（可能是旧的未清理的任务）
                if (generatedImages[imageIndex] && generatedImages[imageIndex] !== null) {
                    continue;
                }
                
                if (task.status === 'pending' || task.status === 'processing') {
                    // 有正在执行的任务，更新UI并开始轮询
                    updateCardToGenerating(imageIndex);
                    startPollingTask(task.id, imageIndex);
                } else if (task.status === 'completed' && task.result_image) {
                    // 任务已完成，更新图片
                    generatedImages[imageIndex] = task.result_image;
                    updateCardToCompleted(imageIndex, task.result_image);
                }
            }
        }
    } catch (e) {
        console.error('检查任务状态失败:', e);
    }
}

// 更新卡片为生成中状态
function updateCardToGenerating(index) {
    const card = document.getElementById(`image-card-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const btn = document.getElementById(`gen-btn-${index}`);
    
    if (!card) return;
    
    const statusBadge = card.querySelector('.status-badge');
    if (statusBadge) {
        statusBadge.className = 'status-badge generating';
        statusBadge.textContent = '生成中';
    }
    
    if (cardImage) {
        cardImage.innerHTML = `
            <div class="generating">
                <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                <p>AI 生成中...</p>
                <p class="text-xs opacity-70 mt-1">约30-60秒</p>
            </div>
        `;
    }
    
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>生成中...';
    }
    
    // 禁用提示词编辑按钮
    const editBtn = card.querySelector(`button[onclick="togglePromptEdit(${index})"]`);
    if (editBtn) {
        editBtn.disabled = true;
        editBtn.classList.add('opacity-50', 'cursor-not-allowed');
    }
    
    // 禁用垫图选择
    const refSelector = document.getElementById(`ref-selector-${index}`);
    if (refSelector) {
        refSelector.classList.add('pointer-events-none', 'opacity-50');
    }
}

// 更新卡片为已完成状态
function updateCardToCompleted(index, imageUrl) {
    const card = document.getElementById(`image-card-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const btn = document.getElementById(`gen-btn-${index}`);
    
    if (!card) return;
    
    const statusBadge = card.querySelector('.status-badge');
    if (statusBadge) {
        statusBadge.className = 'status-badge completed';
        statusBadge.textContent = '已完成';
    }
    
    if (cardImage) {
        cardImage.innerHTML = `
            <img src="${imageUrl}" alt="生成的图片">
            <div class="absolute bottom-1 right-1 flex gap-1">
                <button onclick="downloadImage(${index})" class="w-6 h-6 bg-white/90 rounded flex items-center justify-center text-gray-600 hover:bg-white shadow-sm">
                    <i class="fa-solid fa-download text-xs"></i>
                </button>
                <button onclick="regenerateImage(${index})" class="w-6 h-6 bg-white/90 rounded flex items-center justify-center text-gray-600 hover:bg-white shadow-sm">
                    <i class="fa-solid fa-rotate text-xs"></i>
                </button>
            </div>
        `;
    }
    
    if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> 生成';
    }
    
    // 恢复提示词编辑按钮
    const editBtn = card.querySelector(`button[onclick="togglePromptEdit(${index})"]`);
    if (editBtn) {
        editBtn.disabled = false;
        editBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    }
    
    // 恢复垫图选择
    const refSelector = document.getElementById(`ref-selector-${index}`);
    if (refSelector) {
        refSelector.classList.remove('pointer-events-none', 'opacity-50');
    }
    
    updateCompleteButton();
    updateRefSelectorsAfterGenerate(index);
}

// 更新卡片为失败状态
function updateCardToFailed(index, errorMsg) {
    const card = document.getElementById(`image-card-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const btn = document.getElementById(`gen-btn-${index}`);
    
    if (!card) return;
    
    const statusBadge = card.querySelector('.status-badge');
    if (statusBadge) {
        statusBadge.className = 'status-badge failed';
        statusBadge.textContent = '失败';
    }
    
    if (cardImage) {
        cardImage.innerHTML = `
            <div class="placeholder">
                <i class="fa-solid fa-exclamation-circle text-red-400"></i>
                <p class="text-red-500 text-xs">${escapeHtml(errorMsg || '生成失败')}</p>
            </div>
        `;
    }
    
    if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> 重试';
    }
    
    // 恢复提示词编辑按钮
    const editBtn = card.querySelector(`button[onclick="togglePromptEdit(${index})"]`);
    if (editBtn) {
        editBtn.disabled = false;
        editBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    }
    
    // 恢复垫图选择
    const refSelector = document.getElementById(`ref-selector-${index}`);
    if (refSelector) {
        refSelector.classList.remove('pointer-events-none', 'opacity-50');
    }
}

// 轮询任务状态
let pollingTimers = {};
let pollingRetryCount = {}; // 记录每个任务的重试次数
let pollingStartTime = {}; // 记录轮询开始时间

function startPollingTask(taskId, index) {
    // 清除之前的轮询
    if (pollingTimers[index]) {
        clearInterval(pollingTimers[index]);
    }
    pollingRetryCount[index] = 0;
    pollingStartTime[index] = Date.now();
    
    pollingTimers[index] = setInterval(async () => {
        // 检查是否超过3分钟
        const elapsed = Date.now() - pollingStartTime[index];
        if (elapsed > 180000) { // 3分钟 = 180000毫秒
            clearInterval(pollingTimers[index]);
            delete pollingTimers[index];
            delete pollingRetryCount[index];
            delete pollingStartTime[index];
            
            // 超时后检查作品数据，看图片是否已生成
            await checkWorkImageAfterTimeout(index);
            return;
        }
        
        try {
            const res = await fetch(`../../api/xiaohongshu/task.php?a=status&task_id=${taskId}`);
            const data = await res.json();
            
            // 请求成功，重置重试计数
            pollingRetryCount[index] = 0;
            
            if (data.success && data.data) {
                const task = data.data;
                
                if (task.status === 'completed') {
                    clearInterval(pollingTimers[index]);
                    delete pollingTimers[index];
                    delete pollingRetryCount[index];
                    delete pollingStartTime[index];
                    
                    generatedImages[index] = task.result_image;
                    updateCardToCompleted(index, task.result_image);
                    showToast(`第${index + 1}张图片生成成功！`, 'success');
                    
                } else if (task.status === 'failed') {
                    clearInterval(pollingTimers[index]);
                    delete pollingTimers[index];
                    delete pollingRetryCount[index];
                    delete pollingStartTime[index];
                    
                    updateCardToFailed(index, task.error_message);
                    showToast(`第${index + 1}张图片生成失败`, 'error');
                }
                // pending 或 processing 状态继续轮询
            }
        } catch (e) {
            // 网络错误时增加重试计数
            pollingRetryCount[index] = (pollingRetryCount[index] || 0) + 1;
            
            // 超过20次重试（60秒）才停止
            if (pollingRetryCount[index] > 20) {
                clearInterval(pollingTimers[index]);
                delete pollingTimers[index];
                delete pollingRetryCount[index];
                delete pollingStartTime[index];
                
                // 网络错误后也检查图片是否已生成
                await checkWorkImageAfterTimeout(index);
            }
        }
    }, 3000); // 每3秒检查一次
}

// 超时后检查作品图片是否已生成
async function checkWorkImageAfterTimeout(index) {
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=get&id=' + currentWorkId);
        const data = await res.json();
        
        if (data.success && data.data) {
            const images = JSON.parse(data.data.images || '[]');
            const img = images[index];
            
            if (img && img !== 'null' && img !== '') {
                // 图片已生成
                generatedImages[index] = img;
                updateCardToCompleted(index, img);
                showToast(`第${index + 1}张图片生成成功！`, 'success');
            } else {
                // 图片未生成，标记为超时失败
                updateCardToFailed(index, '生成超时，请重试');
                showToast(`第${index + 1}张图片生成超时`, 'error');
            }
        } else {
            updateCardToFailed(index, '生成超时，请重试');
        }
    } catch (e) {
        updateCardToFailed(index, '生成超时，请重试');
    }
}

// 当服务器返回错误时，直接轮询检查作品图片（不依赖任务ID）
let imageCheckTimers = {};
let imageCheckStartTime = {};

function startImageCheckPolling(index) {
    // 清除之前的轮询
    if (imageCheckTimers[index]) {
        clearInterval(imageCheckTimers[index]);
    }
    imageCheckStartTime[index] = Date.now();
    
    showToast('服务器繁忙，正在后台检查生成状态...', 'info');
    
    imageCheckTimers[index] = setInterval(async () => {
        // 检查是否超过3分钟
        const elapsed = Date.now() - imageCheckStartTime[index];
        if (elapsed > 180000) {
            clearInterval(imageCheckTimers[index]);
            delete imageCheckTimers[index];
            delete imageCheckStartTime[index];
            
            updateCardToFailed(index, '生成超时，请重试');
            showToast(`第${index + 1}张图片生成超时`, 'error');
            return;
        }
        
        try {
            const res = await fetch('../../api/xiaohongshu/works.php?a=get&id=' + currentWorkId);
            const data = await res.json();
            
            if (data.success && data.data) {
                const images = JSON.parse(data.data.images || '[]');
                const img = images[index];
                
                if (img && img !== 'null' && img !== '') {
                    // 图片已生成
                    clearInterval(imageCheckTimers[index]);
                    delete imageCheckTimers[index];
                    delete imageCheckStartTime[index];
                    
                    generatedImages[index] = img;
                    updateCardToCompleted(index, img);
                    showToast(`第${index + 1}张图片生成成功！`, 'success');
                }
            }
        } catch (e) {
            // 网络错误，继续轮询
        }
    }, 5000); // 每5秒检查一次
}

// 设置生成模式
function setGenerateMode(mode) {
    generateMode = mode;
    
    document.getElementById('mode-manual').classList.toggle('bg-white', mode === 'manual');
    document.getElementById('mode-manual').classList.toggle('text-gray-800', mode === 'manual');
    document.getElementById('mode-manual').classList.toggle('shadow-sm', mode === 'manual');
    document.getElementById('mode-manual').classList.toggle('text-gray-500', mode !== 'manual');
    
    document.getElementById('mode-auto').classList.toggle('bg-white', mode === 'auto');
    document.getElementById('mode-auto').classList.toggle('text-gray-800', mode === 'auto');
    document.getElementById('mode-auto').classList.toggle('shadow-sm', mode === 'auto');
    document.getElementById('mode-auto').classList.toggle('text-gray-500', mode !== 'auto');
    
    document.getElementById('auto-mode-tip').classList.toggle('hidden', mode !== 'auto');
    
    // 重新渲染卡片
    renderImageCards();
}

// 渲染图片卡片
function renderImageCards() {
    const container = document.getElementById('image-cards-container');
    if (!container) return;
    
    container.innerHTML = '';
    
    for (let i = 0; i < currentImageCount; i++) {
        const sb = storyboards[i] || {};
        const sceneName = sb.scene_name || `场景 ${i + 1}`;
        const sceneDesc = sb.scene_description || '';
        const prompt = sb.prompt || '';
        const generatedImg = generatedImages[i];
        
        // 状态判断
        let status = 'pending';
        let statusText = '待生成';
        if (generatedImg) {
            status = 'completed';
            statusText = '已完成';
        }
        
        const card = document.createElement('div');
        card.className = 'image-card';
        card.id = `image-card-${i}`;
        
        card.innerHTML = `
            <div class="card-header">
                <div class="flex items-center gap-1">
                    <span class="font-bold text-gray-800">第${i + 1}张</span>
                    <button onclick="moveImageCard(${i}, -1)" class="text-gray-400 hover:text-gray-600 text-xs ${i === 0 ? 'opacity-30 cursor-not-allowed' : ''}" ${i === 0 ? 'disabled' : ''}>
                        <i class="fa-solid fa-arrow-up"></i>
                    </button>
                    <button onclick="moveImageCard(${i}, 1)" class="text-gray-400 hover:text-gray-600 text-xs ${i === currentImageCount - 1 ? 'opacity-30 cursor-not-allowed' : ''}" ${i === currentImageCount - 1 ? 'disabled' : ''}>
                        <i class="fa-solid fa-arrow-down"></i>
                    </button>
                </div>
                <span class="status-badge ${status}" style="font-size:10px;padding:2px 6px;">${statusText}</span>
            </div>
            
            <div class="card-image" id="card-image-${i}">
                ${generatedImg ? `
                    <img src="${generatedImg}" alt="生成的图片">
                    <div class="absolute bottom-1 right-1 flex gap-1">
                        <button onclick="downloadImage(${i})" class="w-6 h-6 bg-white/90 rounded flex items-center justify-center text-gray-600 hover:bg-white shadow-sm">
                            <i class="fa-solid fa-download text-xs"></i>
                        </button>
                        <button onclick="regenerateImage(${i})" class="w-6 h-6 bg-white/90 rounded flex items-center justify-center text-gray-600 hover:bg-white shadow-sm">
                            <i class="fa-solid fa-rotate text-xs"></i>
                        </button>
                    </div>
                ` : `
                    <div class="placeholder">
                        <i class="fa-regular fa-image"></i>
                        <p>${escapeHtml(sceneDesc.substring(0, 30))}${sceneDesc.length > 30 ? '...' : ''}</p>
                    </div>
                `}
            </div>
            
            <div class="card-body">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-gray-500 text-xs flex items-center gap-1">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> 提示词
                    </span>
                    <button onclick="togglePromptEdit(${i})" class="text-blue-500 text-xs hover:text-blue-600">编辑</button>
                </div>
                <div class="prompt-box" id="prompt-display-${i}">${escapeHtml(prompt.substring(0, 80))}${prompt.length > 80 ? '...' : ''}</div>
                <textarea id="prompt-edit-${i}" class="hidden w-full border border-gray-200 rounded px-2 py-1 text-xs mt-1 resize-none" rows="3"
                          onblur="savePromptEdit(${i})">${escapeHtml(prompt)}</textarea>
                
                ${generateMode === 'manual' ? `
                    <div class="mt-2">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-gray-500 text-xs">垫图：</span>
                            <span class="text-gray-400 text-xs" id="ref-count-${i}">${getSelectedRefCount(i)}/5</span>
                        </div>
                        <div class="ref-selector" id="ref-selector-${i}">
                            ${renderRefSelector(i)}
                        </div>
                    </div>
                ` : ''}
                
                <button onclick="generateSingleImage(${i})" id="gen-btn-${i}" 
                        class="gen-btn bg-gradient-to-r from-green-600 to-emerald-600 text-white font-medium hover:from-green-700 hover:to-emerald-700 transition-all flex items-center justify-center gap-1">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    生成
                </button>
            </div>
        `;
        
        container.appendChild(card);
    }
}

// 渲染参考图选择器
function renderRefSelector(cardIndex) {
    let html = '';
    
    // 上传的参考图
    refImages.forEach((img, idx) => {
        const isSelected = isRefSelected(cardIndex, 'ref', idx);
        html += `
            <div class="ref-item ${isSelected ? 'selected' : ''}" data-type="ref" data-index="${idx}" onclick="toggleRefSelection(${cardIndex}, 'ref', ${idx})" title="参考图${idx + 1}">
                <img src="${img}" alt="参考图${idx + 1}">
            </div>
        `;
    });
    
    // 已生成的图片（包括所有已生成的，不排除当前卡片，让用户可以选择任意已生成的图）
    generatedImages.forEach((img, idx) => {
        if (img) {
            const isSelected = isRefSelected(cardIndex, 'gen', idx);
            html += `
                <div class="ref-item ${isSelected ? 'selected' : ''}" data-type="gen" data-index="${idx}" onclick="toggleRefSelection(${cardIndex}, 'gen', ${idx})" title="生成图${idx + 1}">
                    <img src="${img}" alt="生成图${idx + 1}">
                </div>
            `;
        }
    });
    
    if (!html) {
        html = '<span class="text-gray-400 text-xs">暂无可选参考图</span>';
    }
    
    return html;
}

// 参考图选择状态存储
let refSelections = {}; // { cardIndex: [{type: 'ref'|'gen', index: number}] }

function isRefSelected(cardIndex, type, index) {
    const selections = refSelections[cardIndex] || [];
    return selections.some(s => s.type === type && s.index === index);
}

function toggleRefSelection(cardIndex, type, index) {
    if (!refSelections[cardIndex]) {
        refSelections[cardIndex] = [];
    }
    
    const selections = refSelections[cardIndex];
    const existingIdx = selections.findIndex(s => s.type === type && s.index === index);
    
    // 直接通过 data 属性查找被点击的元素
    const selector = document.getElementById(`ref-selector-${cardIndex}`);
    const clickedItem = selector ? selector.querySelector(`.ref-item[data-type="${type}"][data-index="${index}"]`) : null;
    
    if (existingIdx >= 0) {
        // 取消选择
        selections.splice(existingIdx, 1);
        if (clickedItem) {
            clickedItem.classList.remove('selected');
        }
    } else {
        // 添加选择
        if (selections.length >= 5) {
            showToast('最多选择5张参考图', 'error');
            return;
        }
        selections.push({ type, index });
        if (clickedItem) {
            clickedItem.classList.add('selected');
        }
    }
    
    // 只更新计数，不重新渲染
    const countEl = document.getElementById(`ref-count-${cardIndex}`);
    if (countEl) {
        countEl.textContent = `${selections.length}/5`;
    }
}

function getSelectedRefCount(cardIndex) {
    return (refSelections[cardIndex] || []).length;
}

// 生成图片后只更新其他卡片的参考图选择器（不重新渲染整个卡片）
function updateRefSelectorsAfterGenerate(generatedIndex) {
    // 只在手动模式下更新参考图选择器
    if (generateMode !== 'manual') return;
    
    for (let i = 0; i < currentImageCount; i++) {
        if (i === generatedIndex) continue; // 跳过刚生成的卡片
        
        const selector = document.getElementById(`ref-selector-${i}`);
        if (selector) {
            selector.innerHTML = renderRefSelector(i);
        }
    }
}

// 获取选中的参考图URL列表
function getSelectedRefUrls(cardIndex) {
    const selections = refSelections[cardIndex] || [];
    return selections.map(s => {
        if (s.type === 'ref') {
            return refImages[s.index];
        } else {
            return generatedImages[s.index];
        }
    }).filter(Boolean);
}

// 切换提示词编辑
function togglePromptEdit(index) {
    const display = document.getElementById(`prompt-display-${index}`);
    const edit = document.getElementById(`prompt-edit-${index}`);
    
    if (edit.classList.contains('hidden')) {
        display.classList.add('hidden');
        edit.classList.remove('hidden');
        edit.focus();
    } else {
        savePromptEdit(index);
    }
}

function savePromptEdit(index) {
    const display = document.getElementById(`prompt-display-${index}`);
    const edit = document.getElementById(`prompt-edit-${index}`);
    const newPrompt = edit.value.trim();
    
    // 更新 storyboards
    if (storyboards[index]) {
        storyboards[index].prompt = newPrompt;
    }
    
    // 更新显示
    display.textContent = newPrompt.substring(0, 150) + (newPrompt.length > 150 ? '...' : '');
    display.classList.remove('hidden');
    edit.classList.add('hidden');
}

// 生成单张图片
async function generateSingleImage(index) {
    const btn = document.getElementById(`gen-btn-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const card = document.getElementById(`image-card-${index}`);
    
    // 调试：打印当前选择状态
    console.log('=== 生成图片调试 ===');
    console.log('当前模式:', generateMode);
    console.log('refSelections:', JSON.stringify(refSelections));
    console.log('refImages:', refImages);
    console.log('generatedImages:', generatedImages);
    
    // 获取参考图
    let selectedRefs = [];
    if (generateMode === 'manual') {
        selectedRefs = getSelectedRefUrls(index);
        console.log('手动模式 - 卡片', index, '选中的参考图:', selectedRefs);
    } else {
        // 自动模式：第一张用上传的参考图，后续用前一张生成的图
        if (index === 0 && refImages.length > 0) {
            selectedRefs = [refImages[0]];
        } else if (index > 0 && generatedImages[index - 1]) {
            selectedRefs = [generatedImages[index - 1]];
        }
        console.log('自动模式 - 卡片', index, '参考图:', selectedRefs);
    }
    
    // 获取提示词
    const prompt = storyboards[index]?.prompt || '';
    
    if (!prompt) {
        showToast('请先填写生成提示词', 'error');
        return;
    }
    
    // 更新UI状态为生成中
    updateCardToGenerating(index);
    
    const requestData = {
        work_id: currentWorkId,
        index: index,
        prompt: prompt,
        ref_images: selectedRefs,
        ratio: currentWork.image_ratio || '3:4',
        quality: currentWork.image_quality || '1k'
    };
    
    console.log('生成图片请求:', requestData);
    console.log('ref_images 数量:', selectedRefs.length);
    
    try {
        // 使用任务系统
        const res = await fetch('../../api/xiaohongshu/task.php?a=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(requestData)
        });
        
        const resText = await res.text();
        
        // 检查是否是 HTML 错误页面
        if (resText.trim().startsWith('<')) {
            console.warn('服务器返回HTML，可能是超时或错误，开始轮询检查...');
            // 服务器可能超时但任务仍在执行，开始轮询检查作品图片
            startImageCheckPolling(index);
            return;
        }
        
        let data;
        try {
            data = JSON.parse(resText);
        } catch (parseErr) {
            console.error('JSON解析失败:', parseErr);
            // 解析失败也开始轮询检查
            startImageCheckPolling(index);
            return;
        }
        
        console.log('创建任务返回:', data);
        
        // 打印调试信息
        if (data.debug) {
            console.log('=== 任务调试信息 ===');
            console.log('任务ID:', data.debug.task_id);
            console.log('作品ID:', data.debug.work_id);
            console.log('图片索引:', data.debug.index);
            console.log('提示词长度:', data.debug.prompt_length);
            console.log('提示词预览:', data.debug.prompt_preview);
            console.log('参考图数量:', data.debug.ref_images_count);
            console.log('参考图列表:', data.debug.ref_images);
            console.log('图片比例:', data.debug.ratio);
            console.log('图片质量:', data.debug.quality);
            console.log('服务器 __DIR__:', data.debug.__DIR__);
        }
        
        // 打印任务执行调试信息
        if (data.task_debug) {
            console.log('=== 参考图处理调试 ===');
            console.log('消息内容数量:', data.task_debug.message_content_count);
            if (data.task_debug.ref_images_debug) {
                data.task_debug.ref_images_debug.forEach((item, idx) => {
                    console.log(`参考图 ${idx + 1}:`, {
                        '原始路径': item.original,
                        '类型': item.type,
                        '本地路径': item.local_path,
                        '文件存在': item.exists,
                        '已添加': item.added,
                        'base64长度': item.base64_length
                    });
                });
            }
        }
        console.log('====================');
        
        if (data.success) {
            const taskId = data.data.task_id;
            const status = data.data.status;
            
            if (status === 'completed' && data.data.result_image) {
                // 任务已完成（同步执行成功）
                generatedImages[index] = data.data.result_image;
                updateCardToCompleted(index, data.data.result_image);
                showToast('图片生成成功！', 'success');
            } else if (status === 'failed') {
                // 任务失败
                updateCardToFailed(index, data.data.error_message);
                showToast(data.data.error_message || '生成失败', 'error');
            } else {
                // 任务正在执行，开始轮询
                startPollingTask(taskId, index);
            }
        } else {
            throw new Error(data.message || '创建任务失败');
        }
    } catch (e) {
        console.error('生成图片失败:', e);
        showToast(e.message || '生成失败，请重试', 'error');
        updateCardToFailed(index, e.message);
    }
}

// 重新生成图片
function regenerateImage(index) {
    generateSingleImage(index);
}

// 自动生成全部图片
async function startAutoGenerate() {
    const btn = document.getElementById('auto-generate-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>自动生成中...';
    
    try {
        for (let i = 0; i < currentImageCount; i++) {
            // 检查是否已生成
            if (generatedImages[i]) continue;
            
            await generateSingleImage(i);
            
            // 等待一下再生成下一张
            if (i < currentImageCount - 1) {
                await new Promise(resolve => setTimeout(resolve, 1000));
            }
        }
        
        showToast('全部图片生成完成！', 'success');
    } catch (e) {
        console.error('自动生成失败:', e);
        showToast('自动生成中断，请手动继续', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-play mr-2"></i>开始自动生成全部图片';
    }
}

// 下载图片
function downloadImage(index) {
    const url = generatedImages[index];
    if (!url) return;
    
    const a = document.createElement('a');
    a.href = url;
    a.download = `xiaohongshu_${currentWorkId}_${index + 1}.png`;
    a.click();
}

// 移动图片卡片顺序
function moveImageCard(index, direction) {
    const newIndex = index + direction;
    if (newIndex < 0 || newIndex >= currentImageCount) return;
    
    // 交换 storyboards
    [storyboards[index], storyboards[newIndex]] = [storyboards[newIndex], storyboards[index]];
    
    // 交换 generatedImages
    [generatedImages[index], generatedImages[newIndex]] = [generatedImages[newIndex], generatedImages[index]];
    
    // 重新渲染
    renderImageCards();
}

// 更新完成按钮状态
function updateCompleteButton() {
    const btn = document.getElementById('complete-btn');
    const completedCount = generatedImages.filter(Boolean).length;
    
    if (completedCount === currentImageCount) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check mr-2"></i>完成作品';
    } else {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-check mr-2"></i>完成作品 (${completedCount}/${currentImageCount})`;
    }
}

// 完成作品
async function completeWork() {
    const btn = document.getElementById('complete-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i>保存中...';
    
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=complete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: currentWorkId,
                images: generatedImages,
                storyboards: storyboards
            })
        });
        
        const data = await res.json();
        
        if (data.success) {
            showToast('作品已完成！', 'success');
            await loadWorks();
            showListView();
        } else {
            throw new Error(data.message || '保存失败');
        }
    } catch (e) {
        console.error('完成作品失败:', e);
        showToast(e.message || '保存失败', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check mr-2"></i>完成作品';
    }
}
