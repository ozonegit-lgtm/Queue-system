"use strict";

/*
 * ปิดเสียงเฉพาะหน้า admin/queue-detail.php เท่านั้น
 * ถ้าไฟล์นี้ถูกโหลดผิดหน้า จะไม่ทำอะไร
 */

(function () {
    const path = window.location.pathname.replace(/\\/g, "/").toLowerCase();

    const isQueueDetailPage =
        path.endsWith("/admin/queue-detail.php") ||
        path.includes("/admin/queue-detail.php");

    if (!isQueueDetailPage) {
        return;
    }

    window.QUEUE_DETAIL_DISABLE_SOUND = true;

    function stopQueueDetailSound() {
        if ("speechSynthesis" in window) {
            try {
                window.speechSynthesis.cancel();
            } catch (error) {}
        }

        document.querySelectorAll("audio, video").forEach(function (media) {
            try {
                media.muted = true;
                media.volume = 0;
                media.pause();
                media.currentTime = 0;
            } catch (error) {}
        });
    }

    if ("speechSynthesis" in window) {
        try {
            const originalSpeak = window.speechSynthesis.speak.bind(window.speechSynthesis);

            window.speechSynthesis.speak = function (utterance) {
                if (window.QUEUE_DETAIL_DISABLE_SOUND === true) {
                    window.speechSynthesis.cancel();
                    return;
                }

                return originalSpeak(utterance);
            };
        } catch (error) {}
    }

    if (window.HTMLMediaElement && HTMLMediaElement.prototype.play) {
        try {
            const originalPlay = HTMLMediaElement.prototype.play;

            HTMLMediaElement.prototype.play = function () {
                if (window.QUEUE_DETAIL_DISABLE_SOUND === true) {
                    try {
                        this.muted = true;
                        this.volume = 0;
                        this.pause();
                        this.currentTime = 0;
                    } catch (error) {}

                    return Promise.resolve();
                }

                return originalPlay.apply(this, arguments);
            };
        } catch (error) {}
    }

    try {
        const OriginalAudio = window.Audio;

        window.Audio = function () {
            const audio = new OriginalAudio();

            try {
                audio.muted = true;
                audio.volume = 0;
                audio.play = function () {
                    audio.pause();
                    audio.currentTime = 0;
                    return Promise.resolve();
                };
            } catch (error) {}

            return audio;
        };
    } catch (error) {}

    stopQueueDetailSound();

    document.addEventListener("DOMContentLoaded", stopQueueDetailSound);
    window.addEventListener("load", stopQueueDetailSound);

    setInterval(stopQueueDetailSound, 300);
})();