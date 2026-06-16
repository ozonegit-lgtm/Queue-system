document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-call-queue').forEach(function (button) {
        button.addEventListener('click', async function () {
            const queueId = this.dataset.id;
            const queueNumber = this.dataset.queueNumber || '';

            const row = this.closest('tr');
            const counterSelect = row ? row.querySelector('.js-counter-select') : null;
            const counterId = counterSelect ? counterSelect.value : '';

            if (!counterId) {
                alert('กรุณาเลือกช่องบริการก่อนเรียกคิว');
                return;
            }

            if (!confirm('ต้องการเรียกคิว ' + queueNumber + ' ใช่หรือไม่?')) {
                return;
            }

            await sendQueueAction(queueId, 'call', this, counterId);
        });
    });

    document.querySelectorAll('.js-complete-queue').forEach(function (button) {
        button.addEventListener('click', async function () {
            const queueId = this.dataset.id;
            const queueNumber = this.dataset.queueNumber || '';

            if (!confirm('ต้องการจบงานคิว ' + queueNumber + ' ใช่หรือไม่?')) {
                return;
            }

            await sendQueueAction(queueId, 'complete', this);
        });
    });

    document.querySelectorAll('.js-cancel-queue').forEach(function (button) {
        button.addEventListener('click', async function () {
            const queueId = this.dataset.id;
            const queueNumber = this.dataset.queueNumber || '';

            if (!confirm('ต้องการยกเลิกคิว ' + queueNumber + ' ใช่หรือไม่?')) {
                return;
            }

            await sendQueueAction(queueId, 'cancel', this);
        });
    });

    document.querySelectorAll('.js-return-queue').forEach(function (button) {
        button.addEventListener('click', async function () {
            const queueId = this.dataset.id;
            const queueNumber = this.dataset.queueNumber || '';

            if (!confirm('ต้องการเรียกคิว ' + queueNumber + ' กลับเข้ารายการรอเรียกใช่หรือไม่?')) {
                return;
            }

            await sendQueueAction(queueId, 'restore', this);
        });
    });
});

async function sendQueueAction(queueId, action, button, counterId = '') {
    if (!queueId) {
        alert('ไม่พบรหัสคิว');
        return;
    }

    const oldText = button.textContent;

    button.disabled = true;
    button.textContent = getLoadingText(action);

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        if (!csrfToken) {
            alert('ไม่พบ CSRF token กรุณารีเฟรชหน้าแล้วลองใหม่');
            button.disabled = false;
            button.textContent = oldText;
            return;
        }

        const formData = new FormData();
        formData.append('queue_id', queueId);
        formData.append('action', action);
        formData.append('csrf_token', csrfToken);

        if (action === 'call') {
            formData.append('counter_id', counterId);
        }

    try {
        const response = await fetch('../handler/queue-action-api.php', {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-Token': csrfToken,
            },
        });

        const raw = await response.text();

        let result;

        try {
            result = JSON.parse(raw);
        } catch (e) {
            console.error('API ไม่ได้ส่ง JSON:', raw);
            throw new Error('API ส่งข้อมูลกลับมาไม่ใช่ JSON');
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'ทำรายการไม่สำเร็จ');
        }

        const queue = result.data?.queue || result.queue;

        if (!queue) {
            location.reload();
            return;
        }

        if (action === 'complete' || action === 'cancel' || action === 'restore') {
            window.dispatchEvent(new Event('queue-detail-refresh'));
            removeQueueRow(queue.id);
            return;
        }

        window.dispatchEvent(new Event('queue-detail-refresh'));
        updateQueueRow(queue, result.data?.status_label || result.status_label);

        /*
         * สำคัญ:
         * หน้า admin/queue-detail.php ไม่ต้องเล่นเสียง
         * ให้เสียงออกเฉพาะหน้า queue-display.js เท่านั้น
         * ดังนั้นไม่เรียก playCallSound() แล้ว
         */

    } catch (error) {
        console.error(error);
        alert(error.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อระบบ');

        button.disabled = false;
        button.textContent = oldText;
    }
}

function getLoadingText(action) {
    if (action === 'call') {
        return 'กำลังเรียก...';
    }

    if (action === 'complete') {
        return 'กำลังจบงาน...';
    }

    if (action === 'cancel') {
        return 'กำลังยกเลิก...';
    }

    if (action === 'restore') {
        return 'กำลังเรียกกลับ...';
    }

    return 'กำลังทำรายการ...';
}

function updateQueueRow(queue, statusLabel) {
    const row = document.querySelector('tr[data-row-id="' + queue.id + '"]');

    if (!row) {
        location.reload();
        return;
    }

    const statusEl = row.querySelector('.js-status');
    const calledCountEl = row.querySelector('.js-called-count');
    const counterNameEl = row.querySelector('.js-counter-name');
    const counterSelect = row.querySelector('.js-counter-select');

    if (statusEl) {
        statusEl.className = 'queue-status status-pill js-status status-' + queue.status;
        statusEl.textContent = statusLabel || queue.status;
    }

    if (calledCountEl) {
        calledCountEl.textContent = Number(queue.called_count || 0).toLocaleString('th-TH') + ' ครั้ง';
    }

    if (counterNameEl) {
        counterNameEl.textContent = queue.counter_name || '-';
    }

    if (counterSelect && queue.counter_id) {
        counterSelect.value = String(queue.counter_id);
    }

    if (queue.status === 'cancelled' || queue.status === 'completed') {
        row.querySelectorAll('button, select').forEach(function (el) {
            el.disabled = true;
        });
        return;
    }

    row.querySelectorAll('button, select').forEach(function (el) {
        el.disabled = false;
    });
}

function removeQueueRow(queueId) {
    const row = document.querySelector('tr[data-row-id="' + queueId + '"]');

    if (!row) {
        location.reload();
        return;
    }

    row.remove();
}