async function saveTicketAsImage(type = 'png') {
    const ticket = document.getElementById('ticketCapture');

    if (!ticket) {
        console.error('ไม่พบองค์ประกอบบัตรคิว');
        return;
    }

    if (typeof html2canvas === 'undefined') {
        alert('ไม่สามารถบันทึกภาพได้ เนื่องจาก html2canvas ไม่ถูกโหลด');
        return;
    }
    document.body.classList.add('is-capturing');

    try {
        const canvas = await html2canvas(ticket, {
            scale: 3,
            useCORS: true,
            backgroundColor: '#ffffff'
        });

        const queueNumber = ticket.dataset.queueNumber || 'queue-ticket';

        const imageType = type === 'jpg' ? 'image/jpeg' : 'image/png';
        const extension = type === 'jpg' ? 'jpg' : 'png';
        const quality = type === 'jpg' ? 0.9 : 1;

        const imageData = canvas.toDataURL(imageType, quality);
        const link = document.createElement('a');
        link.href = imageData;
        link.download = 'queue-ticket-' + queueNumber + '.' + extension;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    } catch (error) {
        console.error('เกิดข้อผิดพลาดในการบันทึกภาพ:', error);
    } finally {
        document.body.classList.remove('is-capturing');
    }
}