(function () {
    'use strict';

    const API = 'create_string.php';
    const DEFAULT_COUNT = 500;
    const ONLY_WORDS_ATTEMPTS = 20000;
    const $ = (id) => document.getElementById(id);

    const isLight = () => document.documentElement.getAttribute('data-theme') === 'light';
    const palette = () => isLight()
        ? {background: '#ffffff', color: '#1b2347', cancelButtonColor: '#8a94bd'}
        : {background: '#121a33', color: '#e8ecff', cancelButtonColor: '#3a4470'};

    // رنگ‌های SweetAlert با تم فعلی هماهنگ می‌شوند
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

    // axios + PHP $_POST: send as application/x-www-form-urlencoded
    function post(data) {
        return axios.post(API, new URLSearchParams(data), {timeout: 60000});
    }

    function toInt(value, fallback) {
        const n = parseInt(value, 10);
        return Number.isFinite(n) && n > 0 ? n : fallback;
    }

    async function run() {
        const letters = $('string').value.trim();
        if (letters === '') {
            dialog.fire({icon: 'warning', title: 'حروف وارد نشده', text: 'لطفاً حروف مورد نظر را وارد کنید.'});
            $('string').focus();
            return;
        }

        const btn = $('show-result');
        btn.disabled = true;
        $('total-count').textContent = '0';
        $('saved-count').textContent = '0';
        $('result').innerHTML = '<div class="empty"><div><div class="spinner"></div><p>در حال ساخت کلمات...</p></div></div>';

        try {
            const {data} = await post({
                string: letters,
                count: $('only-words').checked ? ONLY_WORDS_ATTEMPTS : DEFAULT_COUNT,
                length: toInt($('length').value, 5),
                action: 'get-string',
                'save-string': $('save-string').checked ? 1 : 0,
                'only-words': $('only-words').checked ? 1 : 0
            });
            render(data);
        } catch (err) {
            $('result').innerHTML = '';
            dialog.fire({
                icon: 'error',
                title: 'خطا در ارتباط با سرور',
                text: err.message || 'دوباره تلاش کنید.'
            });
        } finally {
            btn.disabled = false;
        }
    }

    function render(html) {
        const box = $('result');
        const tmp = document.createElement('div');
        tmp.innerHTML = html;

        const meta = tmp.querySelector('.chars-meta');
        const items = tmp.querySelectorAll('.chars-div');

        if (!meta || !items.length) {
            box.innerHTML = '<div class="empty"><div><i class="fa fa-search"></i><p>نتیجه‌ای یافت نشد.</p></div></div>';
            return;
        }

        $('total-count').textContent = meta.dataset.total;
        $('saved-count').textContent = meta.dataset.saved;
        box.innerHTML = '<div class="grid" id="grid"></div>';

        const grid = $('grid');
        const collator = new Intl.Collator('fa');
        Array.from(items)
            .sort((a, b) => {
                const savedDiff = Number(b.querySelector('.bg-success') !== null) - Number(a.querySelector('.bg-success') !== null);
                return savedDiff || collator.compare(a.textContent.trim(), b.textContent.trim());
            })
            .forEach((el) => grid.appendChild(el));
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
        const filter = $('search').value.trim();

        document.querySelectorAll('.chars-div').forEach((el) => {
            el.hidden = filter !== '' && !matches(el.textContent.trim(), filter);
        });
    }

    function swapIcon(icon, saving, id) {
        const card = icon.closest('.chars');
        const savedEl = $('saved-count');
        savedEl.textContent = Math.max(0, parseInt(savedEl.textContent, 10) + (saving ? 1 : -1));
        icon.classList.remove('fa-floppy-o', 'save-string', 'text-info', 'fa-trash-o', 'del-string', 'text-danger');
        if (saving) {
            icon.classList.add('fa-trash-o', 'del-string', 'text-danger');
            icon.title = 'حذف از ذخیره‌ها';
            icon.dataset.id = id;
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
            swapIcon(icon, true, String(data).trim());
            Toast.fire({icon: 'success', title: 'ذخیره شد: ' + str});
        } catch (err) {
            dialog.fire({icon: 'error', title: 'ذخیره انجام نشد', text: err.message});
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
            await post({id: icon.dataset.id || '', str, action: 'del-string'});
            swapIcon(icon, false);
            Toast.fire({icon: 'success', title: 'حذف شد'});
        } catch (err) {
            dialog.fire({icon: 'error', title: 'حذف انجام نشد', text: err.message});
        }
    }

    // پرش یک‌صفحه‌ای: به اندازه‌ی ارتفاع صفحه منهای یک ردیف هم‌پوشانی، تا هیچ سطری جا نیفتد
    function pageScroll(direction) {
        const row = document.querySelector('.chars-div:not([hidden])');
        const overlap = (row ? row.offsetHeight : 60) + 10;
        const step = Math.max(window.innerHeight - overlap - 20, 100);
        window.scrollBy({top: direction * step, behavior: 'smooth'});
    }

    function toggleFab() {
        $('fab-group').hidden = !document.getElementById('grid') || window.scrollY < 0 || document.documentElement.scrollHeight <= window.innerHeight;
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

        $('result').addEventListener('click', (e) => {
            const icon = e.target.closest('i.save-string, i.del-string');
            if (!icon) return;
            icon.classList.contains('save-string') ? saveWord(icon) : deleteWord(icon);
        });
    });
})();
