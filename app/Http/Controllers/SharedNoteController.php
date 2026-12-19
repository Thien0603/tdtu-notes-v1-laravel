<?php

namespace App\Http\Controllers;

use App\Mail\NoteSharedMail;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SharedNoteController extends Controller
{
    public function index()
    {
        // Eager load user để tránh N+1 query khi hiển thị danh sách chia sẻ
        $notes = Auth::user()->sharedNotes()->with('user')->latest()->get();
        return view('shared_notes.index', compact('notes'));
    }

    public function store(Request $request, Note $note)
    {
        if ($note->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'email' => 'required|email|exists:users,email',
            'role' => 'required|in:viewer,editor',
        ], [
            'email.exists' => 'Không tìm thấy người dùng có email này trong hệ thống.',
        ]);

        $targetUser = User::where('email', $request->email)->first();

        if ($targetUser->id === Auth::id()) {
            return back()->withErrors(['email' => 'Bạn không thể tự chia sẻ cho chính mình!']);
        }

        $note->sharedUsers()->syncWithoutDetaching([
            $targetUser->id => ['role' => $request->role],
        ]);

        // Gửi mail an toàn: nếu SMTP chưa cấu hình vẫn chia sẻ thành công, không crash 500
        try {
            Mail::to($request->email)->send(new NoteSharedMail($note, $request->role, Auth::user()->name));
        } catch (\Throwable $e) {
            Log::warning('Không thể gửi email chia sẻ ghi chú: ' . $e->getMessage());
        }

        return back()->with('success', '🤝 Đã chia sẻ ghi chú thành công!');
    }

    public function destroy(Note $note, User $user)
    {
        if ($note->user_id !== Auth::id()) {
            abort(403);
        }

        $note->sharedUsers()->detach($user->id);
        return back()->with('success', '🚫 Đã hủy quyền truy cập của người dùng này!');
    }
}
