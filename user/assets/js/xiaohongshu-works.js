/**
 * 小红书 - 作品管理模块
 * 包含：作品列表、创建、编辑、删除、参考图上传、话题标签、分镜方案
 * 依赖：xiaohongshu-core.js
 */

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

// 分镜折叠状态
let storyboardsCollapsed = false;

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
        div.className = 'storyboard-card bg-gray-50 rounded-xl overflow-hidden' + (storyboardsCollapsed ? ' collapsed' : '');
        div.id = `storyboard-card-${i}`;
        div.innerHTML = `
            <div class="flex items-center gap-3 p-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleStoryboard(${i})">
                <div class="w-8 h-8 bg-red-500 text-white rounded-lg flex items-center justify-center text-sm font-medium flex-shrink-0">
                    ${i + 1}
                </div>
                <input type="text" id="scene-name-${i}" value="${escapeHtml(sceneName)}"
                       class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm font-medium focus:outline-none focus:border-red-500 bg-white"
                       placeholder="场景名称"
                       onclick="event.stopPropagation()"
                       oninput="updateStoryboardField(${i}, 'scene_name', this.value)">
                <i class="fa-solid fa-chevron-down collapse-icon text-gray-400 text-sm"></i>
            </div>
            
            <div class="storyboard-content">
                <div class="px-4 pb-4 space-y-3">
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
                </div>
            </div>
        `;
        container.appendChild(div);
    }
    
    updateToggleAllButton();
}

// 切换单个分镜的展开/收缩
function toggleStoryboard(index) {
    const card = document.getElementById(`storyboard-card-${index}`);
    if (card) {
        card.classList.toggle('collapsed');
        updateToggleAllButton();
    }
}

// 切换全部分镜的展开/收缩
function toggleAllStoryboards() {
    const cards = document.querySelectorAll('.storyboard-card');
    const allCollapsed = Array.from(cards).every(card => card.classList.contains('collapsed'));
    
    storyboardsCollapsed = !allCollapsed;
    
    cards.forEach(card => {
        if (storyboardsCollapsed) {
            card.classList.add('collapsed');
        } else {
            card.classList.remove('collapsed');
        }
    });
    
    updateToggleAllButton();
}

// 更新全部展开/收缩按钮状态
function updateToggleAllButton() {
    const cards = document.querySelectorAll('.storyboard-card');
    const allCollapsed = Array.from(cards).every(card => card.classList.contains('collapsed'));
    
    const icon = document.getElementById('toggle-all-icon');
    const text = document.getElementById('toggle-all-text');
    
    if (icon && text) {
        if (allCollapsed) {
            icon.className = 'fa-solid fa-expand-alt';
            text.textContent = '展开全部';
        } else {
            icon.className = 'fa-solid fa-compress-alt';
            text.textContent = '收起全部';
        }
    }
}

function updateStoryboardField(index, field, value) {
    if (!storyboards[index]) {
        storyboards[index] = {};
    }
    storyboards[index][field] = value;
}

function updateStoryboard(index, value) {
    if (!storyboards[index]) {
        storyboards[index] = {};
    }
    storyboards[index].scene_description = value;
}

// ==================== 加载作品数据 ====================

async function loadWorkForEdit(workId) {
    const work = works.find(w => w.id == workId);
    if (!work) return;
    
    document.getElementById('work-id').value = work.id;
    document.getElementById('image-count').value = work.image_count || 4;
    document.getElementById('work-description').value = work.description || '';
    updateDescCount();
    refImages = JSON.parse(work.ref_images || '[]');
    renderRefPreview();
    
    const ratio = work.image_ratio || '3:4';
    document.querySelectorAll('.ratio-option').forEach(el => {
        el.classList.toggle('selected', el.dataset.ratio === ratio);
    });
    document.getElementById('image-ratio').value = ratio;
    
    const quality = work.image_quality || '1k';
    document.querySelectorAll('.quality-option').forEach(el => {
        el.classList.toggle('selected', el.dataset.quality === quality);
    });
    document.getElementById('image-quality').value = quality;
    
    const nextStepBtn = document.getElementById('next-step-btn');
    if (nextStepBtn) {
        if (work.step >= 2) {
            nextStepBtn.classList.remove('hidden');
        } else {
            nextStepBtn.classList.add('hidden');
        }
    }
}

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
            
            let rawStoryboards = JSON.parse(work.storyboards || '[]');
            storyboards = [];
            
            for (let i = 0; i < currentImageCount; i++) {
                if (i < rawStoryboards.length) {
                    const sb = rawStoryboards[i];
                    if (typeof sb === 'object' && sb !== null) {
                        storyboards.push(sb);
                    } else {
                        storyboards.push({ scene_description: sb || '' });
                    }
                } else {
                    storyboards.push({ scene_description: '' });
                }
            }
            
            renderStoryboards();
            
            if (rawStoryboards.length === 0 || !rawStoryboards[0]) {
                checkStoryboardTask(workId);
            }
        }
    } catch (e) {
        console.error('加载作品失败:', e);
        showToast('加载失败', 'error');
    }
}

async function checkStoryboardTask(workId) {
    try {
        const res = await fetch(`../../api/xiaohongshu/task.php?a=status&work_id=${workId}&type=storyboard`);
        const data = await res.json();
        
        if (data.success && data.data && data.data.length > 0) {
            const latestTask = data.data[0];
            
            if (latestTask.status === 'pending' || latestTask.status === 'processing') {
                startStoryboardPolling(latestTask.id, workId);
            }
        }
    } catch (e) {
        console.error('检查分镜任务失败:', e);
    }
}

// ==================== 第一步表单提交 ====================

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
        const action = formData.id ? 'update_step1' : 'create';
        
        const res = await fetch('../../api/xiaohongshu/works.php?a=' + action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });
        const data = await res.json();
        
        if (!data.success) {
            showToast(data.message || '保存失败', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
            return;
        }
        
        const workId = formData.id ? parseInt(formData.id) : (data.data && data.data.id ? parseInt(data.data.id) : null);
        
        if (!workId) {
            showToast('获取作品ID失败', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
            return;
        }
        
        btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles fa-spin mr-2"></i>AI生成中...';
        showToast('正在生成创作方案，可以离开页面，稍后回来查看', 'info');
        
        // 如果是编辑已有作品，传 regenerate: true 表示重新生成
        const isRegenerate = !!formData.id;
        
        const taskRes = await fetch('../../api/xiaohongshu/task.php?a=create_storyboard', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ work_id: workId, regenerate: isRegenerate })
        });
        
        const taskText = await taskRes.text();
        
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
        
        if (taskData.success) {
            const taskId = taskData.data.task_id;
            const status = taskData.data.status;
            
            if (status === 'completed') {
                showToast('创作方案生成成功！', 'success');
                await loadWorks();
                showPlanView(workId);
            } else if (status === 'failed') {
                showToast(taskData.data.error_message || 'AI生成失败，请手动编辑', 'error');
                await loadWorks();
                showPlanView(workId);
            } else {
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

function startStoryboardPolling(taskId, workId) {
    if (storyboardPollingTimer) {
        clearInterval(storyboardPollingTimer);
    }
    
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
                    await loadWorks();
                    loadWorkForPlan(workId);
                    
                } else if (task.status === 'failed') {
                    clearInterval(storyboardPollingTimer);
                    storyboardPollingTimer = null;
                    
                    showToast(task.error_message || 'AI生成失败，请手动编辑', 'error');
                    renderStoryboards();
                }
            }
        } catch (e) {
            console.error('轮询任务状态失败:', e);
        }
    }, 8000); // 每8秒检查一次分镜生成状态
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
    
    // 初始化滑动功能
    setTimeout(() => {
        if (typeof initSliders === 'function') {
            initSliders();
        }
        // 初始化懒加载
        if (window.LazyLoad) {
            window.LazyLoad.init();
        }
    }, 100);
}

function createWorkCard(work) {
    const images = JSON.parse(work.images || '[]');
    const topicsList = JSON.parse(work.topics || '[]');
    const createdAt = formatTime(work.created_at);
    
    let statusHtml = '';
    if (work.step == 1) {
        statusHtml = '<span class="absolute top-2 left-2 bg-yellow-500 text-white text-xs px-2 py-0.5 rounded">草稿</span>';
    } else if (work.step == 2) {
        statusHtml = '<span class="absolute top-2 left-2 bg-blue-500 text-white text-xs px-2 py-0.5 rounded">待生成</span>';
    } else if (work.step == 3 || work.status == 'completed') {
        statusHtml = '<span class="absolute top-2 left-2 bg-green-500 text-white text-xs px-2 py-0.5 rounded">已完成</span>';
    }
    
    // 占位图
    const placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"%3E%3Crect fill="%23f3f4f6" width="100" height="100"/%3E%3C/svg%3E';
    
    let imageHtml = '';
    if (images.length > 0) {
        imageHtml = `
            <div class="image-slider aspect-[4/3] bg-gray-100 rounded-t-xl relative" data-id="${work.id}">
                <div class="slides h-full">
                    ${images.map((img, idx) => `
                        <div class="slide h-full">
                            <img src="${idx === 0 ? img : placeholder}" ${idx > 0 ? `data-src="${img}"` : ''} alt="" class="w-full h-full object-cover ${idx > 0 ? 'lazy-img' : ''}">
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
    
    const topicsHtml = topicsList.length > 0 ? `
        <div class="flex items-center gap-1.5 mb-3 overflow-hidden">
            <div class="flex items-center gap-1.5 min-w-0 overflow-hidden">
                ${topicsList.slice(0, 2).map(t => `<span class="topic-tag whitespace-nowrap text-ellipsis overflow-hidden max-w-[80px]">#${escapeHtml(t)}</span>`).join('')}
            </div>
            ${topicsList.length > 2 ? `<span class="text-gray-400 text-xs whitespace-nowrap flex-shrink-0">+${topicsList.length - 2}</span>` : ''}
        </div>
    ` : '';
    
    let editAction;
    if (work.step == 1) {
        editAction = `showCreateView(${work.id})`;
    } else if (work.step == 2) {
        editAction = `showGenerateView(${work.id})`;
    } else {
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
    
    // 更新状态
    if (sliderStates[workId]) {
        sliderStates[workId].currentIndex = index;
    }
    
    slides.style.transform = `translateX(-${index * 100}%)`;
    dots.forEach((dot, i) => dot.classList.toggle('active', i === index));
    
    // 加载当前图片（如果是懒加载图片）
    const currentSlide = slides.children[index];
    if (currentSlide) {
        const img = currentSlide.querySelector('img[data-src]');
        if (img && window.LazyLoad) {
            // 手动触发加载
            const src = img.dataset.src;
            if (src) {
                img.src = src;
                img.removeAttribute('data-src');
                img.classList.remove('lazy-img', 'lazy-loading');
                img.classList.add('lazy-loaded');
            }
        }
    }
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
