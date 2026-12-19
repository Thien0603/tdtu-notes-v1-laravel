<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\Note;
use App\Models\NoteImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoteController extends Controller
{
    /**
     * Lọc HTML cơ bản nhằm giảm thiểu rủi ro Stored XSS từ trình soạn thảo.
     */
    private function sanitizeHtml(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        // Gỡ bỏ các thẻ có thể thực thi script hoặc nhúng nội dung nguy hiểm
        $cleaned = preg_replace(
            '#<(script|iframe|object|embed|style|link|meta)\b[^>]*>.*?</\1>#is',
            '',
            $html
        );
        $cleaned = preg_replace(
            '#<(script|iframe|object|embed|link|meta)\b[^>]*/?>#is',
            '',
            (string) $cleaned
        );

        // Gỡ bỏ thuộc tính sự kiện inline (onerror=, onclick=, onload=...)
        $cleaned = preg_replace(
            '/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i',
            '',
            (string) $cleaned
        );

        // Vô hiệu hóa liên kết javascript: / vbscript:
        $cleaned = preg_replace(
            '/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript):[^"\']*\2/i',
            '$1=$2#$2',
            (string) $cleaned
        );

        return (string) $cleaned;
    }

    public function index(Request $request)
    {
        $labels = Label::where('user_id', Auth::id())->get();

        // Eager load labels, images, sharedUsers để tránh lỗi N+1 query
        $query = Note::with(['labels', 'images', 'sharedUsers'])
            ->where('user_id', Auth::id());

        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', '%' . $keyword . '%')
                  ->orWhere('content', 'like', '%' . $keyword . '%');
            });
        }

        if ($request->filled('label')) {
            $labelId = $request->label;
            $query->whereHas('labels', function ($q) use ($labelId) {
                $q->where('labels.id', $labelId);
            });
        }

        $notes = $query->orderByDesc('pinned_at')
                       ->orderByDesc('updated_at')
                       ->paginate(12)
                       ->withQueryString();

        return view('notes.index', compact('notes', 'labels'));
    }

    public function create()
    {
        $note = Note::create([
            'user_id' => Auth::id(),
            'title' => 'Ghi chú chưa có tên',
            'content' => '',
        ]);

        return redirect()->route('notes.edit', $note->id);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads'), $filename);
            $imagePath = 'uploads/' . $filename;
        }

        $note = Note::create([
            'user_id' => Auth::id(),
            'title' => $request->title,
            'content' => $this->sanitizeHtml($request->content),
            'image_path' => $imagePath,
        ]);

        if ($request->has('labels')) {
            $note->labels()->attach($request->labels);
        }

        return redirect()->route('notes.index')->with('success', '🎉 Đã tạo ghi chú thành công!');
    }

    /**
     * Chế độ chỉ xem cho chủ sở hữu và người được chia sẻ quyền viewer/editor.
     */
    public function show(Note $note)
    {
        $user = Auth::user();
        $isOwner = $note->user_id === $user->id;
        $sharedEntry = $note->sharedUsers()
            ->where('user_id', $user->id)
            ->first();

        if (!$isOwner && !$sharedEntry) {
            abort(403, 'Bạn không có quyền xem ghi chú này.');
        }

        if ($note->password) {
            $unlocked = session('unlocked_notes', []);
            if (!in_array($note->id, $unlocked, true)) {
                return view('notes.unlock', compact('note'));
            }
        }

        $note->load(['labels', 'images', 'user']);
        $safeContent = $this->sanitizeHtml($note->content);
        $canEdit = $isOwner || ($sharedEntry && $sharedEntry->pivot->role === 'editor');

        return view('notes.show', compact('note', 'safeContent', 'canEdit'));
    }

    public function edit(Note $note)
    {
        $user = Auth::user();
        $isOwner = $note->user_id === $user->id;
        $isEditor = $note->sharedUsers()
            ->where('user_id', $user->id)
            ->where('shared_notes.role', 'editor')
            ->exists();

        if (!$isOwner && !$isEditor) {
            abort(403, 'Bạn không có quyền chỉnh sửa ghi chú này.');
        }

        if ($note->password) {
            $unlocked = session('unlocked_notes', []);
            if (!in_array($note->id, $unlocked, true)) {
                return view('notes.unlock', compact('note'));
            }
        }

        $labels = Label::where('user_id', $user->id)->get();
        return view('notes.edit', compact('note', 'labels'));
    }

    public function update(Request $request, Note $note)
    {
        $isOwner = $note->user_id === Auth::id();
        $isEditor = $note->sharedUsers()
            ->where('user_id', Auth::id())
            ->where('shared_notes.role', 'editor')
            ->exists();

        if (!$isOwner && !$isEditor) {
            abort(403, 'Bạn không có quyền lưu chỉnh sửa ghi chú này.');
        }

        // Ngăn chặn gửi PUT trực tiếp để ghi đè ghi chú đang khóa mật khẩu
        if ($note->password) {
            $unlocked = session('unlocked_notes', []);
            if (!in_array($note->id, $unlocked, true)) {
                abort(403, 'Ghi chú đang được khóa mật khẩu. Vui lòng mở khóa trước khi chỉnh sửa.');
            }
        }

        $request->validate([
            'title' => 'required|max:255',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ], [
            'images.*.max' => 'Mỗi ảnh không được vượt quá 2MB.',
            'images.*.image' => 'File tải lên phải là định dạng hình ảnh.',
        ]);

        $updateData = [
            'title' => $request->title,
            'content' => $this->sanitizeHtml($request->content),
        ];

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads'), $filename);
                $note->images()->create(['image_path' => 'uploads/' . $filename]);
            }
        }

        $note->update($updateData);

        if ($isOwner) {
            if ($request->has('labels')) {
                $note->labels()->sync($request->labels);
            } else {
                $note->labels()->detach();
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã lưu tự động lúc ' . now()->format('H:i:s'),
            ]);
        }

        return redirect()->route('notes.index')->with('success', '✏️ Đã cập nhật ghi chú thành công!');
    }

    public function destroy(Note $note)
    {
        if ($note->user_id !== Auth::id()) {
            abort(403);
        }

        // Dọn dẹp file ảnh vật lý tránh rác ổ đĩa
        if ($note->image_path) {
            $legacyPath = public_path($note->image_path);
            if (is_file($legacyPath)) {
                @unlink($legacyPath);
            }
        }

        foreach ($note->images as $image) {
            if ($image->image_path) {
                $fullPath = public_path($image->image_path);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }

        $note->delete();

        return redirect()->route('notes.index')->with('success', '🗑️ Đã xóa ghi chú!');
    }

    public function togglePin(Note $note)
    {
        if ($note->user_id !== Auth::id()) {
            abort(403);
        }

        $note->timestamps = false;
        $note->update([
            'pinned_at' => $note->pinned_at ? null : now(),
        ]);

        return back()->with('success', $note->pinned_at ? '📌 Đã ghim ghi chú lên đầu!' : '📍 Đã bỏ ghim ghi chú!');
    }

    public function deleteImage($id)
    {
        $image = NoteImage::findOrFail($id);

        if ($image->note->user_id !== Auth::id()) {
            return response()->json(['success' => false], 403);
        }

        if ($image->image_path) {
            $fullPath = public_path($image->image_path);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $image->delete();

        return response()->json(['success' => true, 'message' => 'Đã xóa ảnh']);
    }
}
