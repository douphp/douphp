/**
 +----------------------------------------------------------
 * 前台文件盒子（file 模块 · 通用上传组件）
 +----------------------------------------------------------
 * 入口只有一个命名空间对象，不存在任何全局函数：
 *
 *   douFileBox.init(root)              扫描并初始化 root 下的上传容器
 *   douFileBox.pick(container)         打开文件选择器
 *   douFileBox.destroy(container, no)  删除指定编号并回填列表
 *   douFileBox.abort(container)        中止该容器正在进行的上传
 *
 * 容器协议（全部落在 data-file-* 属性上，结构见 inc/file_image.tpl 等片段）：
 *   data-file-type        main | gallery | attach
 *   data-file-target      上传通道名；同页唯一，用于 {target}_file[] 字段名与上传 target
 *   data-file-module      落盘模块名
 *   data-file-item-id     编辑场景业务主键；空串即草稿
 *   data-file-draft-token 页面全局草稿 token
 *   data-file-extensions  允许扩展名（逗号分隔，空串走平台基线）
 *   data-file-max-size    单文件上限 KB（0 走平台基线）
 *   data-file-img-width   图片最大宽度（0 不缩放）
 *   data-file-accept      文件选择器 accept（空串按 data-file-extensions 派生）
 *   data-file-max-count   最多文件数（0 / 空 = 不限）
 *
 * 删除按钮协议（由服务端渲染，见 GalleryQuery / FileService）：
 *   data-file-del + data-number（`data-list` 仅供自描述，刷新目标按容器 target 在内部找
 *   `[data-file-role="list"]`；旧模板的 data-file-prefix 仅作兼容兜底）
 *
 * 分层：
 *   Transport  XMLHttpRequest + FormData，支持进度 / abort / timeout
 *   Queue      同一容器内上传与删除按顺序执行，一张失败不影响其余
 *   Events     容器上派发 file:queued / uploading / progress / done / error / all-done，
 *              页面级派发 dou.file.changed（detail: target / module / type / action）
 *   Renderer   服务端返回整表 HTML 后替换列表；失败信息以 .file-error 追加到容器末尾（落在上传区下方）
 *   Forms      容器存在待处理请求时，暂缓所在表单的提交
 *
 * 与后台 admin/view/js/file.uploader.js 是两份独立实现，只共享上面的协议，
 * 不共享代码、不共享资源；主题之间也不允许互相依赖。
 */
(function (window, document) {
    'use strict';

    /* ------------------------------------------------------------------
     * 小工具
     * ------------------------------------------------------------------ */

    function attr(el, name, fallback) {
        if (!el || !el.getAttribute) {
            return fallback;
        }
        var value = el.getAttribute(name);

        return value === null || value === '' ? fallback : value;
    }

    /**
     * 上传通道名：新模板读 data-file-target，旧模板回退 data-file-prefix。
     */
    function targetOf(container) {
        return attr(container, 'data-file-target', '') || attr(container, 'data-file-prefix', '');
    }

    function matches(el, selector) {
        var fn = el.matches || el.msMatchesSelector || el.webkitMatchesSelector;

        return fn ? fn.call(el, selector) : false;
    }

    function closest(el, selector) {
        while (el && el !== document) {
            if (el.nodeType === 1 && matches(el, selector)) {
                return el;
            }
            el = el.parentNode;
        }

        return null;
    }

    function pageToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        var token = attr(meta, 'content', '');
        if (token) {
            return token;
        }
        var input = document.querySelector('input[name="token"]');

        return input ? input.value || '' : '';
    }

    function emit(el, name, detail) {
        if (!el || !el.dispatchEvent) {
            return;
        }
        var event;
        try {
            event = new CustomEvent(name, { bubbles: true, detail: detail || {} });
        } catch (e) {
            // 老浏览器（IE11 / 部分国产内核）没有 CustomEvent 构造器
            event = document.createEvent('CustomEvent');
            event.initCustomEvent(name, true, false, detail || {});
        }
        el.dispatchEvent(event);
    }

    function changed(container, action) {
        emit(document, 'dou.file.changed', {
            target: targetOf(container),
            module: attr(container, 'data-file-module', ''),
            type: attr(container, 'data-file-type', ''),
            action: action
        });
    }

    /**
     * 失败文案：422 是 ApiResponse 的 JSON envelope，直接取 message；
     * 其余（413 / 500 错误页）剥标签截断，保证不把整页 HTML 塞进列表。
     */
    function errorText(body) {
        if (body) {
            try {
                var json = JSON.parse(body);
                if (json && json.message) {
                    return String(json.message);
                }
            } catch (e) {
                // 不是 JSON，走下面的剥标签分支
            }
            var heading = body.match(/<h2[^>]*>([\s\S]*?)<\/h2>/i);
            var plain = (heading ? heading[1] : body).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
            if (plain) {
                return plain.slice(0, 100);
            }
        }

        return typeof window.lang === 'function' ? window.lang('upload_failed', '上传失败') : '上传失败';
    }

    /* ------------------------------------------------------------------
     * Transport：一次请求只送一个文件
     * ------------------------------------------------------------------ */

    function send(options, handlers) {
        var xhr = new window.XMLHttpRequest();
        xhr.open('POST', options.url, true);
        xhr.timeout = options.timeout || 120000;
        if (handlers.progress) {
            xhr.upload.onprogress = handlers.progress;
        }
        xhr.onload = function () {
            if (xhr.status >= 200 && xhr.status < 300) {
                handlers.done(xhr.responseText);
            } else {
                handlers.error(errorText(xhr.responseText));
            }
        };
        xhr.onerror = xhr.ontimeout = function () {
            handlers.error(errorText(''));
        };
        xhr.onabort = handlers.abort;
        xhr.send(options.body);

        return xhr;
    }

    /* ------------------------------------------------------------------
     * Renderer：只认「列表 HTML」，其余响应体按错误处理
     * ------------------------------------------------------------------ */

    function listOf(container) {
        return container.querySelector('[data-file-role="list"]')
            || container.querySelector('.fileList')
            || container.querySelector('.file-list');
    }

    function render(container, html, allowEmpty) {
        var list = listOf(container);
        var body = String(html || '').trim();
        if (!list || (!body && !allowEmpty) || (body && !/^<li[\s>]/i.test(body))) {
            return errorText(body);
        }

        var rows = document.createElement('ul');
        rows.innerHTML = body;
        for (var node = rows.firstChild; node; node = node.nextSibling) {
            var otherTag = node.nodeType === 1 && node.tagName !== 'LI';
            var textNode = node.nodeType === 3 && node.nodeValue.trim();
            if (otherTag || textNode) {
                return errorText(body);
            }
        }
        list.textContent = '';
        while (rows.firstChild) {
            list.appendChild(rows.firstChild);
        }

        return '';
    }

    function clearError(container) {
        var tips = container.querySelectorAll('.file-error');
        for (var i = tips.length - 1; i >= 0; i--) {
            if (tips[i].parentNode) {
                tips[i].parentNode.removeChild(tips[i]);
            }
        }
    }

    /**
     * 单个文件被拒的提示。
     *
     * 挂在容器末尾（CSS `clear: both` 落到上传按钮与已传列表下方），
     * 不再插到列表首行：列表区为左侧 80px 按钮让出了 margin-left，
     * 提示行会与按钮并列显示，看不出归属哪个字段。
     */
    function showError(container, message) {
        var text = String(message || '').replace(/^\s+|\s+$/g, '');
        if (!container || text === '') {
            if (typeof window.alert === 'function') {
                window.alert(text || '上传失败');
            }
            return;
        }

        // 同一批文件重复失败时只显示一条相同提示
        var tips = container.querySelectorAll('.file-error');
        for (var i = 0; i < tips.length; i++) {
            if (tips[i].textContent === text) {
                return;
            }
        }

        var item = document.createElement('p');
        item.className = 'file-error';
        item.textContent = text;
        container.appendChild(item);
    }

    function setBusy(container, busy) {
        container.setAttribute('aria-busy', busy ? 'true' : 'false');
        var status = container.querySelector('.fileStatus') || container.querySelector('.file-status');
        var button = container.querySelector('.btnFile') || container.querySelector('.btn-file');
        if (status) {
            status.style.display = busy ? '' : 'none';
        }
        if (button) {
            button.style.display = busy ? 'none' : '';
        }
    }

    function setProgress(container, ratio) {
        var bar = container.querySelector('[data-file-progress]');
        if (!bar) {
            return;
        }
        bar.style.display = '';
        bar.style.width = Math.max(0, Math.min(100, Math.round(ratio * 100))) + '%';
    }

    /* ------------------------------------------------------------------
     * 上传主体
     * ------------------------------------------------------------------ */

    function urlOf(container) {
        return window.route('file.box', {}, {
            query: {
                module: attr(container, 'data-file-module', ''),
                target: targetOf(container)
            }
        });
    }

    function formDataOf(container, item) {
        var target = targetOf(container);
        var body = new window.FormData();
        body.append('token', pageToken());
        body.append('draft_token', attr(container, 'data-file-draft-token', ''));
        if (item.number) {
            body.append('number', item.number);
            body.append('target', target);

            return body;
        }

        // 字段名必须与 UploadedFile::allFromGlobals($target . '_file') 对齐
        body.append(target + '_file[]', item.file, item.name);
        body.append('type', attr(container, 'data-file-type', ''));
        body.append('item_id', attr(container, 'data-file-item-id', ''));
        body.append('img_width', attr(container, 'data-file-img-width', ''));
        body.append('extensions', attr(container, 'data-file-extensions', ''));
        body.append('max_size', attr(container, 'data-file-max-size', ''));

        return body;
    }

    function stateOf(container) {
        if (!container.__douFileBox) {
            container.__douFileBox = { queue: [], active: null };
        }

        return container.__douFileBox;
    }

    function pump(container) {
        var state = stateOf(container);
        if (state.active) {
            return;
        }

        var item = state.queue.shift();
        if (!item) {
            setBusy(container, false);
            emit(container, 'file:all-done', {});
            return;
        }
        state.active = item;
        setBusy(container, true);
        var uploading = !!item.file;

        function next() {
            state.active = null;
            pump(container);
        }

        function fail(message) {
            showError(container, message);
            if (uploading) {
                emit(container, 'file:error', { name: item.name, message: message });
            }
            next();
        }

        var handlers = {
            done: function (html) {
                var message = render(container, html, !uploading);
                if (message) {
                    fail(message);
                    return;
                }
                if (uploading) {
                    emit(container, 'file:done', { name: item.name });
                }
                changed(container, uploading ? 'upload' : 'destroy');
                next();
            },
            error: fail,
            abort: next
        };
        if (uploading) {
            handlers.progress = function (event) {
                if (event.lengthComputable) {
                    setProgress(container, event.loaded / event.total);
                    emit(container, 'file:progress', { name: item.name, loaded: event.loaded, total: event.total });
                }
            };
        }

        try {
            item.xhr = send({
                url: uploading ? urlOf(container) : window.route('file.destroy'),
                body: formDataOf(container, item)
            }, handlers);
        } catch (e) {
            fail(errorText(''));
            return;
        }
        if (uploading) {
            emit(container, 'file:uploading', { name: item.name });
        }
    }

    function enqueue(container, items) {
        if (!items.length) {
            return;
        }
        var state = stateOf(container);
        for (var i = 0; i < items.length; i++) {
            state.queue.push(items[i]);
        }
        setBusy(container, true);
        emit(container, 'file:queued', { count: items.length });
        pump(container);
    }

    function tooLarge(container, file) {
        var maxKb = parseInt(attr(container, 'data-file-max-size', '0'), 10);
        if (!(maxKb > 0) || !file || typeof file.size !== 'number') {
            return false;
        }
        if (file.size <= maxKb * 1024) {
            return false;
        }
        var label = typeof window.lang === 'function' ? window.lang('file_out_size', '上传文件超过') : '上传文件超过';
        showError(container, label + maxKb + 'KB');

        return true;
    }

    /* ------------------------------------------------------------------
     * 文件选择器
     * ------------------------------------------------------------------ */

    function inputOf(container) {
        var input = container.querySelector('[data-file-field]');
        if (input) {
            return input;
        }

        input = document.createElement('input');
        input.type = 'file';
        input.setAttribute('data-file-field', '1');
        input.style.position = 'absolute';
        input.style.left = '-9999px';
        input.style.top = '0';
        input.style.width = '1px';
        input.style.height = '1px';
        input.style.opacity = '0';
        input.style.pointerEvents = 'none';

        var accept = attr(container, 'data-file-accept', '');
        if (!accept) {
            var extensions = attr(container, 'data-file-extensions', '');
            if (extensions) {
                var acceptList = [];
                var extParts = extensions.split(',');
                for (var e = 0; e < extParts.length; e++) {
                    var ext = extParts[e].replace(/^\s+|\s+$/g, '').replace(/^\./, '');
                    if (ext) {
                        acceptList.push('.' + ext);
                    }
                }
                accept = acceptList.join(',');
            }
        }
        if (accept) {
            input.setAttribute('accept', accept);
        }

        container.appendChild(input);

        input.addEventListener('change', function () {
            var files = [];
            for (var i = 0; i < input.files.length; i++) {
                files.push(input.files[i]);
            }
            // 立刻清空，便于再次选择同一文件
            input.value = '';
            if (!files.length) {
                return;
            }

            var state = stateOf(container);
            if (!state.active && !state.queue.length) {
                clearError(container);
            }
            var accepted = [];
            for (var n = 0; n < files.length; n++) {
                if (!tooLarge(container, files[n])) {
                    accepted.push(files[n]);
                }
            }
            if (!accepted.length) {
                return;
            }

            var maxCount = parseInt(attr(container, 'data-file-max-count', '0'), 10);
            if (maxCount > 0) {
                var limitMessage = typeof window.lang === 'function'
                    ? window.lang('file_limit_exceeded', '上传数量超出限制')
                    : '上传数量超出限制';
                var list = listOf(container);
                var existing = list ? list.children.length : 0;
                var pending = state.active && state.active.file ? 1 : 0;
                for (var j = 0; j < state.queue.length; j++) {
                    if (state.queue[j].file) {
                        pending++;
                    }
                }
                var remaining = maxCount - existing - pending;
                if (remaining <= 0) {
                    showError(container, limitMessage);
                    return;
                }
                if (accepted.length > remaining) {
                    accepted = accepted.slice(0, remaining);
                    showError(container, limitMessage);
                }
            }

            var plain = [];
            for (var k = 0; k < accepted.length; k++) {
                plain.push({ file: accepted[k], name: accepted[k].name });
            }
            enqueue(container, plain);
        });

        return input;
    }

    /* ------------------------------------------------------------------
     * 命名空间 API
     * ------------------------------------------------------------------ */

    var douFileBox = {
        /**
         * 初始化 root 下的上传容器。幂等：重复调用不会重复绑定。
         * AJAX 局部刷新插入的新容器需要再调一次（或直接调 pick）。
         *
         * @param {Element|Document} root
         */
        init: function (root) {
            var scope = root || document;
            var nodes = scope.querySelectorAll('[data-file-type]');
            for (var i = 0; i < nodes.length; i++) {
                var container = nodes[i];
                if (container.getAttribute('data-file-ready') === '1') {
                    continue;
                }
                container.setAttribute('data-file-ready', '1');
                // 单图字段一次只能选一个：服务端写入前会清空该字段既有文件，重复上传即替换
                inputOf(container).multiple = attr(container, 'data-file-type', '') !== 'main';
            }
        },

        /**
         * 打开文件选择器。
         *
         * @param {Element} container
         */
        pick: function (container) {
            if (!container) {
                return;
            }
            this.init(container.parentNode || document);
            var input = inputOf(container);
            input.multiple = attr(container, 'data-file-type', '') !== 'main';
            input.click();
        },

        /**
         * 删除指定编号，并用服务端返回的列表 HTML 回填。
         *
         * @param {Element} container
         * @param {string} number
         */
        destroy: function (container, number) {
            if (!container || !number) {
                return;
            }

            var state = stateOf(container);
            if (state.active && state.active.number === number) {
                return;
            }
            if (state.queue.some(function (item) { return item.number === number; })) {
                return;
            }
            if (!state.active && !state.queue.length) {
                clearError(container);
            }
            state.queue.push({ number: number });
            pump(container);
        },

        /**
         * 中止当前上传，移除等待上传的文件。
         *
         * @param {Element} container
         */
        abort: function (container) {
            if (!container) {
                return;
            }
            var state = stateOf(container);
            state.queue = state.queue.filter(function (item) { return !item.file; });
            if (state.active && state.active.file) {
                state.active.xhr.abort();
            } else if (!state.active) {
                pump(container);
            }
        }
    };

    window.douFileBox = douFileBox;

    /* ------------------------------------------------------------------
     * 全局事件委托，覆盖后续动态插入的容器
     * ------------------------------------------------------------------ */

    document.addEventListener('click', function (event) {
        var pick = closest(event.target, '[data-file-pick]');
        if (pick) {
            var pickBox = closest(pick, '[data-file-type]');
            if (pickBox) {
                event.preventDefault();
                douFileBox.pick(pickBox);
            }
            return;
        }

        var remove = closest(event.target, '[data-file-del]');
        if (!remove) {
            return;
        }
        event.preventDefault();

        var container = closest(remove, '[data-file-type]');
        if (!container) {
            return;
        }
        var number = attr(remove, 'data-number', '') || attr(closest(remove, '[data-number]'), 'data-number', '');
        if (!number) {
            return;
        }
        douFileBox.destroy(container, number);
    });

    document.addEventListener('submit', function (event) {
        if (!event.target.querySelector('[data-file-type][aria-busy="true"]')) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        var message = '文件正在处理，请稍候再提交。';
        window.alert(typeof window.lang === 'function' ? window.lang('file_upload_pending', message) : message);
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            douFileBox.init(document);
        });
    } else {
        douFileBox.init(document);
    }
})(window, document);
