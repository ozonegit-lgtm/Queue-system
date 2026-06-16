const serviceList = document.getElementById("service-list");
const queueResult = document.getElementById("queue-result");

const queueConfirmModal = document.getElementById("queueConfirmModal");
const confirmServiceName = document.getElementById("confirmServiceName");
const queueModalClose = document.getElementById("queueModalClose");
const queueModalCancel = document.getElementById("queueModalCancel");
const queueModalConfirm = document.getElementById("queueModalConfirm");

let selectedServiceId = null;
let selectedServiceName = "";
let selectedButton = null;

loadServices();

function loadServices() {
    fetch("../api/get_services.php", {
        headers: {
            "Accept": "application/json",
        },
        cache: "no-store",
    })
        .then(response => response.json())
        .then(result => {
            if (!serviceList) {
                console.error("ไม่พบ element id='service-list'");
                return;
            }

            if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                serviceList.innerHTML = result.data.map(service => `
                    <div class="service-card">
                        <button
                            type="button"
                            class="queue-btn js-create-queue"
                            data-service-id="${escapeHtml(service.id)}"
                            data-service-name="${escapeHtml(service.service_name)}"
                        >
                            <span class="service-name">
                                ${escapeHtml(service.service_name)}
                            </span>

                            <span class="service-prefix">
                                Prefix : ${escapeHtml(service.prefix)}
                            </span>

                            <span class="service-action">
                                กดรับบัตรคิว
                            </span>
                        </button>
                    </div>
                `).join("");

                bindCreateQueueButtons();
                return;
            }

            serviceList.innerHTML = `
                <div class="empty-state">
                    ไม่พบข้อมูลบริการ
                </div>
            `;
        })
        .catch(error => {
            console.error("Error fetching services:", error);

            if (serviceList) {
                serviceList.innerHTML = `
                    <div class="empty-state error">
                        เกิดข้อผิดพลาดในการโหลดข้อมูลบริการ
                    </div>
                `;
            }
        });
}

function bindCreateQueueButtons() {
    document.querySelectorAll(".js-create-queue").forEach(button => {
        button.addEventListener("click", () => {
            selectedServiceId = button.dataset.serviceId;
            selectedServiceName = button.dataset.serviceName || "-";
            selectedButton = button;

            if (!selectedServiceId) {
                showError("ไม่พบรหัสบริการ");
                return;
            }

            openConfirmModal(selectedServiceName);
        });
    });
}

function openConfirmModal(serviceName) {
    if (!queueConfirmModal) {
        const ok = confirm(`คุณต้องการรับบัตรคิวสำหรับบริการ "${serviceName}" ใช่หรือไม่?`);

        if (ok && selectedServiceId && selectedButton) {
            createQueue(selectedServiceId, selectedButton);
        }

        return;
    }

    confirmServiceName.textContent = serviceName;
    queueConfirmModal.hidden = false;
    document.body.classList.add("modal-open");
}

function closeConfirmModal() {
    if (!queueConfirmModal) return;

    queueConfirmModal.hidden = true;
    document.body.classList.remove("modal-open");
}

if (queueModalClose) {
    queueModalClose.addEventListener("click", closeConfirmModal);
}

if (queueModalCancel) {
    queueModalCancel.addEventListener("click", closeConfirmModal);
}

if (queueConfirmModal) {
    queueConfirmModal.addEventListener("click", event => {
        if (event.target.classList.contains("queue-modal-backdrop")) {
            closeConfirmModal();
        }
    });
}

if (queueModalConfirm) {
    queueModalConfirm.addEventListener("click", async () => {
        if (!selectedServiceId || !selectedButton) {
            showError("ไม่พบข้อมูลบริการที่เลือก");
            closeConfirmModal();
            return;
        }

        closeConfirmModal();
        await createQueue(selectedServiceId, selectedButton);
    });
}

async function createQueue(serviceId, button) {
    const oldHtml = button.innerHTML;

    try {
        button.disabled = true;
        button.classList.add("is-loading");

        button.innerHTML = `
            <span class="service-name">กำลังออกบัตรคิว...</span>
        `;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";
        if (!csrfToken) {
            throw new Error("ไม่พบ CSRF token กรุณารีเฟรชหน้าแล้วลองใหม่");
        }

        const formData = new FormData();
        formData.append("service_id", serviceId);
        formData.append("ajax", "1");
        formData.append("csrf_token", csrfToken);

        const response = await fetch("../handler/create-queue-handlers.php", {
            method: "POST",
            body: formData,
            headers: {
                "Accept": "application/json",
                "X-CSRF-Token": csrfToken,
            },
        });

        const raw = await response.text();

        let result;

        try {
            result = JSON.parse(raw);
        } catch (e) {
            console.error("Response ไม่ใช่ JSON:", raw);
            throw new Error("API ส่งข้อมูลกลับมาไม่ใช่ JSON กรุณาเช็ก create-queue-handlers.php");
        }

        if (!result.success) {
            throw new Error(result.message || "รับบัตรคิวไม่สำเร็จ");
        }

        showQueueTicket(result.queue);

    } catch (error) {
        showError(error.message || "เกิดข้อผิดพลาดในการรับบัตรคิว");
    } finally {
        button.disabled = false;
        button.classList.remove("is-loading");
        button.innerHTML = oldHtml;
    }
}

function showQueueTicket(queue) {
    if (!queueResult) {
        alert("รับบัตรคิวสำเร็จ: " + (queue.queue_number || "-"));
        return;
    }

    queueResult.hidden = false;
    queueResult.className = "queue-result success";

   queueResult.innerHTML = `
        <div class="ticket-success-card">
            <div class="ticket-success-icon">
                ✓
            </div>

            <div class="ticket-success-label">
                รับบัตรคิวสำเร็จ
            </div>

            <div class="ticket-number">
                ${escapeHtml(queue.queue_number || "-")}
            </div>

            <div class="ticket-service">
                <span>บริการที่เลือก</span>
                <strong>${escapeHtml(queue.service_name || "-")}</strong>
            </div>

            <div class="ticket-note">
                <span class="note-dot"></span>
                กรุณารอเรียกคิวบนหน้าจอแสดงคิว
            </div>
        </div>
    `;
    queueResult.scrollIntoView({
        behavior: "smooth",
        block: "center",
    });
}

function showError(message) {
    if (!queueResult) {
        alert(message);
        return;
    }

    queueResult.hidden = false;
    queueResult.className = "queue-result error";

    queueResult.innerHTML = `
        <div class="error-box">
            ${escapeHtml(message)}
        </div>
    `;

    queueResult.scrollIntoView({
        behavior: "smooth",
        block: "center",
    });
}

function escapeHtml(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}