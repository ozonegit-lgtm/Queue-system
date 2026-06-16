"use strict";

const adminServiceCards = document.getElementById("adminServiceCards");
const serviceAccessText = document.getElementById("serviceAccessText");
const adminStaffPageText = document.getElementById("adminStaffPageText");

const sumServiceCount = document.getElementById("sumServiceCount");
const sumQueueTotal = document.getElementById("sumQueueTotal");
const sumQueueToday = document.getElementById("sumQueueToday");
const sumQueueWaiting = document.getElementById("sumQueueWaiting");

const serviceCountText = document.getElementById("serviceCountText");
const typeQueueTotal = document.getElementById("typeQueueTotal");
const typeQueueToday = document.getElementById("typeQueueToday");
const typeQueueWaiting = document.getElementById("typeQueueWaiting");

let isLoadingServices = false;
let adminServicesTimer = null;

const QUEUE_DISPLAY_LIMIT = 30;

document.addEventListener("DOMContentLoaded", () => {
    loadAdminServices();

    adminServicesTimer = setInterval(() => {
        loadAdminServices();
    }, 2000);
});

async function loadAdminServices() {
    if (isLoadingServices) {
        return;
    }

    isLoadingServices = true;

    try {
        const response = await fetch("../api/admin-services-dashboard-api.php", {
            method: "GET",
            headers: {
                "Accept": "application/json",
            },
            cache: "no-store",
        });

        const raw = await response.text();

        let result;

        try {
            result = JSON.parse(raw);
        } catch (error) {
            console.error("API ไม่ได้ส่ง JSON:", raw);
            throw new Error("API ส่งข้อมูลกลับมาไม่ใช่ JSON");
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || "โหลดข้อมูลบริการไม่สำเร็จ");
        }

        const data = result.data || {};
        const summary = data.summary || {};
        const services = Array.isArray(data.services) ? data.services : [];
        const staffPage = Number(data.staff_page || 1);

        renderStaffPageText(staffPage);
        renderAccessText(staffPage);
        renderSummary(summary, services);
        renderServiceCards(services);

    } catch (error) {
        console.error(error);
        renderError(error.message || "เกิดข้อผิดพลาดในการโหลดข้อมูล");
    } finally {
        isLoadingServices = false;
    }
}

function renderStaffPageText(staffPage) {
    if (!adminStaffPageText) {
        return;
    }

    if (staffPage === 1) {
        adminStaffPageText.textContent = "ชุดที่ 1 : บริการ 1, 2";
        return;
    }

    if (staffPage === 2) {
        adminStaffPageText.textContent = "ชุดที่ 2 : บริการ 3, 4, 5";
        return;
    }

    adminStaffPageText.textContent = "ชุดบริการเริ่มต้น";
}

function renderAccessText(staffPage) {
    if (!serviceAccessText) {
        return;
    }

    if (staffPage === 1) {
        serviceAccessText.textContent = "แสดงบริการตามสิทธิ์เจ้าหน้าที่: Service ID 1, 2";
        return;
    }

    if (staffPage === 2) {
        serviceAccessText.textContent = "แสดงบริการตามสิทธิ์เจ้าหน้าที่: Service ID 3, 4, 5";
        return;
    }

    serviceAccessText.textContent = "แสดงบริการตามสิทธิ์เจ้าหน้าที่";
}

function renderSummary(summary, services) {
    const serviceCount = Number(summary.service_count ?? services.length ?? 0);
    const queueTotal = queueCycleNumber(summary.queue_total ?? 0);
    const queueToday = queueCycleNumber(summary.queue_today ?? 0);
    const queueWaiting = queueCycleNumber(summary.queue_waiting ?? 0);

    setText(sumServiceCount, numberFormat(serviceCount));
    setText(sumQueueTotal, numberFormat(queueTotal));
    setText(sumQueueToday, numberFormat(queueToday));
    setText(sumQueueWaiting, numberFormat(queueWaiting));

    setText(typeQueueTotal, numberFormat(queueTotal));
    setText(typeQueueToday, numberFormat(queueToday));
    setText(typeQueueWaiting, numberFormat(queueWaiting));

    if (serviceCountText) {
        serviceCountText.textContent = `มีบริการในสิทธิ์ ${numberFormat(serviceCount)} รายการ`;
    }
}

function renderServiceCards(services) {
    if (!adminServiceCards) {
        return;
    }

    if (!Array.isArray(services) || services.length === 0) {
        adminServiceCards.innerHTML = `
            <div class="empty-service-box">
                ไม่พบบริการตามสิทธิ์ของเจ้าหน้าที่คนนี้
            </div>
        `;
        return;
    }

    adminServiceCards.innerHTML = services.map(service => {
        const serviceId = Number(service.service_id || service.id || 0);
        const serviceName = escapeHtml(service.service_name || "-");
        const prefix = escapeHtml(service.prefix || "-");

        const total = numberFormat(queueCycleNumber(service.queue_total || 0));
        const today = numberFormat(queueCycleNumber(service.queue_today || 0));
        const waiting = numberFormat(queueCycleNumber(service.queue_waiting || 0));

        return `
            <article class="service-card" data-service-id="${serviceId}">
                <div class="service-card-top">
                    <div>
                        <h3>${serviceName}</h3>
                        <p>บริการจากตาราง services</p>
                    </div>

                    <div class="service-prefix-badge">
                        ${prefix}
                    </div>
                </div>

                <div class="service-stats-grid">
                    <div class="service-stat-box">
                        <span>คิวทั้งหมด</span>
                        <strong>${total}</strong>
                    </div>

                    <div class="service-stat-box">
                        <span>วันนี้</span>
                        <strong>${today}</strong>
                    </div>

                    <div class="service-stat-box">
                        <span>รอเรียก</span>
                        <strong>${waiting}</strong>
                    </div>
                </div>

                <div class="service-card-footer">
                    <a href="queue-detail.php?service_id=${encodeURIComponent(serviceId)}" class="service-action-btn">
                        ดูรายละเอียดคิว
                        <span class="btn-arrow">›</span>
                    </a>
                </div>
            </article>
        `;
    }).join("");
}

function renderError(message) {
    if (!adminServiceCards) {
        return;
    }

    adminServiceCards.innerHTML = `
        <div class="empty-service-box service-error-box">
            โหลดข้อมูลบริการไม่สำเร็จ
            <small>${escapeHtml(message)}</small>
        </div>
    `;
}

function setText(element, value) {
    if (element) {
        element.textContent = value;
    }
}

function numberFormat(value) {
    return Number(value || 0).toLocaleString("th-TH");
}

function queueCycleNumber(value) {
    const num = Number(value || 0);

    if (!Number.isFinite(num) || num <= 0) {
        return 0;
    }

    return ((Math.floor(num) - 1) % QUEUE_DISPLAY_LIMIT) + 1;
}

function escapeHtml(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}