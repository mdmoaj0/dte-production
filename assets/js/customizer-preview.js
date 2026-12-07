(function (api) {
    var pencilSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M13.89 3.39l2.71 2.72c.46.46.42 1.24.03 1.64l-8.01 8.02-5.56 1.16 1.16-5.58s7.6-7.63 7.99-8.03c.39-.39 1.22-.39 1.68.07zm-2.73 2.79l-5.59 5.61 1.11 1.11 5.54-5.65zm-2.97 8.23l5.58-5.6-1.07-1.08-5.59 5.6z"/></svg>';

    function imageNode(el) {
        return el.tagName === 'IMG' ? el : el.querySelector('img');
    }

    function applyImage(el, value) {
        var img = imageNode(el);
        if (!img) {
            return;
        }
        img.setAttribute('src', value);
        img.setAttribute('nitro-lazy-src', value);
        var picture = img.closest('picture') || (el.tagName === 'PICTURE' ? el : null);
        if (picture) {
            picture.querySelectorAll('source').forEach(function (source) {
                source.setAttribute('srcset', value);
                source.setAttribute('nitro-lazy-srcset', value);
            });
        }
    }

    function extraType(el, id) {
        var extras = el.getAttribute('data-dte-extras');
        if (!extras) {
            return '';
        }
        var found = '';
        extras.split(',').forEach(function (pair) {
            var bits = pair.split(':');
            if (bits[0] === id) {
                found = bits[1] || '';
            }
        });
        return found;
    }

    function writeValue(el, id, value) {
        var type = el.getAttribute('data-dte-type');
        if (el.getAttribute('data-dte-alt') === id) {
            type = 'alt';
        } else if (el.getAttribute('data-dte-setting') !== id) {
            type = extraType(el, id);
        }
        if (!type) {
            return;
        }
        if (type === 'image') {
            applyImage(el, value);
            return;
        }
        if (type === 'url') {
            el.setAttribute('href', value);
            return;
        }
        if (type === 'alt') {
            var img = imageNode(el);
            if (img) {
                img.setAttribute('alt', value);
            }
            return;
        }
        if (type === 'meta' || el.tagName === 'META') {
            el.setAttribute('content', value);
            return;
        }
        if (type === 'attr') {
            return;
        }
        el.textContent = value;
    }

    function applyValue(id, value) {
        document.querySelectorAll('[data-dte-setting="' + id + '"],[data-dte-alt="' + id + '"]').forEach(function (el) {
            writeValue(el, id, value);
        });
        document.querySelectorAll('[data-dte-extras]').forEach(function (el) {
            if (extraType(el, id)) {
                writeValue(el, id, value);
            }
        });
    }

    var placements = [];

    function addPencil(el, id) {
        if (!el || el.closest('head') || document.querySelector('.customize-partial-edit-shortcut[data-dte-for="' + id + '"]')) {
            return;
        }
        var shortcut = document.createElement('span');
        var button = document.createElement('button');
        shortcut.className = 'customize-partial-edit-shortcut dte-floating-pencil';
        shortcut.setAttribute('data-dte-for', id);
        button.type = 'button';
        button.className = 'customize-partial-edit-shortcut-button';
        button.setAttribute('aria-label', 'Click to edit this element.');
        button.title = 'Click to edit this element.';
        button.innerHTML = pencilSvg;
        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            api.preview.send('focus-control-for-setting', id);
        });
        shortcut.appendChild(button);
        var slot = el.dtePencilCount || 0;
        el.dtePencilCount = slot + 1;
        button.style.left = (slot * 26) + 'px';
        document.body.appendChild(shortcut);
        placements.push(function () {
            var rect = el.getBoundingClientRect();
            if (rect.width < 1 && rect.height < 1) {
                shortcut.style.display = 'none';
                return;
            }
            shortcut.style.display = '';
            shortcut.style.left = (rect.left + window.scrollX + 2) + 'px';
            shortcut.style.top = (rect.top + window.scrollY + 2) + 'px';
        });
    }

    api.bind('preview-ready', function () {
        var ids = {};
        var style = document.createElement('style');
        style.textContent = '.dte-floating-pencil{position:absolute;z-index:100000;width:0;height:0;overflow:visible}'
            + 'body:not(.customize-partial-edit-shortcuts-hidden) .dte-floating-pencil button{top:0;opacity:1;pointer-events:auto;z-index:100000}';
        document.head.appendChild(style);

        document.querySelectorAll('[data-dte-setting],[data-dte-alt],[data-dte-extras]').forEach(function (el) {
            var setting = el.getAttribute('data-dte-setting');
            if (setting) {
                ids[setting] = true;
            }
            var alt = el.getAttribute('data-dte-alt');
            if (alt) {
                ids[alt] = true;
            }
            var extras = el.getAttribute('data-dte-extras');
            if (extras) {
                extras.split(',').forEach(function (pair) {
                    var bits = pair.split(':');
                    if (bits[0]) {
                        ids[bits[0]] = true;
                    }
                });
            }
        });

        var sections = [];
        var header = document.querySelector('body > header, header');
        var footer = document.querySelector('body > footer, footer');
        if (header) {
            sections.push(header);
        }
        document.querySelectorAll('main > section').forEach(function (section) {
            sections.push(section);
        });
        if (footer) {
            sections.push(footer);
        }
        sections.forEach(function (section) {
            var first = section.querySelector('[data-dte-setting]');
            if (!first) {
                return;
            }
            addPencil(section, first.getAttribute('data-dte-setting'));
        });
        placements.forEach(function (place) {
            place();
        });
        window.addEventListener('scroll', function () {
            placements.forEach(function (place) {
                place();
            });
        }, true);
        window.addEventListener('resize', function () {
            placements.forEach(function (place) {
                place();
            });
        });
        window.addEventListener('load', function () {
            placements.forEach(function (place) {
                place();
            });
        });

        Object.keys(ids).forEach(function (id) {
            var setting = api(id);
            if (!setting || !setting.bind) {
                return;
            }
            setting.bind(function (value) {
                applyValue(id, value);
            });
        });
    });
}(wp.customize));
