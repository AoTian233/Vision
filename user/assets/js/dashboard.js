/**
 * 仪表盘页面 JS
 * 依赖：common.js
 */

// ==================== 编辑模式 ====================

let isEditing = false;

function toggleEdit() {
    isEditing = !isEditing;
    const editBtn = document.getElementById('edit-btn');
    const viewFields = document.querySelectorAll('.view-field');
    const editFields = document.querySelectorAll('.edit-field');
    const saveBtnWrap = document.getElementById('save-btn-wrap');
    
    if (isEditing) {
        editBtn.innerHTML = '<i class="fa-solid fa-xmark mr-1"></i>取消';
        viewFields.forEach(el => el.classList.add('hidden'));
        editFields.forEach(el => el.classList.remove('hidden'));
        saveBtnWrap.classList.remove('hidden');
    } else {
        editBtn.innerHTML = '<i class="fa-solid fa-pen-to-square mr-1"></i>编辑';
        viewFields.forEach(el => el.classList.remove('hidden'));
        editFields.forEach(el => el.classList.add('hidden'));
        saveBtnWrap.classList.add('hidden');
    }
}

// ==================== 头像上传 ====================

async function uploadAvatar(input) {
    const file = input.files[0];
    if (!file) return;
    
    if (!file.type.startsWith('image/')) {
        showToast('请选择图片文件', 'error');
        return;
    }
    
    if (file.size > 2 * 1024 * 1024) {
        showToast('图片大小不能超过2MB', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('file', file);
    formData.append('type', 'avatar');
    
    try {
        const res = await fetch('/user/api/profile.php?a=upload_avatar', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            document.getElementById('avatar-preview').src = data.data.url;
            showToast('头像上传成功', 'success');
        } else {
            showToast(data.message || '上传失败', 'error');
        }
    } catch (e) {
        showToast('上传失败', 'error');
    }
    
    input.value = '';
}

// ==================== 保存资料 ====================

function initProfileForm() {
    const form = document.getElementById('profile-form');
    if (!form) return;
    
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = {
            nickname: this.nickname.value,
            email: this.email.value,
            phone: this.phone.value,
            password: this.password.value
        };
        
        try {
            const res = await fetch('/user/api/profile.php?a=update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(formData)
            });
            const data = await res.json();
            
            if (data.success) {
                showToast('保存成功', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message || '保存失败', 'error');
            }
        } catch (e) {
            showToast('保存失败', 'error');
        }
    });
}

// ==================== 卡密兑换 ====================

function initRedeemForm() {
    const form = document.getElementById('redeem-form');
    if (!form) return;
    
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const cardCode = document.getElementById('card-code-input').value.trim();
        if (!cardCode) {
            showToast('请输入卡密', 'error');
            return;
        }
        
        const btn = document.getElementById('redeem-btn');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>兑换中...</span>';
        
        try {
            const res = await fetch('/user/api/profile.php?a=redeem', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ card_code: cardCode })
            });
            const data = await res.json();
            
            if (data.success) {
                showToast('兑换成功！' + data.data.message, 'success');
                document.getElementById('card-code-input').value = '';
                
                // 动态更新余额和积分
                if (data.data.balance > 0) {
                    const balanceEl = document.getElementById('user-balance');
                    const currentBalance = parseFloat(balanceEl.textContent.replace(/,/g, ''));
                    const newBalance = currentBalance + parseFloat(data.data.balance);
                    animateNumber(balanceEl, currentBalance, newBalance, true);
                }
                if (data.data.points > 0) {
                    const pointsEl = document.getElementById('user-points');
                    const currentPoints = parseInt(pointsEl.textContent.replace(/,/g, ''));
                    const newPoints = currentPoints + parseInt(data.data.points);
                    animateNumber(pointsEl, currentPoints, newPoints, false);
                }
            } else {
                showToast(data.message || '兑换失败', 'error');
            }
        } catch (e) {
            showToast('兑换失败，请稍后重试', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });
}

// ==================== 初始化 ====================

document.addEventListener('DOMContentLoaded', function() {
    initProfileForm();
    initRedeemForm();
});
