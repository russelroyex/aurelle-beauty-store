// The admin's HTML editor: Jodit 4 (MIT licence), for every <textarea data-rich>.
// Loaded on demand by rich-text.js, as a separate chunk.
//
// Everything is bundled by Vite: no CDN, no code downloaded at run time. The HTML view uses a
// plain text box ('area'), not the ACE editor Jodit would otherwise fetch from a CDN.
// Whatever is saved is cleaned again on the server (App\Support\RichText).
import { Jodit } from 'jodit';
// The plain 'jodit' entry loads only the core plugins; this adds the rest (HTML view, full screen,
// alignment, paste clean-up, video…). Plugins listed in disablePlugins below never start.
import 'jodit/esm/plugins/all.js';
import 'jodit/es2021/jodit.min.css';
import './html-editor.css';

// Exactly what App\Support\RichText keeps; the server cleans again on save.
// Format: tag[attr|attr], with a/b for tags that mean the same thing.
const VALID_ELEMENTS = [
    'p[style]', 'br', 'div', 'h2[style]', 'h3[style]', 'h4[style]',
    'strong/b', 'em/i', 'u', 's', 'del',
    'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr',
    'a[href|title|target]',
    'img[src|alt|title|width|height]', 'figure', 'figcaption',
    'video[src|controls|poster|width|height|preload|playsinline|muted|loop]',
    'iframe[src|title|width|height|allowfullscreen|allow|loading|frameborder]',
    'table', 'thead', 'tbody', 'tr', 'th[colspan|rowspan|style]', 'td[colspan|rowspan|style]', 'colgroup', 'col',
];

// The same list in the shape Jodit's cleaner wants: { p: { style: true }, br: true, ... }.
const ALLOW_TAGS = Object.fromEntries(VALID_ELEMENTS.flatMap((rule) => {
    const [, tags, attrs] = rule.match(/^([a-z0-9/]+)(?:\[(.*)\])?$/);
    const value = attrs ? Object.fromEntries(attrs.split('|').map((a) => [a, true])) : true;
    return tags.split('/').map((tag) => [tag, value]);
}));

const EMBEDS = ['https://www.youtube-nocookie.com/embed/', 'https://www.youtube.com/embed/', 'https://player.vimeo.com/video/'];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const nonce = () => document.querySelector('script[nonce]')?.nonce || '';

// A YouTube / Vimeo / .mp4 address → the HTML the server keeps, or null.
export function videoHtml(url) {
    url = String(url || '').trim();
    let m = url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{6,})/i);
    if (m) return `<iframe src="https://www.youtube-nocookie.com/embed/${m[1]}" width="560" height="315" frameborder="0" allowfullscreen="allowfullscreen" loading="lazy"></iframe>`;
    m = url.match(/vimeo\.com\/(?:video\/)?(\d+)/i);
    if (m) return `<iframe src="https://player.vimeo.com/video/${m[1]}" width="560" height="315" frameborder="0" allowfullscreen="allowfullscreen" loading="lazy"></iframe>`;
    if (EMBEDS.some((p) => url.startsWith(p))) return `<iframe src="${esc(url)}" width="560" height="315" frameborder="0" allowfullscreen="allowfullscreen" loading="lazy"></iframe>`;
    if (/^(https:\/\/|\/(?!\/))\S+\.(mp4|webm|m4v)(\?\S*)?$/i.test(url)) return `<video src="${esc(url)}" controls="controls" preload="metadata"></video>`;
    return null;
}

export function mount(textarea) {
    let labels = {};
    try { labels = JSON.parse(textarea.dataset.labels || '{}'); } catch { /* defaults below */ }
    const t = (k, d) => labels[k] || d;
    const rtl = (textarea.getAttribute('dir') || '') === 'rtl';
    const rows = parseInt(textarea.getAttribute('rows') || '6', 10);
    const uploadUrl = textarea.dataset.uploadUrl;
    const lang = document.documentElement.lang === 'ar' ? 'ar' : 'en';
    const heading = t('heading', 'Heading');

    const editor = Jodit.make(textarea, {
        language: lang,
        direction: rtl ? 'rtl' : 'ltr',
        nonce: nonce(),
        theme: 'default',
        // One toolbar at every width; it wraps onto a second row on small screens.
        toolbarAdaptive: false,
        toolbarButtonSize: 'middle',
        toolbarSticky: false,
        minHeight: Math.max(180, rows * 26 + 70),
        height: Math.max(180, rows * 26 + 110),
        allowResizeX: false,
        allowResizeY: true,
        showCharsCounter: false,
        showWordsCounter: false,
        showXPathInStatusbar: false,
        hidePoweredByJodit: true,
        globalFullSize: true,
        // The HTML view: a plain text box, nothing fetched from a CDN.
        sourceEditor: 'area',
        beautifyHTML: false,
        disablePlugins: ['ai-assistant', 'speech-recognize', 'about', 'print', 'preview', 'spellcheck', 'debug', 'stat', 'class-span', 'font', 'color', 'line-height', 'symbols', 'copy-format', 'search', 'file', 'paste-storage'],
        buttons: [
            'undo', 'redo', '|', 'paragraph', '|', 'bold', 'italic', 'underline', 'strikethrough', '|',
            'link', 'ul', 'ol', 'hr', '|', 'left', 'center', 'right', '|',
            'image', 'htmlvideo', 'table', '|', 'eraser', '|', 'source', 'fullsize',
        ],
        controls: {
            paragraph: {
                list: {
                    p: t('paragraph', 'Paragraph'),
                    h2: `${heading} 2`,
                    h3: `${heading} 3`,
                    h4: `${heading} 4`,
                    blockquote: t('quote', 'Quote'),
                },
            },
            // YouTube, Vimeo or an .mp4 address; anything else is refused with a reason.
            htmlvideo: {
                icon: 'video',
                tooltip: t('video', 'Video'),
                exec: (jodit) => {
                    jodit.prompt(t('video_help', 'A YouTube or Vimeo link, or the address of an .mp4 file.'), t('video', 'Video'), (value) => {
                        const html = videoHtml(value);
                        if (!html) {
                            jodit.alert(t('video_bad', 'Use a YouTube or Vimeo link, or an .mp4 address.'));
                            return false;
                        }
                        jodit.s.insertHTML(`<p>${html}</p>`);
                    }, 'https://');
                },
            },
        },
        // Pasted HTML is kept as text formatting only; Word junk is cleaned.
        askBeforePasteHTML: false,
        askBeforePasteFromWord: false,
        defaultActionOnPaste: 'insert_clear_html',
        link: { noFollowCheckbox: false, modeClassName: false, openInNewTabCheckbox: true, processVideoLink: false },
        image: { editClass: false, editStyle: false, editId: false, editBorderRadius: false, editMargins: false, editAlign: false, useImageEditor: false, editSize: false, showPreview: true },
        table: { allowCellResize: false },
        cleanHTML: { allowTags: ALLOW_TAGS, removeEmptyElements: false, fillEmptyParagraph: false },
        enter: 'p',
        // Pictures go to the media library (resized to WebP), like everywhere else in the admin.
        uploader: {
            url: uploadUrl || '',
            insertImageAsBase64URI: false,
            imagesExtensions: ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'],
            filesVariableName: () => 'file',
            customUploadFunction: async (formData) => {
                if (!uploadUrl) throw new Error(t('upload_failed', 'Could not upload that picture.'));
                const file = formData.get('file');
                const data = new FormData();
                data.append('file', file, file?.name || 'image');
                const response = await fetch(uploadUrl, { method: 'POST', body: data, headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const media = await response.json().catch(() => ({}));
                if (!response.ok || !media.url) {
                    return { success: false, time: '', data: { messages: [media?.errors?.file?.[0] || media?.message || t('upload_failed', 'Could not upload that picture.')], files: [], baseurl: '' } };
                }
                return { success: true, time: '', data: { messages: [], files: [media.url], isImages: [true], baseurl: '' } };
            },
            isSuccess: (resp) => resp.success,
            getMessage: (resp) => (resp.data?.messages || []).join(' '),
            process: (resp) => resp.data,
            // Put the picture where the cursor was before the picture box opened.
            defaultHandlerSuccess(data) {
                const jodit = this.j || this;
                jodit.s.restore?.();
                (data.files || []).forEach((file) => jodit.s.insertImage((data.baseurl || '') + file, null, null));
            },
        },
        imageDefaultWidth: null,
        style: { fontFamily: 'Inter, "IBM Plex Sans Arabic", system-ui, sans-serif' },
    });

    // Keep the textarea up to date on every change, and tell the page (unsaved-changes bars).
    // Jodit tidies the HTML when it loads; that is not a change by the user, so the tidied
    // copy becomes the starting point without an input event.
    let last;
    let ready = false;
    const sync = () => {
        if (!ready) return;
        if (textarea.value !== editor.value) textarea.value = editor.value;
        if (textarea.value !== last) {
            last = textarea.value;
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        }
    };
    editor.events.on('change afterInsertImage afterInsertNode filesWereUploaded blur', () => setTimeout(sync, 0));
    // Whatever happens, the form always sends what the editor shows.
    textarea.form?.addEventListener('submit', () => { if (ready) textarea.value = editor.value; }, true);
    setTimeout(() => {
        textarea.value = editor.value;
        last = textarea.value;
        ready = true;
    }, 0);

    editor.container.classList.add('nx-editor');
    editor.container.classList.toggle('is-error', textarea.classList.contains('admin-field-error'));
    textarea.dispatchEvent(new CustomEvent('rich:ready', { bubbles: true }));

    return editor;
}
