/**
 * 小红书 - 图片生成模块
 * 包含：第三步生成图片、任务轮询、参考图选择、图片卡片管理
 * 依赖：xiaohongshu-core.js
 */

// ==================== 加载作品用于生成图片 ====================

async function loadWorkForGenerate(workId) {
    try {
        // 添加时间戳避免缓存
        const timestamp = Date.now();
        const res = await fetch(`../../api/xiaohongshu/works.php?a=get&id=${workId}&_t=${timestamp}`);
        const data = await res.json();
        
        if (data.success && data.data) {
            currentWork = data.data;
            currentImageCount = currentWork.image_count || 4;
            
            // 从数据库加载最新的 storyboards
            storyboards = JSON.parse(currentWork.storyboards || '[]');
            refImages = JSON.parse(currentWork.ref_images || '[]');
            let rawImages = JSON.parse(currentWork.images || '[]');
            
            generatedImages = rawImages.map(img => {
                if (!img || img === 'null' || img === '') return null;
                return img;
            });
            
            while (generatedImages.length < currentImageCount) {
                generatedImages.push(null);
            }
            
            // 确保 storyboards 数组长度与 currentImageCount 一致
            while (storyboards.length < currentImageCount) {
                storyboards.push({});
            }
            
            renderImageCards();
            updateCompleteButton();
            checkPendingTasks(workId);
        }
    } catch (e) {
        console.error('加载作品失败:', e);
        showToast('加载失败', 'error');
    }
}

// ==================== 检查正在执行的任务 ====================

async function checkPendingTasks(workId) {
    try {
        // 只查询 pending/processing 状态的任务
        const res = await fetch(`../../api/xiaohongshu/task.php?a=status&work_id=${workId}&execute=0`);
        const text = await res.text();
        
        // 检查是否是HTML错误
        if (text.trim().startsWith('<')) {
            console.error('服务器返回HTML错误:', text.substring(0, 200));
            return;
        }
        
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error('JSON解析失败:', text.substring(0, 200));
            return;
        }
        
        if (data.success && data.data) {
            for (const task of data.data) {
                if (task.task_type !== 'image') continue;
                
                const imageIndex = task.image_index;
                
                // 后端只返回 pending/processing 的任务，所以这里都显示"生成中"
                generatedImages[imageIndex] = null;
                updateCardToGenerating(imageIndex);
                startPollingTask(task.id, imageIndex);
            }
        }
    } catch (e) {
        console.error('检查任务状态失败:', e);
    }
}


// ==================== 卡片状态更新 ====================

function updateCardToGenerating(index) {
    const card = document.getElementById(`image-card-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const btnContainer = document.getElementById(`btn-container-${index}`);
    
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
    
    // 更新按钮为生成中状态
    if (btnContainer) {
        btnContainer.innerHTML = `
            <button disabled class="w-full py-2 px-3 bg-gray-100 text-gray-400 rounded-lg text-xs font-medium flex items-center justify-center gap-1 cursor-not-allowed">
                <i class="fa-solid fa-spinner fa-spin"></i> 生成中...
            </button>
        `;
    }
    
    const editBtn = card.querySelector(`button[onclick="togglePromptEdit(${index})"]`);
    if (editBtn) {
        editBtn.disabled = true;
        editBtn.classList.add('opacity-50', 'cursor-not-allowed');
    }
    
    const refSelector = document.getElementById(`ref-selector-${index}`);
    if (refSelector) {
        refSelector.classList.add('pointer-events-none', 'opacity-50');
    }
}

function updateCardToCompleted(index, imageUrl) {
    const card = document.getElementById(`image-card-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const btnContainer = document.getElementById(`btn-container-${index}`);
    
    if (!card) return;
    
    const statusBadge = card.querySelector('.status-badge');
    if (statusBadge) {
        statusBadge.className = 'status-badge completed';
        statusBadge.textContent = '已完成';
    }
    
    if (cardImage) {
        cardImage.innerHTML = `
            <img src="${imageUrl}" alt="生成的图片" onclick="openImagePreview('${imageUrl}', ${index})" class="cursor-pointer hover:opacity-90 transition-opacity">
        `;
    }
    
    // 更新按钮为重绘和下载两个按钮
    if (btnContainer) {
        btnContainer.innerHTML = `
            <button onclick="regenerateImage(${index})" class="flex-1 py-2 px-3 border border-gray-200 text-gray-600 rounded-lg text-xs font-medium hover:bg-gray-50 transition-colors flex items-center justify-center gap-1">
                <i class="fa-solid fa-rotate"></i> 重绘
            </button>
            <button onclick="downloadImage(${index})" class="flex-1 py-2 px-3 border border-gray-200 text-gray-600 rounded-lg text-xs font-medium hover:bg-gray-50 transition-colors flex items-center justify-center gap-1">
                <i class="fa-solid fa-download"></i> 下载
            </button>
        `;
    }
    
    const editBtn = card.querySelector(`button[onclick="togglePromptEdit(${index})"]`);
    if (editBtn) {
        editBtn.disabled = false;
        editBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    }
    
    const refSelector = document.getElementById(`ref-selector-${index}`);
    if (refSelector) {
        refSelector.classList.remove('pointer-events-none', 'opacity-50');
    }
    
    updateCompleteButton();
    updateRefSelectorsAfterGenerate(index);
}

function updateCardToFailed(index, errorMsg) {
    const card = document.getElementById(`image-card-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const btnContainer = document.getElementById(`btn-container-${index}`);
    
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
    
    // 恢复生成按钮
    if (btnContainer) {
        btnContainer.innerHTML = `
            <button onclick="generateSingleImage(${index})" class="w-full py-2 px-3 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg text-xs font-medium hover:from-green-700 hover:to-emerald-700 transition-all flex items-center justify-center gap-1">
                <i class="fa-solid fa-wand-magic-sparkles"></i> 重试
            </button>
        `;
    }
    
    const editBtn = card.querySelector(`button[onclick="togglePromptEdit(${index})"]`);
    if (editBtn) {
        editBtn.disabled = false;
        editBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    }
    
    const refSelector = document.getElementById(`ref-selector-${index}`);
    if (refSelector) {
        refSelector.classList.remove('pointer-events-none', 'opacity-50');
    }
}


// ==================== 任务轮询 ====================

function startPollingTask(taskId, index) {
    if (pollingTimers[index]) {
        clearInterval(pollingTimers[index]);
    }
    pollingRetryCount[index] = 0;
    pollingStartTime[index] = Date.now();
    
    pollingTimers[index] = setInterval(async () => {
        const elapsed = Date.now() - pollingStartTime[index];
        if (elapsed > 360000) { // 6分钟超时（与后端保持一致）
            clearInterval(pollingTimers[index]);
            delete pollingTimers[index];
            delete pollingRetryCount[index];
            delete pollingStartTime[index];
            
            await checkWorkImageAfterTimeout(index);
            return;
        }
        
        try {
            const res = await fetch(`../../api/xiaohongshu/task.php?a=status&task_id=${taskId}`);
            const text = await res.text();
            
            // 检查是否是HTML错误
            if (text.trim().startsWith('<')) {
                console.error('轮询返回HTML错误:', text.substring(0, 200));
                pollingRetryCount[index] = (pollingRetryCount[index] || 0) + 1;
                if (pollingRetryCount[index] > 20) {
                    clearInterval(pollingTimers[index]);
                    delete pollingTimers[index];
                    await checkWorkImageAfterTimeout(index);
                }
                return;
            }
            
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('轮询JSON解析失败:', text.substring(0, 200));
                return;
            }
            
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
            }
        } catch (e) {
            console.error('轮询任务状态失败:', e);
            pollingRetryCount[index] = (pollingRetryCount[index] || 0) + 1;
            
            if (pollingRetryCount[index] > 20) {
                clearInterval(pollingTimers[index]);
                delete pollingTimers[index];
                delete pollingRetryCount[index];
                delete pollingStartTime[index];
                
                await checkWorkImageAfterTimeout(index);
            }
        }
    }, 8000); // 每8秒检查一次图片是否生成任务状态
}

async function checkWorkImageAfterTimeout(index) {
    try {
        const res = await fetch('../../api/xiaohongshu/works.php?a=get&id=' + currentWorkId);
        const data = await res.json();
        
        if (data.success && data.data) {
            const images = JSON.parse(data.data.images || '[]');
            const img = images[index];
            
            if (img && img !== 'null' && img !== '') {
                generatedImages[index] = img;
                updateCardToCompleted(index, img);
                showToast(`第${index + 1}张图片生成成功！`, 'success');
            } else {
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

function startImageCheckPolling(index) {
    if (imageCheckTimers[index]) {
        clearInterval(imageCheckTimers[index]);
    }
    imageCheckStartTime[index] = Date.now();
    
    showToast('服务器繁忙，正在后台检查生成状态...', 'info');
    
    imageCheckTimers[index] = setInterval(async () => {
        const elapsed = Date.now() - imageCheckStartTime[index];
        if (elapsed > 360000) { // 6分钟超时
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
    }, 8000); // 每8秒检查一次
}


// ==================== 生成模式 ====================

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
    
    renderImageCards();
    
    // 切换模式后，检查正在执行的任务并更新卡片状态
    checkPendingTasks(currentWorkId);
}

// ==================== 渲染图片卡片 ====================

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
                    <img src="${generatedImg}" alt="生成的图片" onclick="openImagePreview('${generatedImg}', ${i})" class="cursor-pointer hover:opacity-90 transition-opacity">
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
                
                <div id="btn-container-${i}" class="mt-3 flex gap-2">
                    ${generatedImg ? `
                        <button onclick="regenerateImage(${i})" class="flex-1 py-2 px-3 border border-gray-200 text-gray-600 rounded-lg text-xs font-medium hover:bg-gray-50 transition-colors flex items-center justify-center gap-1">
                            <i class="fa-solid fa-rotate"></i> 重绘
                        </button>
                        <button onclick="downloadImage(${i})" class="flex-1 py-2 px-3 border border-gray-200 text-gray-600 rounded-lg text-xs font-medium hover:bg-gray-50 transition-colors flex items-center justify-center gap-1">
                            <i class="fa-solid fa-download"></i> 下载
                        </button>
                    ` : `
                        <button onclick="generateSingleImage(${i})" class="w-full py-2 px-3 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg text-xs font-medium hover:from-green-700 hover:to-emerald-700 transition-all flex items-center justify-center gap-1">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> 生成
                        </button>
                    `}
                </div>
            </div>
        `;
        
        container.appendChild(card);
    }
}


// ==================== 参考图选择 ====================

function renderRefSelector(cardIndex) {
    let html = '';
    
    refImages.forEach((img, idx) => {
        const isSelected = isRefSelected(cardIndex, 'ref', idx);
        html += `
            <div class="ref-item ${isSelected ? 'selected' : ''}" data-type="ref" data-index="${idx}" onclick="toggleRefSelection(${cardIndex}, 'ref', ${idx})" title="参考图${idx + 1}">
                <img src="${img}" alt="参考图${idx + 1}">
            </div>
        `;
    });
    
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
    
    const selector = document.getElementById(`ref-selector-${cardIndex}`);
    const clickedItem = selector ? selector.querySelector(`.ref-item[data-type="${type}"][data-index="${index}"]`) : null;
    
    if (existingIdx >= 0) {
        selections.splice(existingIdx, 1);
        if (clickedItem) {
            clickedItem.classList.remove('selected');
        }
    } else {
        if (selections.length >= 5) {
            showToast('最多选择5张参考图', 'error');
            return;
        }
        selections.push({ type, index });
        if (clickedItem) {
            clickedItem.classList.add('selected');
        }
    }
    
    const countEl = document.getElementById(`ref-count-${cardIndex}`);
    if (countEl) {
        countEl.textContent = `${selections.length}/5`;
    }
}

function getSelectedRefCount(cardIndex) {
    return (refSelections[cardIndex] || []).length;
}

function updateRefSelectorsAfterGenerate(generatedIndex) {
    if (generateMode !== 'manual') return;
    
    for (let i = 0; i < currentImageCount; i++) {
        if (i === generatedIndex) continue;
        
        const selector = document.getElementById(`ref-selector-${i}`);
        if (selector) {
            selector.innerHTML = renderRefSelector(i);
        }
    }
}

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

// ==================== 提示词编辑 ====================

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
    
    if (storyboards[index]) {
        storyboards[index].prompt = newPrompt;
    }
    
    display.textContent = newPrompt.substring(0, 150) + (newPrompt.length > 150 ? '...' : '');
    display.classList.remove('hidden');
    edit.classList.add('hidden');
}


// ==================== 生成图片 ====================

async function generateSingleImage(index) {
    const btn = document.getElementById(`gen-btn-${index}`);
    const cardImage = document.getElementById(`card-image-${index}`);
    const card = document.getElementById(`image-card-${index}`);
    
    let selectedRefs = [];
    if (generateMode === 'manual') {
        selectedRefs = getSelectedRefUrls(index);
    } else {
        if (index === 0 && refImages.length > 0) {
            selectedRefs = [refImages[0]];
        } else if (index > 0 && generatedImages[index - 1]) {
            selectedRefs = [generatedImages[index - 1]];
        }
    }
    
    const prompt = storyboards[index]?.prompt || '';
    
    if (!prompt) {
        showToast('请先填写生成提示词', 'error');
        return;
    }
    
    // 清除旧图片，显示生成中状态
    generatedImages[index] = null;
    updateCardToGenerating(index);
    
    const requestData = {
        work_id: currentWorkId,
        index: index,
        prompt: prompt,
        ref_images: selectedRefs,
        ratio: currentWork.image_ratio || '3:4',
        quality: currentWork.image_quality || '1k'
    };
    
    try {
        const res = await fetch('../../api/xiaohongshu/task.php?a=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(requestData)
        });
        
        const resText = await res.text();
        
        if (resText.trim().startsWith('<')) {
            console.warn('服务器返回HTML，可能是超时或错误，开始轮询检查...');
            startImageCheckPolling(index);
            return;
        }
        
        let data;
        try {
            data = JSON.parse(resText);
        } catch (parseErr) {
            console.error('JSON解析失败:', parseErr);
            startImageCheckPolling(index);
            return;
        }
        
        if (data.success) {
            const taskId = data.data.task_id;
            const status = data.data.status;
            
            if (status === 'completed' && data.data.result_image) {
                generatedImages[index] = data.data.result_image;
                updateCardToCompleted(index, data.data.result_image);
                showToast('图片生成成功！', 'success');
            } else if (status === 'failed') {
                updateCardToFailed(index, data.data.error_message);
                showToast(data.data.error_message || '生成失败', 'error');
            } else {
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

function regenerateImage(index) {
    generateSingleImage(index);
}

// ==================== 图片操作 ====================

function downloadImage(index) {
    const url = generatedImages[index];
    if (!url) return;
    
    const a = document.createElement('a');
    a.href = url;
    a.download = `xiaohongshu_${currentWorkId}_${index + 1}.png`;
    a.click();
}

// 下载全部已生成的图片
async function downloadAllImages() {
    const completedImages = generatedImages.filter(img => img);
    if (completedImages.length === 0) {
        showToast('暂无可下载的图片', 'error');
        return;
    }
    
    const btn = document.getElementById('download-all-btn');
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> 下载中...';
    
    try {
        // 逐个下载图片，间隔300ms避免浏览器阻止
        for (let i = 0; i < generatedImages.length; i++) {
            const img = generatedImages[i];
            if (!img) continue;
            
            const a = document.createElement('a');
            a.href = img;
            a.download = `xiaohongshu_${currentWorkId}_${i + 1}.png`;
            a.click();
            
            // 等待一小段时间再下载下一张
            await new Promise(resolve => setTimeout(resolve, 300));
        }
        
        showToast(`已下载 ${completedImages.length} 张图片`, 'success');
    } catch (e) {
        console.error('下载失败:', e);
        showToast('下载失败，请重试', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
        updateDownloadAllButton();
    }
}

// 更新下载全部按钮状态
function updateDownloadAllButton() {
    const btn = document.getElementById('download-all-btn');
    const countEl = document.getElementById('download-count');
    if (!btn || !countEl) return;
    
    const completedCount = generatedImages.filter(img => img).length;
    countEl.textContent = completedCount;
    
    if (completedCount > 0) {
        btn.disabled = false;
        countEl.className = 'bg-green-100 text-green-600 text-xs px-1.5 py-0.5 rounded';
    } else {
        btn.disabled = true;
        countEl.className = 'bg-gray-100 text-gray-500 text-xs px-1.5 py-0.5 rounded';
    }
}

function moveImageCard(index, direction) {
    const newIndex = index + direction;
    if (newIndex < 0 || newIndex >= currentImageCount) return;
    
    [storyboards[index], storyboards[newIndex]] = [storyboards[newIndex], storyboards[index]];
    [generatedImages[index], generatedImages[newIndex]] = [generatedImages[newIndex], generatedImages[index]];
    
    renderImageCards();
}

// ==================== 完成作品 ====================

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
    
    // 同时更新下载全部按钮
    updateDownloadAllButton();
}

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
