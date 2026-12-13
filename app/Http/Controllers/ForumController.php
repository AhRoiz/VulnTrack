<?php

namespace App\Http\Controllers;

use App\Services\ForumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForumController extends Controller
{
    public function __construct(private ForumService $forumService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $categories = $this->forumService->categories();
        $counts = $this->forumService->categoryCounts();

        $activeThread = null;
        $replies = collect();
        $isSubscribed = false;
        $threads = collect();

        $rawThread = (string) $request->query('thread', '');
        if ($rawThread !== '') {
            if (! ctype_digit($rawThread)) {
                abort(404, 'Topik diskusi tidak ditemukan.');
            }
            $activeThread = $this->forumService->findThread((int) $rawThread);
            if ($activeThread === null) {
                abort(404, 'Topik diskusi tidak ditemukan.');
            }
            $activeCategorySlug = (string) $activeThread->category;
            $activeCategory = $this->forumService->findCategory($activeCategorySlug);
            $replies = $activeThread->replies;
            $isSubscribed = $this->forumService->isSubscribed($activeThread, $user->id);
        } else {
            $rawCategory = trim((string) $request->query('category', ''));
            $activeCategory = $rawCategory !== '' ? $this->forumService->findCategory($rawCategory) : null;
            $activeCategorySlug = $activeCategory ? $activeCategory['slug'] : '';
            $threads = $this->forumService->threads($activeCategorySlug !== '' ? $activeCategorySlug : null);
        }

        return view('forum.index', compact(
            'user',
            'categories',
            'counts',
            'activeThread',
            'activeCategory',
            'activeCategorySlug',
            'replies',
            'isSubscribed',
            'threads'
        ));
    }

    public function storeThread(Request $request): RedirectResponse
    {
        $categories = array_keys($this->forumService->categories());

        $validator = Validator::make($request->all(), [
            'category' => ['required', Rule::in($categories)],
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'subscribe' => ['nullable'],
        ], [
            'category.required' => 'Pilih kategori subforum yang valid.',
            'category.in' => 'Pilih kategori subforum yang valid.',
            'subject.required' => 'Subjek topik wajib diisi (5 sampai 150 karakter).',
            'subject.min' => 'Subjek topik wajib diisi (5 sampai 150 karakter).',
            'subject.max' => 'Subjek topik wajib diisi (5 sampai 150 karakter).',
            'message.required' => 'Pesan pembuka wajib diisi (10 sampai 3000 karakter).',
            'message.min' => 'Pesan pembuka wajib diisi (10 sampai 3000 karakter).',
            'message.max' => 'Pesan pembuka wajib diisi (10 sampai 3000 karakter).',
        ]);

        if ($validator->fails()) {
            $returnCat = trim((string) $request->input('return_category', ''));
            $params = ($returnCat !== '' && $this->forumService->findCategory($returnCat) !== null)
                ? ['category' => $returnCat]
                : [];

            return redirect()->route('forum.index', $params)
                ->withErrors($validator, 'createThread')
                ->withInput(array_merge($request->all(), ['_form' => 'create_thread']))
                ->with('toast', ['type' => 'danger', 'message' => 'Periksa kembali kategori, subjek, dan pesan pembuka topik.']);
        }

        $thread = $this->forumService->createThread($request->all(), $request->user());

        return redirect()->route('forum.index', ['thread' => $thread->id])
            ->with('toast', ['type' => 'success', 'message' => 'Topik diskusi baru berhasil dipublikasikan.']);
    }

    public function storeReply(Request $request, int $thread): RedirectResponse
    {
        $post = $this->forumService->findThread($thread);
        if ($post === null) {
            abort(404, 'Topik diskusi tidak ditemukan.');
        }

        $validator = Validator::make($request->all(), [
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ], [
            'message.required' => 'Isi balasan wajib diisi (5 sampai 3000 karakter).',
            'message.min' => 'Isi balasan wajib diisi (5 sampai 3000 karakter).',
            'message.max' => 'Isi balasan wajib diisi (5 sampai 3000 karakter).',
        ]);

        if ($validator->fails()) {
            return redirect()->route('forum.index', ['thread' => $post->id])
                ->withErrors($validator, 'replyThread')
                ->withInput(array_merge($request->all(), ['_form' => 'reply_thread']))
                ->with('toast', ['type' => 'danger', 'message' => 'Periksa kembali isi pesan balasan Anda.']);
        }

        $this->forumService->addReply($post, (string) $request->input('message'), $request->user());

        return redirect()->route('forum.index', ['thread' => $post->id])
            ->with('toast', ['type' => 'success', 'message' => 'Balasan diskusi berhasil dikirim.']);
    }

    public function toggleSubscribe(Request $request, int $thread): RedirectResponse
    {
        $post = $this->forumService->findThread($thread);
        if ($post === null) {
            abort(404, 'Topik diskusi tidak ditemukan.');
        }

        $nowSubscribed = $this->forumService->toggleSubscribe($post, $request->user());

        return redirect()->route('forum.index', ['thread' => $post->id])
            ->with('toast', [
                'type' => 'success',
                'message' => $nowSubscribed
                    ? 'Anda mengikuti topik ini. Indikator pembaruan diaktifkan.'
                    : 'Anda berhenti mengikuti pembaruan topik ini.',
            ]);
    }
}
