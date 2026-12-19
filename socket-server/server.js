const express = require('express');
const app = express();
const http = require('http').createServer(app);

// Endpoint kiểm tra sức khỏe để Render nhận diện server đang hoạt động
app.get('/', (req, res) => {
    res.send('TDTU Socket Server is Running OK!');
});

// Cho phép giới hạn domain qua biến môi trường ALLOWED_ORIGINS (cách nhau bởi dấu phẩy).
// Khi chạy local không đặt biến sẽ fallback '*' để tiện kiểm thử.
const allowedOriginsEnv = (process.env.ALLOWED_ORIGINS || '').trim();
const corsOrigin = allowedOriginsEnv
    ? allowedOriginsEnv.split(',').map((item) => item.trim()).filter(Boolean)
    : '*';

const io = require('socket.io')(http, {
    cors: {
        origin: corsOrigin,
        methods: ['GET', 'POST'],
    },
});

function normalizeNoteId(raw) {
    if (raw === null || raw === undefined) return null;
    const value = String(raw).trim();
    if (!value || value.length > 64) return null;
    return value;
}

io.on('connection', (socket) => {
    console.log('Một người dùng đã kết nối:', socket.id);

    socket.on('join-note', (noteId) => {
        const safeId = normalizeNoteId(noteId);
        if (!safeId) return;
        socket.join(`note_${safeId}`);
    });

    socket.on('edit-note', (data) => {
        if (!data || typeof data !== 'object') return;
        const safeId = normalizeNoteId(data.noteId);
        if (!safeId || typeof data.content !== 'string') return;
        socket.to(`note_${safeId}`).emit('note-updated', data.content);
    });

    socket.on('delete-image', (data) => {
        if (!data || typeof data !== 'object') return;
        const safeId = normalizeNoteId(data.dataNoteId ?? data.noteId);
        if (!safeId || !data.imageId) return;
        socket.to(`note_${safeId}`).emit('image-deleted', data.imageId);
    });

    socket.on('update-images', (data) => {
        if (!data || typeof data !== 'object') return;
        const safeId = normalizeNoteId(data.dataNoteId ?? data.noteId);
        if (!safeId) return;
        socket.to(`note_${safeId}`).emit('images-updated');
    });

    socket.on('disconnect', () => {
        console.log('User disconnected:', socket.id);
    });
});

const PORT = process.env.PORT || 3000;
http.listen(PORT, () => {
    console.log(`Socket.io server đang chạy tại port ${PORT}`);
});
