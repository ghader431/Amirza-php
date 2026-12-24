(function () {
    'use strict';

    const API = 'create_string.php';
    const DEFAULT_COUNT = 500;
    const $ = (id) => document.getElementById(id);

    const isLight = () => document.documentElement.getAttribute('data-theme') === 'light';
    const palette = () => isLight()
        ? {background: '#ffffff', color: '#1b2347', cancelButtonColor: '#8a94bd'}
        : {background: '#121a33', color: '#e8ecff', cancelButtonColor: '#3a4470'};

    const Toast = {
        fire: (opts) => Swal.fire(Object.assign({
            toast: true,
            position: 'bottom-left',
            showConfirmButton: false,
            timer: 1800,
            timerProgressBar: true
        }, palette(), opts))
    };

    const dialog = {
        fire: (opts) => Swal.fire(Object.assign({
            confirmButtonColor: '#7c5cff',
            confirmButtonText: 'باشه'
        }, palette(), opts))
    };

    function normalizePersian(text, foldAlef = false) {
        let out = String(text || '')
            .replace(/[\s\u200C\u200B\uFEFF]+/g, '')
            .replace(/[يیى]/g, 'ی')
            .replace(/[كک]/g, 'ک')
            .replace(/ة/g, 'ه')
            .replace(/[أإٱ]/g, 'ا');
        if (foldAlef) {
            out = out.replace(/آ/g, 'ا');
        }
        return out;
    }

    const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[c]));

    function post(data) {
        return axios.post(API, new URLSearchParams(data), {timeout: 60000});
    }

    function toLength(value, fallback) {
        const raw = String(value ?? '').trim();
        if (raw === '') return fallback;
        const n = parseInt(raw, 10);
        if (!Number.isFinite(n) || n < 0) return fallback;
        return Math.min(n, 20);
    }

    function getErrorMessage(err, fallback) {
        return (err && err.response && err.response.data && err.response.data.error)
            || (err && err.message)
            || fallback;
    }

    async function run() {
        const letters = $('string').value.trim();
        if (letters === '') {
            dialog.fire({icon: 'warning', title: 'حروف وارد نشده', text: 'لطفاً حروف مورد نظر را وارد کنید.'});
            $('string').focus();
            return;
        }

        const btn = $('show-result');
        const onlyWords = $('only-words').checked;
        const saveMode = $('save-string').checked;
        const foldAlef = $('fold-alef').checked;
        const length = toLength($('length').value, 5);

        btn.disabled = true;
        $('total-count').textContent = '0';
        $('total-count').title = '';
        $('saved-count').textContent = '0';
        $('result').innerHTML = '<div class="empty"><div><div class="spinner"></div><p>در حال جستجوی کلمات...</p></div></div>';

        try {
            const {data} = await post({
                string: letters,
                count: DEFAULT_COUNT,
                length,
                action: 'get-string',
                'save-string': saveMode ? 1 : 0,
                'only-words': onlyWords ? 1 : 0,
                'fold-alef': foldAlef ? 1 : 0
            });
            if (!data || data.ok === false) {
                throw new Error((data && data.error) || 'پاسخ نامعتبر از سرور');
            }
            render(data, saveMode);
        } catch (err) {
            $('result').innerHTML = '';
            dialog.fire({
                icon: 'error',
                title: 'خطا در ارتباط با سرور',
                text: getErrorMessage(err, 'دوباره تلاش کنید.')
            });
        } finally {
            btn.disabled = false;
        }
    }

    function render(payload, saveMode) {
        const box = $('result');
        const list = Array.isArray(payload.words) ? payload.words : [];

        if (!list.length) {
            $('total-count').textContent = '0';
            $('saved-count').textContent = '0';
            box.innerHTML = '<div class="empty"><div><i class="fa fa-search"></i><p>نتیجه‌ای یافت نشد.</p></div></div>';
            return;
        }

        const collator = new Intl.Collator('fa');
        list.sort((a, b) => {
            const savedDiff = Number(Boolean(b.saved)) - Number(Boolean(a.saved));
            return savedDiff || collator.compare(a.str, b.str);
        });

        $('total-count').textContent = String(list.length);
        $('saved-count').textContent = String(list.filter((w) => w.saved).length);
        if (typeof payload.elapsedMs === 'number') {
            $('total-count').title = 'زمان پردازش: ' + payload.elapsedMs + ' میلی‌ثانیه';
        }

        const html = list.map((item) => {
            const isSaved = Boolean(item.saved);
            const word = escapeHtml(item.str);
            const idAttr = item.id ? ` data-id="${Number(item.id)}"` : '';
            const icon = saveMode
                ? `<i class="fa ${isSaved ? 'fa-trash-o del-string text-danger' : 'fa-floppy-o save-string text-info'}"${idAttr} data-str="${word}" title="${isSaved ? 'حذف از ذخیره‌ها' : 'ذخیره کلمه'}"></i>`
                : '';
            return `<div class="chars-div" data-word="${word}"><div class="chars ${isSaved ? 'bg-success' : ''}">${icon}<span class="chars-text">${word}</span></div></div>`;
        }).join('');

        box.innerHTML = `<div class="grid" id="grid">${html}</div>`;
        search();
    }

    // الگو: هر # (یا _ و ?) یعنی «یک حرف دلخواه»؛ مثلاً م##ا ← معنا، مانا، مینا
    function matches(word, filter) {
        const w = Array.from(word);
        const f = Array.from(filter);
        const isWild = (c) => c === '#' || c === '_' || c === '?';

        if (!f.some(isWild)) {
            return word.indexOf(filter) === 0;
        }
        return w.length === f.length && f.every((c, i) => isWild(c) || c === w[i]);
    }

    function search() {
        const foldAlef = $('fold-alef').checked;
        const filter = normalizePersian($('search').value, foldAlef);

        document.querySelectorAll('.chars-div').forEach((el) => {
            const word = normalizePersian(el.dataset.word || el.textContent, foldAlef);
            el.hidden = filter !== '' && !matches(word, filter);
        });
    }

    function swapIcon(icon, saving, id) {
        const card = icon.closest('.chars');
        const savedEl = $('saved-count');
        savedEl.textContent = String(Math.max(0, parseInt(savedEl.textContent, 10) + (saving ? 1 : -1)));
        icon.classList.remove('fa-floppy-o', 'save-string', 'text-info', 'fa-trash-o', 'del-string', 'text-danger');
        if (saving) {
            icon.classList.add('fa-trash-o', 'del-string', 'text-danger');
            icon.title = 'حذف از ذخیره‌ها';
            if (id) icon.dataset.id = String(id);
            card.classList.add('bg-success');
        } else {
            icon.classList.add('fa-floppy-o', 'save-string', 'text-info');
            icon.title = 'ذخیره کلمه';
            delete icon.dataset.id;
            card.classList.remove('bg-success');
        }
    }

    async function saveWord(icon) {
        const str = icon.dataset.str;
        try {
            const {data} = await post({str, action: 'save-string'});
            if (!data || !data.ok) {
                throw new Error((data && data.error) || 'ذخیره انجام نشد');
            }
            swapIcon(icon, true, data.id);
            Toast.fire({icon: 'success', title: 'ذخیره شد: ' + str});
        } catch (err) {
            dialog.fire({icon: 'error', title: 'ذخیره انجام نشد', text: getErrorMessage(err, 'دوباره تلاش کنید.')});
        }
    }

    async function deleteWord(icon) {
        const str = icon.dataset.str;
        const confirm = await dialog.fire({
            icon: 'question',
            title: 'حذف کلمه؟',
            text: '«' + str + '» از کلمات ذخیره‌شده حذف شود؟',
            showCancelButton: true,
            confirmButtonColor: '#ff5d73',
            confirmButtonText: 'بله، حذف شود',
            cancelButtonText: 'انصراف'
        });
        if (!confirm.isConfirmed) return;

        try {
            const {data} = await post({id: icon.dataset.id || '', str, action: 'del-string'});
            if (!data || !data.ok) {
                throw new Error((data && data.error) || 'حذف انجام نشد');
            }
            swapIcon(icon, false);
            Toast.fire({icon: 'success', title: 'حذف شد'});
        } catch (err) {
            dialog.fire({icon: 'error', title: 'حذف انجام نشد', text: getErrorMessage(err, 'دوباره تلاش کنید.')});
        }
    }

    function pageScroll(direction) {
        const row = document.querySelector('.chars-div:not([hidden])');
        const overlap = (row ? row.offsetHeight : 60) + 10;
        const step = Math.max(window.innerHeight - overlap - 20, 100);
        window.scrollBy({top: direction * step, behavior: 'smooth'});
    }

    function toggleFab() {
        $('fab-group').hidden = !document.getElementById('grid') || document.documentElement.scrollHeight <= window.innerHeight;
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem('theme', theme); } catch (e) {}
        $('theme-toggle').innerHTML = theme === 'light' ? '<i class="fa fa-moon-o"></i>' : '<i class="fa fa-sun-o"></i>';
        $('theme-toggle').title = theme === 'light' ? 'تم تیره' : 'تم روشن';
    }

    document.addEventListener('DOMContentLoaded', () => {
        applyTheme(isLight() ? 'light' : 'dark');
        $('theme-toggle').addEventListener('click', () => applyTheme(isLight() ? 'dark' : 'light'));

        $('page-up').addEventListener('click', () => pageScroll(-1));
        $('page-down').addEventListener('click', () => pageScroll(1));
        $('to-top').addEventListener('click', () => window.scrollTo({top: 0, behavior: 'smooth'}));
        window.addEventListener('scroll', toggleFab, {passive: true});
        window.addEventListener('resize', toggleFab);
        new MutationObserver(toggleFab).observe($('result'), {childList: true, subtree: true, attributes: true, attributeFilter: ['hidden']});

        $('show-result').addEventListener('click', run);
        ['length', 'string'].forEach((id) =>
            $(id).addEventListener('keydown', (e) => { if (e.key === 'Enter') run(); }));
        $('search').addEventListener('input', search);
        $('fold-alef').addEventListener('change', search);

        $('result').addEventListener('click', (e) => {
            const icon = e.target.closest('i.save-string, i.del-string');
            if (!icon) return;
            icon.classList.contains('save-string') ? saveWord(icon) : deleteWord(icon);
        });
    });
})();
