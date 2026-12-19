/**
 * VIRGOL Visual Builder - editor application.
 *
 * Real drag & drop builder: component library (schema-driven), canvas with
 * nesting, schema control panel, responsive preview, undo/redo history,
 * save (validated server-side) and live preview modal.
 *
 * Data model (tree): [{ id, type, settings:{}, children:[] }]
 */
(function () {
        'use strict';

        var cfg = window.VirgolBuilder || {};
        var i18n = cfg.i18n || {};
        var BREAKPOINTS = cfg.breakpoints || { tablet: 768, mobile: 480 };

        /**
         * Frontend component CSS injected into the preview iframe. Kept in sync
         * with assets/css/builder-front.css (source of truth for the live site).
         */
        var BUILDER_FRONT_CSS = [
                '.virgol-section{margin-bottom:var(--vgl-layout-card-gap,20px)}',
                '.virgol-columns{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px}',
                '.virgol-columns--1{grid-template-columns:1fr}',
                '.virgol-columns--2{grid-template-columns:repeat(2,minmax(0,1fr))}',
                '.virgol-columns--3{grid-template-columns:repeat(3,minmax(0,1fr))}',
                '.virgol-columns--4{grid-template-columns:repeat(4,minmax(0,1fr))}',
                '.virgol-columns--stack{grid-template-columns:1fr}',
                '.virgol-column--center{display:flex;flex-direction:column;justify-content:center}',
                '.virgol-column--span-2{grid-column:span 2}.virgol-column--span-3{grid-column:span 3}',
                '.virgol-align-start{text-align:start}.virgol-align-center{text-align:center}.virgol-align-end{text-align:end}',
                '.virgol-heading{margin:0 0 12px;font-weight:700;color:var(--vgl-color-text,#111827)}',
                '.virgol-text p{margin:0 0 8px;line-height:1.9;color:var(--vgl-color-text,#111827)}',
                '.virgol-btn-wrap[data-align=center]{text-align:center}.virgol-btn-wrap[data-align=end]{text-align:start}',
                '.virgol-image{margin:0}.virgol-image img{display:block}',
                '.virgol-divider{border:0;border-top:1px solid var(--vgl-color-border,#e5e7eb);margin:16px 0}',
                '.virgol-shortcode-widget{width:100%}'
        ].join('');


        var state = {
                templateId: 0,
                title: 'قالب جدید',
                status: 'draft',
                tree: [],
                conditions: [],
                history: [],
                historyIndex: -1,
                selectedId: null,
                device: 'desktop',
                components: []
        };

        /** ------------------------------ Utilities ------------------------------ */
        function el(tag, attrs, children) {
                var node = document.createElement(tag);
                if (attrs) {
                        Object.keys(attrs).forEach(function (k) {
                                if (k === 'text') { node.textContent = attrs[k]; }
                                else if (k === 'html') { node.innerHTML = attrs[k]; }
                                else if (k.indexOf('on') === 0) { node.addEventListener(k.slice(2), attrs[k]); }
                                else if (attrs[k] !== null && attrs[k] !== undefined) { node.setAttribute(k, attrs[k]); }
                        });
                }
                (children || []).forEach(function (c) { if (c) { node.appendChild(c); } });
                return node;
        }

        function uid() {
                return 'n' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
        }

        function findNode(tree, id) {
                for (var i = 0; i < tree.length; i++) {
                        if (tree[i].id === id) { return tree[i]; }
                        var child = tree[i].children ? findNode(tree[i].children, id) : null;
                        if (child) { return child; }
                }
                return null;
        }

        function findParent(tree, id, parent) {
                for (var i = 0; i < tree.length; i++) {
                        if (tree[i].id === id) { return parent || null; }
                        if (tree[i].children) {
                                var p = findParent(tree[i].children, id, tree[i]);
                                if (p !== undefined && p !== null) { return p; }
                        }
                }
                return null;
        }

        function removeFromTree(tree, id) {
                for (var i = 0; i < tree.length; i++) {
                        if (tree[i].id === id) { tree.splice(i, 1); return true; }
                        if (tree[i].children && removeFromTree(tree[i].children, id)) { return true; }
                }
                return false;
        }

        function componentByType(type) {
                return state.components.filter(function (c) { return c.type === type; })[0] || null;
        }

        function deepClone(obj) {
                return JSON.parse(JSON.stringify(obj));
        }

        /** ------------------------------- History ------------------------------- */
        function pushHistory() {
                state.history = state.history.slice(0, state.historyIndex + 1);
                state.history.push(JSON.stringify(state.tree));
                if (state.history.length > 60) { state.history.shift(); }
                state.historyIndex = state.history.length - 1;
        }

        function undo() {
                if (state.historyIndex > 0) {
                        state.historyIndex--;
                        state.tree = JSON.parse(state.history[state.historyIndex]);
                        state.selectedId = null;
                        renderAll();
                }
        }

        function redo() {
                if (state.historyIndex < state.history.length - 1) {
                        state.historyIndex++;
                        state.tree = JSON.parse(state.history[state.historyIndex]);
                        state.selectedId = null;
                        renderAll();
                }
        }

        /** ------------------------------- Data API ------------------------------ */
        function api(path, options) {
                return window.wp.apiFetch({
                        path: '/virgol/v1' + path,
                        method: options && options.method ? options.method : 'GET',
                        data: options ? options.data : undefined
                });
        }

        function loadComponents() {
                return api('/builder/components').then(function (res) {
                        state.components = (res.components || []).map(function (comp) {
                                // Defensive normalization: accept a sequential list
                                // (server contract) or a keyed object map, so a
                                // schema shape drift can never crash .forEach().
                                var controls = comp.controls;
                                if (controls && !Array.isArray(controls)) {
                                        controls = Object.keys(controls).map(function (key) {
                                                var control = controls[key] || {};
                                                control.key = control.key || key;
                                                return control;
                                        });
                                }
                                comp.controls = Array.isArray(controls) ? controls : [];
                                return comp;
                        });
                });
        }

        function loadTemplates() {
                return api('/builder/templates').then(function (res) {
                        return res.templates || [];
                });
        }

        /** --------------------------- Component library ------------------------- */
        function renderLibrary(container) {
                var list = el('div', { class: 'vgl-lib-list' });
                var categories = {};

                state.components.forEach(function (comp) {
                        var cat = comp.category || 'general';
                        if (!categories[cat]) { categories[cat] = []; }
                        categories[cat].push(comp);
                });

                Object.keys(categories).forEach(function (cat) {
                        var group = el('div', { class: 'vgl-lib-group' });
                        group.appendChild(el('div', { class: 'vgl-lib-group-title', text: categoryLabel(cat) }));

                        categories[cat].forEach(function (comp) {
                                var item = el('div', {
                                        class: 'vgl-lib-item',
                                        text: comp.label,
                                        draggable: 'true',
                                        'data-type': comp.type
                                });
                                item.addEventListener('dragstart', function (e) {
                                        e.dataTransfer.setData('text/virgol-type', comp.type);
                                        e.dataTransfer.effectAllowed = 'copy';
                                });
                                item.addEventListener('dblclick', function () { addComponent(comp.type); });
                                group.appendChild(item);
                        });

                        list.appendChild(group);
                });

                container.appendChild(list);
        }

        var CATEGORY_LABELS = {
                layout: 'چیدمان',
                content: 'محتوا',
                product: 'محصول',
                shop: 'فروشگاه',
                header: 'هدر',
                general: 'عمومی'
        };

        function categoryLabel(cat) { return CATEGORY_LABELS[cat] || cat; }

        /** -------------------------------- Canvas ------------------------------- */
        function renderCanvas(canvas) {
                canvas.innerHTML = '';
                var frame = el('div', { class: 'vgl-frame vgl-frame--' + state.device });

                if (!state.tree.length) {
                        var drop = el('div', { class: 'vgl-drop-empty', text: i18n.emptyCanvas || 'Drag a component here' });
                        attachDropHandlers(drop, null, 0);
                        frame.appendChild(drop);
                        canvas.appendChild(frame);
                        return;
                }

                state.tree.forEach(function (node, index) {
                        frame.appendChild(renderNode(node, index));
                });

                var tail = el('div', { class: 'vgl-drop-tail' });
                attachDropHandlers(tail, null, state.tree.length);
                frame.appendChild(tail);

                canvas.appendChild(frame);
        }

        function renderNode(node, index, parentArray, parentId) {
                var comp = componentByType(node.type);
                var wrap = el('div', {
                        class: 'vgl-node' + (node.id === state.selectedId ? ' is-selected' : '') +
                                (comp && comp.kind === 'container' ? ' vgl-node--container' : ''),
                        'data-id': node.id
                });

                var header = el('div', { class: 'vgl-node-bar' });
                header.appendChild(el('span', { class: 'vgl-node-type', text: comp ? comp.label : node.type }));
                var actions = el('span', { class: 'vgl-node-actions' });

                var moveUp = el('button', { class: 'vgl-node-btn', title: 'بالا', text: '↑' });
                moveUp.addEventListener('click', function (e) {
                        e.stopPropagation();
                        moveNode(node.id, -1);
                });
                var moveDown = el('button', { class: 'vgl-node-btn', title: 'پایین', text: '↓' });
                moveDown.addEventListener('click', function (e) {
                        e.stopPropagation();
                        moveNode(node.id, 1);
                });
                var del = el('button', { class: 'vgl-node-btn vgl-node-btn--danger', title: i18n.delete || 'حذف', text: '×' });
                del.addEventListener('click', function (e) {
                        e.stopPropagation();
                        if (window.confirm('این بخش حذف شود؟')) {
                                removeFromTree(state.tree, node.id);
                                state.selectedId = null;
                                pushHistory();
                                renderAll();
                        }
                });
                actions.appendChild(moveUp);
                actions.appendChild(moveDown);
                actions.appendChild(del);
                header.appendChild(actions);
                wrap.appendChild(header);

                wrap.addEventListener('click', function () { selectNode(node.id); });

                // Children zone (containers) or placeholder preview (leaves).
                if (comp && comp.kind === 'container') {
                        var zone = el('div', { class: 'vgl-node-children' });
                        (node.children || []).forEach(function (child, ci) {
                                zone.appendChild(renderNode(child, ci, node.children, node.id));
                        });
                        var childDrop = el('div', { class: 'vgl-drop-inner' });
                        attachDropHandlers(childDrop, node.id, (node.children || []).length);
                        zone.appendChild(childDrop);
                        wrap.appendChild(zone);
                } else {
                        var preview = el('div', { class: 'vgl-node-preview', text: previewLabel(node, comp) });
                        wrap.appendChild(preview);
                }

                // Drop target on the node itself (insert before).
                attachDropHandlers(wrap, parentId, index);

                return wrap;
        }

        function previewLabel(node, comp) {
                var s = node.settings || {};
                if (node.type === 'heading') { return s.text || 'عنوان'; }
                if (node.type === 'text') { return (s.content || 'متن').slice(0, 60); }
                if (node.type === 'button') { return s.label || 'دکمه'; }
                if (node.type === 'image') { return s.attachment_id ? ('تصویر #' + s.attachment_id) : 'تصویر (انتخاب نشده)'; }
                if (node.type === 'shortcode') { return s.code || 'شورت‌کد'; }
                return comp ? comp.label : node.type;
        }

        function attachDropHandlers(target, parentId, index) {
                target.addEventListener('dragover', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        target.classList.add('is-dropping');
                });
                target.addEventListener('dragleave', function () {
                        target.classList.remove('is-dropping');
                });
                target.addEventListener('drop', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        target.classList.remove('is-dropping');
                        var type = e.dataTransfer.getData('text/virgol-type');
                        if (type) {
                                insertComponent(type, parentId, index);
                        }
                });
        }

        function insertComponent(type, parentId, index) {
                var comp = componentByType(type);

                if (!comp) { return; }

                // Enforce allowed children (parity with the server validator).
                if (parentId) {
                        var parent = findNode(state.tree, parentId);
                        var parentDef = parent ? componentByType(parent.type) : null;

                        if (parentDef && parentDef.allowed_children && parentDef.allowed_children.length &&
                                parentDef.allowed_children.indexOf(type) === -1) {
                                window.alert('این کامپوننت در این بخش مجاز نیست.');
                                return;
                        }
                }

                var node = {
                        id: uid(),
                        type: type,
                        settings: deepClone(comp.defaults || {})
                };

                if (comp.kind === 'container') {
                        node.children = [];

                        // Columns: pre-create its column children.
                        if (type === 'columns') {
                                var count = parseInt(comp.defaults.count || '2', 10);
                                for (var i = 0; i < count; i++) {
                                        node.children.push({ id: uid(), type: 'column', settings: {}, children: [] });
                                }
                        }
                }

                if (parentId) {
                        var parentNode = findNode(state.tree, parentId);
                        parentNode.children = parentNode.children || [];
                        parentNode.children.push(node);
                } else {
                        state.tree.splice(index, 0, node);
                }

                state.selectedId = node.id;
                pushHistory();
                renderAll();
        }

        function addComponent(type) {
                insertComponent(type, null, state.tree.length);
        }

        function moveNode(id, delta) {
                var parent = findParent(state.tree, id, null);
                var list = parent ? parent.children : state.tree;
                var idx = list.map(function (n) { return n.id; }).indexOf(id);

                var target = idx + delta;

                if (target < 0 || target >= list.length) { return; }

                var tmp = list[idx];
                list[idx] = list[target];
                list[target] = tmp;

                pushHistory();
                renderAll();
        }

        function selectNode(id) {
                state.selectedId = id;
                renderAll();
        }

        /** ----------------------------- Settings panel --------------------------- */
        function renderSettings(container) {
                container.innerHTML = '';

                if (!state.selectedId) {
                        container.appendChild(el('div', { class: 'vgl-settings-empty', text: 'برای تنظیم، یک بخش را انتخاب کنید' }));
                        return;
                }

                var node = findNode(state.tree, state.selectedId);
                var comp = node ? componentByType(node.type) : null;

                if (!node || !comp) { return; }

                var head = el('div', { class: 'vgl-settings-head' });
                head.appendChild(el('strong', { text: comp.label }));
                container.appendChild(head);

                var form = el('div', { class: 'vgl-settings-form' });

                (comp.controls || []).forEach(function (control) {
                        var key = control.key || control.label;
                        var row = el('div', { class: 'vgl-control vgl-control--' + (control.type || 'text') });
                        row.appendChild(el('label', { text: control.label || key }));
                        var value = node.settings[key] !== undefined ? node.settings[key] : control.default;

                        var input = null;

                        switch (control.type) {
                                case 'number':
                                        input = el('input', { type: 'number', value: String(value || '') });
                                        if (control.min !== undefined) { input.setAttribute('min', String(control.min)); }
                                        if (control.max !== undefined) { input.setAttribute('max', String(control.max)); }
                                        break;

                                case 'color':
                                        input = el('input', { type: 'text', value: String(value || ''), placeholder: '#0f5ef7' });
                                        break;

                                case 'select':
                                        input = el('select', {});
                                        Object.keys(control.options || {}).forEach(function (opt) {
                                                input.appendChild(el('option', { value: opt, text: control.options[opt] }));
                                        });
                                        input.value = String(value || '');
                                        break;

                                case 'toggle':
                                        var chk = el('input', { type: 'checkbox' });
                                        chk.checked = !!value;
                                        input = chk;
                                        break;

                                case 'textarea':
                                        input = el('textarea', { rows: '4' });
                                        input.value = String(value || '');
                                        break;

                                default:
                                        input = el('input', { type: 'text', value: String(value || '') });
                        }

                        input.addEventListener('change', function () {
                                var next = input.type === 'checkbox' ? input.checked : input.value;

                                if (input.type === 'number' && next !== '') { next = parseFloat(next); }

                                node.settings[key] = next;
                                pushHistory();
                                renderCanvas(document.getElementById('vgl-canvas'));
                        });

                        row.appendChild(input);
                        form.appendChild(row);
                });

                container.appendChild(form);
        }

        /** ------------------------------ Conditions ------------------------------ */
        function renderConditions(container) {
                container.innerHTML = '';

                var head = el('div', { class: 'vgl-settings-head' });
                head.appendChild(el('strong', { text: i18n.conditions || 'شرط‌های نمایش' }));
                container.appendChild(head);

                var LOCATIONS = {
                        front: 'صفحه اصلی', shop: 'آرشیو محصولات', product: 'صفحه محصول',
                        product_cat: 'دسته‌بندی', page: 'برگه', cart: 'سبد خرید',
                        checkout: 'تسویه‌حساب', account: 'حساب کاربری', global: 'همه‌جا (ساکت)'
                };

                state.conditions.forEach(function (cond, i) {
                        var row = el('div', { class: 'vgl-condition-row' });
                        row.appendChild(el('span', { text: (LOCATIONS[cond.location] || cond.location) + ' — ' + (cond.device === 'all' ? 'همه دستگاه‌ها' : cond.device === 'mobile' ? 'موبایل' : 'دسکتاپ') + ' — اولویت ' + cond.priority }));
                        var del = el('button', { class: 'vgl-node-btn vgl-node-btn--danger', text: '×' });
                        del.addEventListener('click', function () {
                                state.conditions.splice(i, 1);
                                renderConditions(container);
                        });
                        row.appendChild(del);
                        container.appendChild(row);
                });

                var add = el('button', { class: 'vgl-btn vgl-btn--ghost', text: '+ افزودن شرط' });
                add.addEventListener('click', function () {
                        var location = window.prompt('محل نمایش را انتخاب کنید:\n' + Object.keys(LOCATIONS).map(function (k) { return k + '=' + LOCATIONS[k]; }).join('\n'), 'front');

                        if (!location || !LOCATIONS[location]) { return; }

                        var pageId = 0;

                        if (location === 'page') {
                                pageId = parseInt(window.prompt('شناسه برگه:', '2') || '0', 10);

                                if (!pageId) { return; }
                        }

                        var device = window.prompt('دستگاه (all/mobile/desktop):', 'all') || 'all';
                        var priority = parseInt(window.prompt('اولویت (۱-۱۰۰):', '10') || '10', 10);

                        state.conditions.push({ location: location, page_id: pageId, device: device, priority: priority });
                        renderConditions(container);
                });
                container.appendChild(add);
        }

        /** -------------------------------- Toolbar ------------------------------- */
        function renderToolbar(container) {
                container.innerHTML = '';

                // Template selector.
                var select = el('select', { class: 'vgl-template-select' });
                select.appendChild(el('option', { value: '0', text: '— قالب جدید —' }));

                loadTemplates().then(function (templates) {
                        templates.forEach(function (t) {
                                var opt = el('option', { value: String(t.id), text: t.title + ' (' + (t.status === 'publish' ? 'منتشرشده' : 'پیش‌نویس') + ')' });

                                if (t.id === state.templateId) { opt.selected = true; }

                                select.appendChild(opt);
                        });
                });

                select.addEventListener('change', function () {
                        var id = parseInt(select.value, 10);

                        if (!id) {
                                state.templateId = 0;
                                state.title = 'قالب جدید';
                                state.tree = [];
                                state.conditions = [];
                                state.selectedId = null;
                                pushHistory();
                                renderAll();
                                return;
                        }

                        api('/builder/template/' + id).then(function (res) {
                                var doc = res.template;
                                state.templateId = doc.id;
                                state.title = doc.title;
                                state.tree = doc.tree || [];
                                state.conditions = doc.conditions || [];
                                state.selectedId = null;
                                pushHistory();
                                renderAll();
                        });
                });
                container.appendChild(select);

                // Title input.
                var titleInput = el('input', { type: 'text', class: 'vgl-title-input', value: state.title, placeholder: i18n.title });
                titleInput.addEventListener('change', function () { state.title = titleInput.value; });
                container.appendChild(titleInput);

                // Device buttons.
                var devices = el('div', { class: 'vgl-devices' });
                [['desktop', i18n.desktop], ['tablet', i18n.tablet], ['mobile', i18n.mobile]].forEach(function (pair) {
                        var btn = el('button', { class: 'vgl-btn vgl-btn--device' + (state.device === pair[0] ? ' is-active' : ''), text: pair[1] });
                        btn.addEventListener('click', function () {
                                state.device = pair[0];
                                renderToolbar(container);
                                renderCanvas(document.getElementById('vgl-canvas'));
                        });
                        devices.appendChild(btn);
                });
                container.appendChild(devices);

                // History buttons.
                var undoBtn = el('button', { class: 'vgl-btn', text: '↶ ' + (i18n.undo || 'Undo') });
                undoBtn.addEventListener('click', undo);
                var redoBtn = el('button', { class: 'vgl-btn', text: '↷ ' + (i18n.redo || 'Redo') });
                redoBtn.addEventListener('click', redo);
                container.appendChild(undoBtn);
                container.appendChild(redoBtn);

                // Preview button.
                var previewBtn = el('button', { class: 'vgl-btn', text: '👁 ' + (i18n.preview || 'Preview') });
                previewBtn.addEventListener('click', openPreview);
                container.appendChild(previewBtn);

                // Save.
                var saveBtn = el('button', { class: 'vgl-btn vgl-btn--primary', text: i18n.save || 'Save' });
                saveBtn.addEventListener('click', function () { saveTemplate(saveBtn); });
                container.appendChild(saveBtn);
        }

        function saveTemplate(btn) {
                btn.disabled = true;
                btn.textContent = '...';

                var payload = {
                        id: state.templateId,
                        title: state.title || 'قالب VIRGOL',
                        tree: { version: 1, tree: state.tree },
                        conditions: state.conditions,
                        status: state.status
                };

                api('/builder/save', { method: 'POST', data: payload }).then(function (res) {
                        state.templateId = res.template.id;
                        state.status = res.template.status;
                        btn.disabled = false;
                        btn.textContent = i18n.saved || 'Saved';
                        window.setTimeout(function () { btn.textContent = 'ذخیره'; }, 1500);
                }).catch(function (err) {
                        btn.disabled = false;
                        btn.textContent = i18n.error || 'Error';
                        window.alert((err && err.message) || 'خطا در ذخیره قالب');
                });
        }

        function openPreview() {
                var modal = el('div', { class: 'vgl-preview-modal' });
                var inner = el('div', { class: 'vgl-preview-inner' });
                var bar = el('div', { class: 'vgl-preview-bar' });
                bar.appendChild(el('strong', { text: 'پیش‌نمایش زنده' }));
                var close = el('button', { class: 'vgl-btn', text: '×' });
                close.addEventListener('click', function () { document.body.removeChild(modal); });
                bar.appendChild(close);

                var iframe = el('iframe', { class: 'vgl-preview-iframe' });
                inner.appendChild(bar);
                inner.appendChild(iframe);
                modal.appendChild(inner);
                document.body.appendChild(modal);

                api('/builder/preview', { method: 'POST', data: { tree: { version: 1, tree: state.tree } } }).then(function (res) {
                        var doc = iframe.contentDocument || iframe.contentWindow.document;
                        doc.open();
                        doc.write(
                                '<!DOCTYPE html><html dir="rtl"><head><meta charset="utf-8"><style>' +
                                ':root{--vgl-color-primary:#0f5ef7;--vgl-color-text:#111827;--vgl-color-border:#e5e7eb;' +
                                '--vgl-radius:10px;--vgl-radius-lg:16px;--vgl-layout-container:1280px;--vgl-layout-gutter:16px;' +
                                '--vgl-layout-card-gap:20px;font-family:Vazirmatn,Tahoma,sans-serif;}' +
                                BUILDER_FRONT_CSS +
                                '</style></head><body>' + (res.html || '') + '</body></html>'
                        );
                        doc.close();
                }).catch(function () {
                        var doc = iframe.contentDocument || iframe.contentWindow.document;
                        doc.open();
                        doc.write('<p>خطا در تولید پیش‌نمایش</p>');
                        doc.close();
                });
        }

        /** --------------------------------- Boot --------------------------------- */
        function renderAll() {
                var app = document.getElementById('virgol-builder-app');

                if (!app) { return; }

                app.innerHTML = '';

                var toolbar = el('div', { class: 'vgl-toolbar' });
                renderToolbar(toolbar);
                app.appendChild(toolbar);

                var main = el('div', { class: 'vgl-main' });

                var library = el('div', { class: 'vgl-panel vgl-panel--library' });
                library.appendChild(el('div', { class: 'vgl-panel-title', text: 'کتابخانه کامپوننت' }));
                renderLibrary(library);
                main.appendChild(library);

                var canvas = el('div', { id: 'vgl-canvas', class: 'vgl-panel vgl-panel--canvas' });
                renderCanvas(canvas);
                main.appendChild(canvas);

                var side = el('div', { class: 'vgl-panel vgl-panel--side' });
                var settingsBox = el('div', { id: 'vgl-settings' });
                renderSettings(settingsBox);
                side.appendChild(settingsBox);
                var conditionsBox = el('div', { id: 'vgl-conditions', class: 'vgl-conditions' });
                renderConditions(conditionsBox);
                side.appendChild(conditionsBox);
                main.appendChild(side);

                app.appendChild(main);
        }

        function boot() {
                pushHistory();
                loadComponents().then(function () {
                        renderAll();
                }).catch(function () {
                        var app = document.getElementById('virgol-builder-app');

                        if (app) {
                                app.textContent = 'خطا در بارگذاری کتابخانه کامپوننت‌ها (REST).';
                        }
                });
        }

        if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', boot);
        } else {
                boot();
        }
})();
