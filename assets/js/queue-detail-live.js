(function () {
    const params = new URLSearchParams(window.location.search);
    const serviceId = params.get('service_id');

    if (!serviceId) {
        return;
    }

    let isLoading = false;

    const fields = {
        total_queue: document.getElementById('summary-total-queue'),
        today_queue: document.getElementById('summary-today-queue'),
        waiting_queue: document.getElementById('summary-waiting-queue'),
        calling_queue: document.getElementById('summary-calling-queue'),
        serving_queue: document.getElementById('summary-serving-queue'),
        completed_queue: document.getElementById('summary-completed-queue'),
        cancelled_queue: document.getElementById('summary-cancelled-queue'),
    };

    function setNumber(key, value) {
        if (!fields[key]) {
            return;
        }

        fields[key].textContent = Number(value || 0).toLocaleString('th-TH');
    }

    async function refreshSummary() {
        if (isLoading) {
            return;
        }

        isLoading = true;

        try {
            const response = await fetch('../handler/queue-detail-live-api.php?service_id=' + encodeURIComponent(serviceId), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                },
                cache: 'no-store',
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'โหลดข้อมูลไม่สำเร็จ');
            }

            const summary = result.summary || {};

            setNumber('total_queue', summary.total_queue);
            setNumber('today_queue', summary.today_queue);
            setNumber('waiting_queue', summary.waiting_queue);
            setNumber('calling_queue', summary.calling_queue);
            setNumber('serving_queue', summary.serving_queue);
            setNumber('completed_queue', summary.completed_queue);
            setNumber('cancelled_queue', summary.cancelled_queue);

        } catch (error) {
            console.warn('Live summary error:', error.message || error);
        } finally {
            isLoading = false;
        }
    }

    refreshSummary();

    setInterval(refreshSummary, 3000);

    window.addEventListener('queue-detail-refresh', refreshSummary);
})();