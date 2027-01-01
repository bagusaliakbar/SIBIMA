import tinymce from 'tinymce/tinymce';
import 'tinymce/models/dom/model';
import 'tinymce/themes/silver/theme';
import 'tinymce/icons/default/icons';
import 'tinymce/skins/ui/oxide/skin.min.css';
import contentUiCss from 'tinymce/skins/ui/oxide/content.min.css?inline';
import contentCss from 'tinymce/skins/content/default/content.min.css?inline';

// Open-source GPL plugins
import 'tinymce/plugins/advlist';
import 'tinymce/plugins/autolink';
import 'tinymce/plugins/lists';
import 'tinymce/plugins/link';
import 'tinymce/plugins/image';
import 'tinymce/plugins/charmap';
import 'tinymce/plugins/searchreplace';
import 'tinymce/plugins/visualblocks';
import 'tinymce/plugins/code';
import 'tinymce/plugins/fullscreen';
import 'tinymce/plugins/table';
import 'tinymce/plugins/wordcount';
import 'tinymce/plugins/pagebreak';
import 'tinymce/plugins/quickbars';

const academicContentCss = `
body {
    font-family: "Times New Roman", Times, serif;
    font-size: 12pt;
    line-height: 1.75;
    color: #111827;
    background: #ffffff;
    max-width: 210mm;
    margin: 18px auto;
    padding: 20px 28px;
}
h1 { font-size: 16pt; font-weight: bold; text-align: center; margin: 0 0 12pt; }
h2 { font-size: 14pt; font-weight: bold; margin: 10pt 0 6pt; }
h3 { font-size: 14pt; font-weight: bold; margin: 8pt 0 6pt; }
h4 { font-size: 13pt; font-weight: bold; margin: 8pt 0 4pt; }
p { margin: 0 0 6pt; }
blockquote { margin: 0 0 6pt 1.25cm; padding-left: 0.5cm; border-left: 2px solid #cbd5e1; line-height: 1.25; }
pre { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px 10px; font-family: "Lucida Console", "Courier New", monospace; font-size: 10pt; line-height: 1.2; border-radius: 4px; }
table { border-collapse: collapse; width: 100%; margin: 8pt 0; font-family: Arial, Helvetica, sans-serif; font-size: 9pt; }
th, td { border: 1px solid #64748b; padding: 5px 8px; vertical-align: top; }
th { background: #f1f5f9; font-weight: bold; text-align: center; }
figure.image, figure.capstone-figure { display: block; margin: 10pt auto; text-align: center; }
figure.capstone-figure.w-25 { width: 25%; }
figure.capstone-figure.w-50 { width: 50%; }
figure.capstone-figure.w-75 { width: 75%; }
figure.capstone-figure.w-100 { width: 100%; }
figure.capstone-figure.align-left { margin-left: 0; margin-right: auto; text-align: left; }
figure.capstone-figure.align-center { margin-left: auto; margin-right: auto; text-align: center; }
figure.capstone-figure.align-right { margin-left: auto; margin-right: 0; text-align: right; }
figure.image img, figure.capstone-figure img, img { max-width: 100%; height: auto; }
figure.image figcaption, figure.capstone-figure figcaption { font-family: "Times New Roman", Times, serif; font-size: 10pt; color: #334155; margin-top: 4pt; text-align: center; }
.text-left { text-align: left; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.text-justify { text-align: justify; }
.font-tnr { font-family: "Times New Roman", Times, serif; }
.font-arial { font-family: Arial, Helvetica, sans-serif; }
.font-mono { font-family: "Lucida Console", "Courier New", monospace; }
.fs-9 { font-size: 9pt; }
.fs-10 { font-size: 10pt; }
.fs-11 { font-size: 11pt; }
.fs-12 { font-size: 12pt; }
.fs-13 { font-size: 13pt; }
.fs-14 { font-size: 14pt; }
.fs-16 { font-size: 16pt; }
.fs-18 { font-size: 18pt; }
.fs-20 { font-size: 20pt; }
.fs-24 { font-size: 24pt; }
.lh-10 { line-height: 1; }
.lh-115 { line-height: 1.15; }
.lh-15 { line-height: 1.5; }
.lh-20 { line-height: 2; }
.tc-slate { color: #475569; }
.tc-red { color: #dc2626; }
.tc-blue { color: #2563eb; }
.tc-green { color: #15803d; }
.tc-orange { color: #ea580c; }
mark { background: #fef08a; padding: 0 2px; }
`;

window.mountCapstoneTinyMCE = function (el, state) {
    if (!el || state._mounted) return;
    state._mounted = true;

    if (tinymce.get(el.id)) {
        tinymce.get(el.id).remove();
    }

    const uploadFileToServer = async (fileOrBlob, filename = 'gambar.png') => {
        const fd = new FormData();
        fd.append('image', fileOrBlob, filename);
        const res = await fetch(state.uploadUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': state.csrfToken,
            },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.url) {
            throw new Error(data.message || 'Gagal mengunggah gambar (maks. 3 MB, JPG/PNG/WebP).');
        }
        return data.url;
    };

    tinymce.init({
        target: el,
        license_key: 'gpl',
        skin: false,
        content_css: false,
        content_style: `${contentUiCss}\n${contentCss}\n${academicContentCss}`,
        height: 580,
        min_height: 460,
        resize: true,
        branding: false,
        promotion: false,
        menubar: 'file edit view insert format table',
        menu: {
            file: { title: 'File', items: 'newdocument restoredraft | preview print' },
            edit: { title: 'Edit', items: 'undo redo | cut copy paste pastetext | selectall | searchreplace' },
            view: { title: 'View', items: 'visualblocks | preview fullscreen' },
            insert: { title: 'Insert', items: 'image link | table hr pagebreak charmap | code' },
            format: { title: 'Format', items: 'bold italic underline strikethrough superscript subscript | blocks fontfamily fontsize align lineheight | forecolor backcolor | removeformat' },
            table: { title: 'Table', items: 'inserttable | cell row column | advtablesort | tableprops deletetable' },
        },
        plugins: 'advlist autolink lists link image charmap searchreplace visualblocks code fullscreen table wordcount pagebreak quickbars',
        toolbar_mode: 'sliding',
        toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | lineheight | table image link charmap pagebreak hr | removeformat searchreplace fullscreen',
        font_family_formats: 'Times New Roman="Times New Roman", Times, serif; Arial=Arial, Helvetica, sans-serif; Lucida Console="Lucida Console", "Courier New", monospace',
        font_size_formats: '9pt 10pt 11pt 12pt 13pt 14pt 16pt 18pt 20pt 24pt',
        line_height_formats: '1 1.15 1.5 2',
        block_formats: 'Paragraf=p; Judul (H2)=h2; Sub Judul (H3)=h3; Sub-Sub (H4)=h4; Kutipan=blockquote; Blok Kode=pre',
        image_caption: true,
        image_advtab: true,
        automatic_uploads: true,
        paste_data_images: true,
        object_resizing: true,
        relative_urls: false,
        remove_script_host: true,
        table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol | tablemergecells tablesplitcells',
        quickbars_selection_toolbar: 'bold italic underline | quicklink h2 h3 blockquote',
        quickbars_insert_toolbar: false,
        images_upload_handler: (blobInfo) => {
            state.uploading = true;
            state.saveMessage = 'Mengunggah gambar...';
            return uploadFileToServer(blobInfo.blob(), blobInfo.filename())
                .then((url) => {
                    state.saveMessage = 'Gambar berhasil diunggah.';
                    return url;
                })
                .catch((err) => {
                    state.saveState = 'error';
                    state.saveMessage = err.message || 'Gagal mengunggah gambar.';
                    throw err;
                })
                .finally(() => {
                    state.uploading = false;
                });
        },
        file_picker_types: 'image',
        file_picker_callback: (callback) => {
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/jpeg,image/png,image/webp');
            input.onchange = async function () {
                const file = this.files && this.files[0];
                if (!file) return;
                if (file.size > 3 * 1024 * 1024) {
                    state.saveState = 'error';
                    state.saveMessage = 'Ukuran gambar maksimal 3 MB.';
                    return;
                }
                state.uploading = true;
                state.saveMessage = 'Mengunggah gambar...';
                try {
                    const url = await uploadFileToServer(file, file.name);
                    const alt = file.name.replace(/\.[^/.]+$/, '').replace(/[-_]+/g, ' ').trim();
                    callback(url, { alt });
                    state.saveMessage = 'Gambar berhasil disisipkan.';
                } catch (err) {
                    state.saveState = 'error';
                    state.saveMessage = err.message || 'Gagal mengunggah gambar.';
                } finally {
                    state.uploading = false;
                }
            };
            input.click();
        },
        setup: (editor) => {
            editor.on('init', () => {
                state.editorInstance = editor;
                state.recount();
            });
            editor.on('input change undo redo', () => {
                state.markDirty();
            });
        },
    });
};

window.dispatchEvent(new CustomEvent('capstone-tinymce-ready'));
