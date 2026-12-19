<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class NotePasswordController extends Controller
{
    public function update(Request $request, Note $note)
    {
        if ($note->user_id !== Auth::id()) {
            abort(403);
        }

        if ($note->password) {
            $request->validate([
                'old_password' => 'required',
                'password' => 'required|min:4|confirmed',
            ], [
                'old_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
                'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            ]);

            if (!Hash::check($request->old_password, $note->password)) {
                return back()->withErrors(['old_password' => 'Mật khẩu hiện tại không chính xác.']);
            }
        } else {
            $request->validate([
                'password' => 'required|min:4|confirmed',
            ], [
                'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            ]);
        }

        $note->update(['password' => Hash::make($request->password)]);
        return back()->with('success', '🔒 Đã thiết lập mật khẩu bảo vệ ghi chú!');
    }

    public function destroy(Request $request, Note $note)
    {
        if ($note->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'old_password' => 'required',
        ]);

        if (!Hash::check($request->old_password, $note->password)) {
            return back()->withErrors(['old_password' => 'Mật khẩu hiện tại không chính xác.']);
        }

        $note->update(['password' => null]);
        return back()->with('success', '🔓 Đã gỡ bỏ mật khẩu ghi chú!');
    }

    public function unlock(Request $request, Note $note)
    {
        // Bảo mật: Chỉ chủ sở hữu hoặc người được chia sẻ mới được phép mở khóa ghi chú
        $isOwner = $note->user_id === Auth::id();
        $isShared = $note->sharedUsers()->where('user_id', Auth::id())->exists();
        if (!$isOwner && !$isShared) {
            abort(403, 'Bạn không có quyền truy cập ghi chú này.');
        }

        $request->validate([
            'password' => 'required|string',
        ]);

        if (Hash::check($request->password, $note->password)) {
            $unlocked = session('unlocked_notes', []);
            if (!in_array($note->id, $unlocked, true)) {
                $unlocked[] = $note->id;
                session(['unlocked_notes' => $unlocked]);
            }

            return back()->with('success', '🔓 Đã mở khóa ghi chú thành công!');
        }

        return back()->withErrors(['password' => 'Mật khẩu ghi chú không chính xác!']);
    }
}
