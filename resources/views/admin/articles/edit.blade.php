@extends('admin.layouts.app')
@section('title', '编辑文章')
@section('page-title', '编辑文章')

@section('content')
<form method="POST" action="{{ route('admin.articles.update', $article) }}" id="article-form" enctype="multipart/form-data">
@csrf @method('PUT')
<div class="row g-3">
    <div class="col-lg-9">
        <div class="card mb-3">
            <div class="card-body pb-2">
                <input type="text" name="title"
                       class="form-control form-control-lg border-0 px-0 fw-bold @error('title') is-invalid @enderror"
                       placeholder="输入文章标题..." value="{{ old('title', $article->title) }}" style="font-size:1.4rem;" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center gap-2 py-2 flex-wrap">
                <div class="d-flex align-items-center border rounded overflow-hidden" style="flex-shrink:0">
                    <button type="button" id="btn-mode-md" onclick="switchEditorMode('markdown')"
                            class="btn btn-sm px-3 py-1"
                            style="border-radius:0;border:none;background:#4f46e5;color:#fff;font-size:.8rem;">
                        <i class="bi bi-markdown me-1"></i>Markdown
                    </button>
                    <button type="button" id="btn-mode-rich" onclick="switchEditorMode('richtext')"
                            class="btn btn-sm px-3 py-1"
                            style="border-radius:0;border:none;background:transparent;color:#6c757d;font-size:.8rem;">
                        <i class="bi bi-type-bold me-1"></i>富文本
                    </button>
                </div>
                <div id="md-toolbar" class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary active" id="btn-edit" onclick="switchMdTab('edit')">
                        <i class="bi bi-code-slash me-1"></i>编写
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-preview" onclick="switchMdTab('preview')">
                        <i class="bi bi-eye me-1"></i>预览
                    </button>
                </div>
                <div class="ms-auto text-muted small" id="md-wordcount">0 字</div>
            </div>

            <div class="card-body p-0">
                <input type="hidden" name="editor_type" id="editor_type" value="{{ old('editor_type', $article->editor_type ?? 'markdown') }}">

                <div id="area-markdown">
                    <div id="tab-edit">
                        <textarea id="md-editor" name="content"
                                  class="form-control border-0 rounded-0 @error('content') is-invalid @enderror"
                                  placeholder="使用 Markdown 格式编写...">{{ old('content', ($article->editor_type !== 'richtext') ? $article->content : '') }}</textarea>
                        @error('content')<div class="invalid-feedback px-3 pb-2">{{ $message }}</div>@enderror
                    </div>
                    <div id="tab-preview" class="d-none">
                        <div id="md-preview" class="p-4"></div>
                    </div>
                </div>

                <div id="area-richtext" class="d-none">
                    <textarea id="rich-editor" name="content_rich"></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card mb-3">
            <div class="card-header py-2">发布设置</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label small fw-500">状态</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="1" {{ old('status', $article->status)==1?'selected':'' }}>已发布</option>
                        <option value="0" {{ old('status', $article->status)==0?'selected':'' }}>草稿</option>
                    </select>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-cloud-upload me-1"></i>保存更新
                    </button>
                    <a href="{{ route('admin.articles.index') }}" class="btn btn-outline-secondary btn-sm">返回列表</a>
                </div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header py-2">分类与标签</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label small fw-500">分类</label>
                    <input type="text" name="category" class="form-control form-control-sm" value="{{ old('category', $article->category) }}">
                </div>
                <div>
                    <label class="form-label small fw-500">标签 <small class="text-muted">（逗号分隔）</small></label>
                    <input type="text" name="tags" class="form-control form-control-sm" value="{{ old('tags', $article->tags) }}">
                </div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header py-2">摘要</div>
            <div class="card-body">
                <textarea name="summary" class="form-control form-control-sm" rows="4">{{ old('summary', $article->summary) }}</textarea>
            </div>
        </div>
        <div class="card">
            <div class="card-header py-2">封面图</div>
            <div class="card-body">
                <div id="cover-preview" class="mb-2 {{ $article->cover ? '' : 'd-none' }}">
                    <img src="{{ $article->cover ? asset('storage/' . $article->cover) : '' }}" alt="封面预览" style="width:100%;border-radius:6px;object-fit:cover;max-height:160px;">
                </div>
                <input type="file" name="cover" id="coverInput" class="form-control form-control-sm" accept="image/*">
                <div class="form-text">建议尺寸 16:9，不超过 2MB{{ $article->cover ? '。不选择则保留当前封面' : '' }}</div>
                @error('cover')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>
</form>
@endsection

@push('styles')
<style>
    #md-editor { font-family: 'SFMono-Regular', Consolas, monospace; font-size: .875rem; resize: vertical; min-height: 440px; }
    #md-preview { min-height: 440px; overflow-y: auto; }
    #md-preview h1,#md-preview h2,#md-preview h3 { border-bottom:1px solid #e9ecef; padding-bottom:.3rem; margin-top:1.2rem; }
    #md-preview pre { background:#f8f9fa; padding:1rem; border-radius:.375rem; overflow-x:auto; }
    #md-preview code { background:#f1f3f5; padding:.1rem .3rem; border-radius:3px; font-size:.85em; }
    #md-preview blockquote { border-left:4px solid #4f46e5; padding-left:1rem; color:#6c757d; margin:1rem 0; }
    #md-preview table { width:100%; border-collapse:collapse; }
    #md-preview th,#md-preview td { border:1px solid #dee2e6; padding:.5rem; }
    #md-preview th { background:#f8f9fa; }
    #md-preview img { max-width:100%; }
    .tox-tinymce { border:none !important; border-radius:0 !important; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.bootcdn.net/ajax/libs/marked/12.0.0/marked.min.js"></script>
<script src="https://cdn.bootcdn.net/ajax/libs/tinymce/7.6.1/tinymce.min.js" referrerpolicy="origin"></script>
<script>
let tinymceReady = false;
const richInitContent = @json($article->editor_type === 'richtext' ? ($article->content ?? '') : '');

function initTinyMCE() {
    if (tinymceReady) return;
    tinymce.init({
        selector: '#rich-editor',
        base_url: 'https://cdn.bootcdn.net/ajax/libs/tinymce/7.6.1',
        language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@26.5.18/langs7/zh_CN.js',
        language: 'zh_CN',
        height: 480,
        menubar: 'file edit view insert format tools table',
        plugins: [
            'advlist','autolink','lists','link','image','charmap','preview',
            'anchor','searchreplace','visualblocks','code','fullscreen',
            'insertdatetime','media','table','wordcount','emoticons','codesample'
        ],
        toolbar: 'undo redo | styles | bold italic underline strikethrough | ' +
                 'forecolor backcolor | alignleft aligncenter alignright alignjustify | ' +
                 'bullist numlist outdent indent | link image media codesample table | ' +
                 'blockquote hr | removeformat code fullscreen',
        toolbar_sticky: true,
        content_style: 'body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:15px;line-height:1.7;color:#212529;padding:1rem;}',
        images_upload_handler: (blobInfo) => new Promise((resolve) => {
            resolve('data:' + blobInfo.blob().type + ';base64,' + blobInfo.base64());
        }),
        setup(editor) {
            editor.on('init', () => {
                if (richInitContent) editor.setContent(richInitContent);
            });
            editor.on('input change keyup', () => {
                const len = editor.getContent({ format: 'text' }).replace(/\s/g, '').length;
                document.getElementById('md-wordcount').textContent = len + ' 字';
            });
        },
        branding: false,
        promotion: false,
    });
    tinymceReady = true;
}

function switchEditorMode(mode) {
    const mdArea     = document.getElementById('area-markdown');
    const richArea   = document.getElementById('area-richtext');
    const mdBar      = document.getElementById('md-toolbar');
    const btnMd      = document.getElementById('btn-mode-md');
    const btnRich    = document.getElementById('btn-mode-rich');
    const hiddenType = document.getElementById('editor_type');
    const mdTextarea   = document.getElementById('md-editor');
    const richTextarea = document.getElementById('rich-editor');

    hiddenType.value = mode;

    if (mode === 'markdown') {
        mdArea.classList.remove('d-none');
        richArea.classList.add('d-none');
        mdBar.classList.remove('d-none');
        btnMd.style.cssText   = 'border-radius:0;border:none;background:#4f46e5;color:#fff;font-size:.8rem;';
        btnRich.style.cssText = 'border-radius:0;border:none;background:transparent;color:#6c757d;font-size:.8rem;';
        mdTextarea.name   = 'content';
        richTextarea.name = 'content_rich';
        updateMdWordCount();
    } else {
        mdArea.classList.add('d-none');
        richArea.classList.remove('d-none');
        mdBar.classList.add('d-none');
        btnRich.style.cssText = 'border-radius:0;border:none;background:#4f46e5;color:#fff;font-size:.8rem;';
        btnMd.style.cssText   = 'border-radius:0;border:none;background:transparent;color:#6c757d;font-size:.8rem;';
        mdTextarea.name   = 'content_md_bak';
        richTextarea.name = 'content';
        initTinyMCE();
    }
}

function switchMdTab(tab) {
    const mdEditor  = document.getElementById('md-editor');
    const mdPreview = document.getElementById('md-preview');
    if (tab === 'preview') {
        mdPreview.innerHTML = marked.parse(mdEditor.value || '');
        document.getElementById('tab-edit').classList.add('d-none');
        document.getElementById('tab-preview').classList.remove('d-none');
        document.getElementById('btn-edit').classList.remove('active');
        document.getElementById('btn-preview').classList.add('active');
    } else {
        document.getElementById('tab-preview').classList.add('d-none');
        document.getElementById('tab-edit').classList.remove('d-none');
        document.getElementById('btn-preview').classList.remove('active');
        document.getElementById('btn-edit').classList.add('active');
    }
}

function updateMdWordCount() {
    const val = document.getElementById('md-editor').value;
    document.getElementById('md-wordcount').textContent = val.replace(/\s/g, '').length + ' 字';
}

document.getElementById('md-editor').addEventListener('input', updateMdWordCount);

document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        document.getElementById('article-form').submit();
    }
});

// 初始化模式
const initMode = '{{ old("editor_type", $article->editor_type ?? "markdown") }}';
if (initMode === 'richtext') {
    switchEditorMode('richtext');
} else {
    updateMdWordCount();
}

// 封面图预览
document.getElementById('coverInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('cover-preview');
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            preview.classList.remove('d-none');
            preview.querySelector('img').src = ev.target.result;
        };
        reader.readAsDataURL(file);
    } else {
        preview.classList.add('d-none');
    }
});
</script>
@endpush
