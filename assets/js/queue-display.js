"use strict";

const page = document.querySelector(".queue-display-page");
const staffPage = page ? page.dataset.staffPage || "1" : "1";

const currentQueueList = document.getElementById("currentQueueList");
const waitingQueueList = document.getElementById("waitingQueueList");
const enableSoundBtn = document.getElementById("enableSoundBtn");

const soundStorageKey = "queueSoundEnabled_staffPage_" + staffPage;
const lastSpokenStorageKey = "lastSpokenQueueKey_staffPage_" + staffPage;

let soundEnabled = localStorage.getItem(soundStorageKey) === "1";
let firstLoadDone = false;
let lastSpokenKey = localStorage.getItem(lastSpokenStorageKey) || "";

document.addEventListener("DOMContentLoaded", function () {
    updateSoundButton();

    loadDisplayData();

    setInterval(loadDisplayData, 2000);

    if (enableSoundBtn) {
        enableSoundBtn.addEventListener("click", function () {
            soundEnabled = !soundEnabled;

            localStorage.setItem(soundStorageKey, soundEnabled ? "1" : "0");

            stopQueueSound();
            updateSoundButton();

            if (soundEnabled) {
                speakSoundEnabledMessage();
            }
        });
    }
});

function updateSoundButton() {
    if (!enableSoundBtn) {
        return;
    }

    if (soundEnabled) {
        enableSoundBtn.textContent = "🔇 ปิดเสียงแจ้งคิว";
        enableSoundBtn.classList.add("is-sound-on");
        enableSoundBtn.classList.remove("is-sound-off");
        enableSoundBtn.classList.remove("is-enabled");
    } else {
        enableSoundBtn.textContent = "🔊 เปิดเสียงแจ้งคิว";
        enableSoundBtn.classList.add("is-sound-off");
        enableSoundBtn.classList.remove("is-sound-on");
        enableSoundBtn.classList.remove("is-enabled");
    }
}

function stopQueueSound() {
    if ("speechSynthesis" in window) {
        window.speechSynthesis.cancel();
    }
}

function speakSoundEnabledMessage() {
    if (!soundEnabled) {
        stopQueueSound();
        return;
    }

    if (!("speechSynthesis" in window)) {
        return;
    }

    stopQueueSound();

    const test = new SpeechSynthesisUtterance("เปิดเสียงแจ้งคิวแล้ว");
    test.lang = "th-TH";
    test.rate = 0.9;
    test.pitch = 1;
    test.volume = 1;

    window.speechSynthesis.speak(test);
}

async function loadDisplayData() {
    try {
        const response = await fetch("../api/queue-display-api.php?staff_page=" + encodeURIComponent(staffPage), {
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
            throw new Error(result.message || "โหลดข้อมูลไม่สำเร็จ");
        }

        const current = result.data.current || [];
        const waiting = result.data.waiting || [];

        renderCurrentQueues(current);
        renderWaitingQueues(waiting);
        detectAndSpeak(current);

        firstLoadDone = true;

    } catch (error) {
        console.error(error);

        if (currentQueueList) {
            currentQueueList.innerHTML = `
                <div class="display-empty error">
                    โหลดข้อมูลคิวไม่สำเร็จ<br>
                    <small>${escapeHtml(error.message || "เกิดข้อผิดพลาด")}</small>
                </div>
            `;
        }
    }
}

function renderCurrentQueues(rows) {
    if (!currentQueueList) {
        return;
    }

    if (!Array.isArray(rows) || rows.length === 0) {
        currentQueueList.innerHTML = `
            <div class="display-empty">
                ยังไม่มีคิวที่กำลังเรียก
            </div>
        `;
        return;
    }

    currentQueueList.innerHTML = rows.map(row => `
        <article class="current-queue-card ${row.status === "calling" ? "is-calling" : ""}">
            <div class="queue-room">
                ${escapeHtml(row.room_name || "-")}
            </div>

            <div class="queue-number">
                ${escapeHtml(row.queue_number || "-")}
            </div>

            <div class="queue-service">
                ${escapeHtml(row.service_name || "-")}
            </div>

            <div class="queue-counter">
                ${escapeHtml(row.counter_name || "-")}
            </div>

            <div class="queue-status-text">
                ${escapeHtml(statusText(row.status))}
            </div>
        </article>
    `).join("");
}

function renderWaitingQueues(rows) {
    if (!waitingQueueList) {
        return;
    }

    if (!Array.isArray(rows) || rows.length === 0) {
        waitingQueueList.innerHTML = `
            <div class="display-empty">
                ยังไม่มีคิวรอเรียก
            </div>
        `;
        return;
    }

    waitingQueueList.innerHTML = rows.map(row => `
        <div class="waiting-queue-item">
            <strong>${escapeHtml(row.queue_number || "-")}</strong>
            <span>${escapeHtml(row.service_name || "-")}</span>
        </div>
    `).join("");
}

function detectAndSpeak(rows) {
    if (!Array.isArray(rows) || rows.length === 0) {
        return;
    }

    const latest = rows.find(row => row.status === "calling");

    if (!latest) {
        return;
    }

    const spokenKey = [
        staffPage,
        latest.id,
        latest.queue_number,
        latest.counter_id,
        latest.called_count,
        latest.updated_at,
    ].join("|");

    if (!firstLoadDone) {
        lastSpokenKey = spokenKey;
        localStorage.setItem(lastSpokenStorageKey, spokenKey);
        return;
    }

    if (spokenKey === lastSpokenKey) {
        return;
    }

    lastSpokenKey = spokenKey;
    localStorage.setItem(lastSpokenStorageKey, spokenKey);

    speakCallingQueue(latest);
}

function speakCallingQueue(queue) {
    if (!soundEnabled) {
        stopQueueSound();
        return;
    }

    if (!("speechSynthesis" in window)) {
        return;
    }

    const queueNumber = String(queue.queue_number || "-");
    const roomName = String(queue.room_name || "");
    const counterName = String(queue.counter_name || "");

    let text = `ขอเชิญหมายเลข ${queueNumber}`;

    if (roomName) {
        text += ` ${roomName}`;
    }

    if (counterName) {
        text += ` ${counterName}`;
    }

    stopQueueSound();

    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = "th-TH";
    utterance.rate = 0.85;
    utterance.pitch = 1;
    utterance.volume = 1;

    window.speechSynthesis.speak(utterance);
}

function statusText(status) {
    if (status === "calling") return "กำลังเรียก";
    if (status === "serving") return "กำลังให้บริการ";
    if (status === "waiting") return "รอเรียก";
    if (status === "completed") return "เสร็จสิ้น";
    if (status === "cancelled") return "ยกเลิก";

    return status || "-";
}

function escapeHtml(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}