# TDTU Notes V1 (Legacy Edition — Laravel + PHP + Bootstrap 5 + Socket.IO)

> **Lưu ý:** Đây là phiên bản **V1 (Legacy)** được xây dựng bằng **Laravel 11 (PHP), Blade, Bootstrap 5, Summernote, MySQL và Node.js/Socket.IO**.
> - **Phiên bản nâng cấp V2 (Next.js 15, React 19, TypeScript, Tailwind CSS v4, Tiptap v3, Yjs CRDT, Supabase):** [https://github.com/Thien0603/quietdesk-v2-nextjs](https://github.com/Thien0603/quietdesk-v2-nextjs)
> - **Live Demo V2 (Vercel):** [https://quietdesk-v2-nextjs.vercel.app](https://quietdesk-v2-nextjs.vercel.app)

---

## Project Overview
This project is a **Real-Time Collaborative Document Editor** developed as a coursework assignment for the **Web Programming & Applications** course at Ton Duc Thang University.

## Authors
- **Pham Duc Thien** - Student ID: 521H0158
- **Hoang Le Minh Nhat** - Student ID: 523H0064
- **Supervision Lecturer:** Dr. Le Van Vang
- **Group:** Đề tài 4 - N07-T01

## Technical Stack (V1)
- **Backend:** Laravel 11 (PHP 8.2+)
- **Frontend:** Blade Templates, Bootstrap 5, Summernote Lite (Rich Text Editor), jQuery / JavaScript
- **Real-Time Engine:** Node.js & Socket.IO (`socket-server/`)
- **Database:** MySQL / SQLite

## Core Features
- **Instant Synchronization:** Real-time updates between clients using Socket.IO WebSockets.
- **Room Management:** Isolated note sessions for collaborative editing.
- **Note Sharing & Lock:** Share notes (`viewer` / `editor`), password-protected notes, image attachments, and Dark Mode.

---

## Local Installation & Setup Instructions

### 1. Prerequisites
- PHP >= 8.2 & Composer
- Node.js & NPM
- MySQL Server (via XAMPP, Laragon, or similar)

### 2. Web Server Setup (Laravel)
```bash
composer install
cp .env.example .env
# Update DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

### 3. Socket Server Setup (Node.js)
```bash
cd socket-server
npm install
node server.js
```

> **Ghi chú bảo mật:** Đã gỡ thông tin tài khoản thử nghiệm khỏi tài liệu công khai. Khi chạy local, hãy tạo tài khoản mới qua màn hình `/register` hoặc chạy `php artisan db:seed`.
