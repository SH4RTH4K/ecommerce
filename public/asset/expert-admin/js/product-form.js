(function (window, document) {
    'use strict';

    function refreshChosen(element) {
        if (!element || !window.jQuery) {
            return;
        }
        window.jQuery(element).trigger('liszt:updated');
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function looksLikeSpecLabel(line) {
        return /^[A-Z][A-Za-z]*(?:\s+[A-Z][A-Za-z]*){0,5}$/.test(line);
    }

    /**
     * Client-side mirror of SuperAdminController::parseSpecifications() so
     * admins can preview the storefront table before saving.
     */
    function parseSpecificationsPreview(rawText) {
        var sections = [];
        var currentSectionName = null;
        var currentRows = [];
        var pendingLabel = null;
        var pendingValues = [];
        var pendingExplicit = false;

        function ensureSection(name) {
            for (var i = 0; i < sections.length; i++) {
                if (sections[i].name === name) {
                    return sections[i];
                }
            }
            var entry = { name: name, rows: [] };
            sections.push(entry);
            return entry;
        }

        function flushPending() {
            if (!pendingLabel || !pendingValues.length) {
                return;
            }
            var joined = pendingValues.join('\n').trim();
            if (!joined) {
                return;
            }
            if (currentSectionName !== null) {
                ensureSection(currentSectionName).rows.push({ label: pendingLabel, value: joined });
            } else {
                currentRows.push({ label: pendingLabel, value: joined });
            }
        }

        function resetPending() {
            pendingLabel = null;
            pendingValues = [];
            pendingExplicit = false;
        }

        function startPending(label, values, explicit) {
            pendingLabel = String(label || '').trim();
            pendingValues = (values || []).map(function (v) { return String(v || '').trim(); }).filter(Boolean);
            pendingExplicit = !!explicit;
        }

        String(rawText || '').split(/\r\n|\r|\n/).forEach(function (rawLine) {
            var isIndented = /^[\t ]+/.test(rawLine);
            var line = rawLine.trim();

            if (!line) {
                flushPending();
                resetPending();
                return;
            }

            var sectionMatch = line.match(/^\[(.+)\]$/);
            if (sectionMatch) {
                flushPending();
                resetPending();
                currentSectionName = sectionMatch[1].trim();
                if (currentSectionName) {
                    ensureSection(currentSectionName);
                }
                return;
            }

            if (isIndented && pendingLabel !== null) {
                pendingValues.push(line);
                return;
            }

            var tabParts = line.split(/\t+/).map(function (item) { return item.trim(); }).filter(Boolean);
            if (tabParts.length >= 2) {
                flushPending();
                resetPending();
                startPending(tabParts.shift(), [tabParts.join(' ')], true);
                return;
            }

            var colonIndex = line.indexOf(':');
            var parts = colonIndex > -1 ? [line.slice(0, colonIndex).trim(), line.slice(colonIndex + 1).trim()] : [line];

            if (pendingLabel !== null) {
                if (pendingExplicit && pendingValues.length && parts.length === 2 && parts[0]) {
                    flushPending();
                    resetPending();
                    startPending(parts[0], [parts[1]], true);
                } else if (pendingValues.length && parts.length === 1 && looksLikeSpecLabel(line)) {
                    flushPending();
                    resetPending();
                    startPending(line, [], false);
                } else {
                    pendingValues.push(line);
                }
                return;
            }

            if (parts.length === 2 && parts[0]) {
                startPending(parts[0], [parts[1]], true);
                return;
            }

            if (looksLikeSpecLabel(line)) {
                startPending(line, [], false);
            }
        });

        flushPending();

        return { flatRows: currentRows, sections: sections };
    }

    function renderSpecPreviewHtml(parsed) {
        if (!parsed.flatRows.length && !parsed.sections.length) {
            return '<p class="muted" style="margin:0">No specifications entered yet.</p>';
        }

        var html = '<table class="table table-bordered table-condensed spec-preview-table"><tbody>';
        parsed.flatRows.forEach(function (row) {
            html += '<tr><th>' + escapeHtml(row.label) + '</th><td>' + escapeHtml(row.value).replace(/\n/g, '<br>') + '</td></tr>';
        });
        parsed.sections.forEach(function (section) {
            html += '<tr class="spec-preview-section"><th colspan="2">' + escapeHtml(section.name) + '</th></tr>';
            section.rows.forEach(function (row) {
                html += '<tr><th>' + escapeHtml(row.label) + '</th><td>' + escapeHtml(row.value).replace(/\n/g, '<br>') + '</td></tr>';
            });
        });
        html += '</tbody></table>';
        return html;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var fieldset = document.querySelector('.product-form-fieldset');
        if (!fieldset) {
            return;
        }

        var form = fieldset.closest('form');
        var config = window.LucentProductFormConfig || {};
        var templates = config.specificationTemplates || {};
        var brandCompanyMap = config.brandCompanyMap || {};

        var company = document.getElementById('company_id');
        var branch = document.getElementById('branch_id');
        var category = document.getElementById('catId');
        var subCategory = document.getElementById('selectSubCategory');
        var brand = document.getElementById('brand_id');
        var series = document.getElementById('product_series_id');

        var specField = document.getElementById('specifications');
        var specTemplateBtn = document.getElementById('load-spec-template');
        var specTemplateStatus = document.getElementById('spec-template-status');
        var specPreviewBtn = document.getElementById('preview-specifications-btn');
        var specPreviewBox = document.getElementById('specifications-live-preview');

        var previewEl = document.getElementById('product-code-preview');
        var previewMeta = document.getElementById('product-code-preview-meta');
        var previewUrl = fieldset.getAttribute('data-preview-url');
        var csrfToken = fieldset.getAttribute('data-csrf-token');
        var previewTimer = null;

        function showAttributes() {
            if (!category) {
                return;
            }
            document.querySelectorAll('.catalog-attribute-group').forEach(function (group) {
                group.style.display = group.getAttribute('data-category') === category.value ? 'block' : 'none';
            });
        }

        function filterSubcategories(preserveCurrentCategory) {
            if (!category || !subCategory) {
                return;
            }

            if (preserveCurrentCategory && subCategory.value) {
                var currentOption = subCategory.options[subCategory.selectedIndex];
                var parentId = currentOption ? currentOption.getAttribute('data-parent-category') : '';
                if (parentId && category.value !== parentId) {
                    category.value = parentId;
                    refreshChosen(category);
                }
            }

            var activeCategory = category.value;
            Array.prototype.forEach.call(subCategory.options, function (option, index) {
                if (!index || !option.value) {
                    option.hidden = false;
                    option.disabled = false;
                    return;
                }
                var matches = !activeCategory || option.getAttribute('data-parent-category') === activeCategory;
                option.hidden = !matches;
                option.disabled = !matches;
            });

            if (subCategory.selectedOptions.length && subCategory.selectedOptions[0].disabled) {
                subCategory.value = '';
            }
            refreshChosen(subCategory);
        }

        function showSeries() {
            if (!brand || !series) {
                return;
            }
            var activeBrand = brand.value;
            Array.prototype.forEach.call(series.options, function (option, index) {
                if (!index || !option.value) {
                    option.hidden = false;
                    option.disabled = false;
                    return;
                }
                var matches = !!activeBrand && option.getAttribute('data-brand') === activeBrand;
                option.hidden = !matches;
                option.disabled = !matches;
            });

            if (series.selectedOptions.length && series.selectedOptions[0].disabled) {
                series.value = '';
            }
            refreshChosen(series);
        }

        function syncCompanyFromBrand() {
            if (!company || !brand) {
                return;
            }
            var brandCompanyId = brandCompanyMap[brand.value] || null;
            if (!company.value && brandCompanyId) {
                company.value = String(brandCompanyId);
                refreshChosen(company);
            }
        }

        function refreshSpecTemplate() {
            if (!category || !specTemplateBtn || !specTemplateStatus) {
                return;
            }
            var template = templates[category.value];
            specTemplateBtn.disabled = !template;
            specTemplateStatus.textContent = template ? template.name + ' available' : 'No template configured';
        }

        function updateSpecPreview() {
            if (!specField || !specPreviewBox || specPreviewBox.hidden) {
                return;
            }
            specPreviewBox.innerHTML = renderSpecPreviewHtml(parseSpecificationsPreview(specField.value));
        }

        function setCodePreview(message) {
            if (previewEl) {
                previewEl.textContent = message;
            }
        }

        function requestCodePreview() {
            if (!form || !previewUrl) {
                return;
            }
            clearTimeout(previewTimer);
            previewTimer = setTimeout(function () {
                var payload = new FormData();
                var fieldMap = [
                    ['company_id', 'company_id'],
                    ['branch_id', 'branch_id'],
                    ['category_id', 'category_id'],
                    ['sub_category_id', 'subcategory_id'],
                    ['manufacturer_id', 'manufacturer_id'],
                    ['product_series_id', 'series_id'],
                    ['variant_code', 'variant_code'],
                    ['custom_prefix', 'custom_prefix'],
                    ['custom_suffix', 'custom_suffix'],
                    ['product_type_code', 'product_type_code']
                ];
                fieldMap.forEach(function (pair) {
                    var element = form.querySelector('[name="' + pair[0] + '"]');
                    if (element) {
                        payload.append(pair[1], element.value || '');
                    }
                });

                fetch(previewUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    },
                    body: payload
                })
                .then(function (response) {
                    return response.json().then(function (json) {
                        return { ok: response.ok, json: json };
                    });
                })
                .then(function (result) {
                    if (result.ok && result.json && result.json.preview) {
                        setCodePreview(result.json.preview);
                        if (previewMeta && result.json.configuration && result.json.configuration.name) {
                            var currentCodeEl = previewMeta.querySelector('code');
                            var suffix = currentCodeEl ? ' · Current saved code: <code>' + escapeHtml(currentCodeEl.textContent) + '</code>' : '';
                            previewMeta.innerHTML = 'Active configuration: ' + escapeHtml(result.json.configuration.name) + suffix;
                        }
                        return;
                    }

                    var message = result.json && (result.json.message || result.json.error);
                    if (!message && result.json && result.json.errors && result.json.errors.product_code && result.json.errors.product_code.length) {
                        message = result.json.errors.product_code[0];
                    }
                    setCodePreview(message || 'Select the required fields to generate a preview.');
                })
                .catch(function () {
                    setCodePreview('Unable to load product code preview right now.');
                });
            }, 180);
        }

        function bindSelectChange(element, handler) {
            if (!element) {
                return;
            }
            if (window.jQuery) {
                window.jQuery(element).on('change', handler);
            } else {
                element.addEventListener('change', handler);
            }
        }

        bindSelectChange(category, function () {
            filterSubcategories(false);
            showAttributes();
            refreshSpecTemplate();
            requestCodePreview();
        });

        bindSelectChange(subCategory, function () {
            if (subCategory.value) {
                var selected = subCategory.options[subCategory.selectedIndex];
                var parent = selected ? selected.getAttribute('data-parent-category') : '';
                if (parent && category && category.value !== parent) {
                    category.value = parent;
                    refreshChosen(category);
                    showAttributes();
                    refreshSpecTemplate();
                }
            }
            requestCodePreview();
        });

        bindSelectChange(brand, function () {
            syncCompanyFromBrand();
            showSeries();
            requestCodePreview();
        });

        [company, branch, series].forEach(function (element) {
            bindSelectChange(element, requestCodePreview);
        });

        if (specTemplateBtn && specField) {
            specTemplateBtn.addEventListener('click', function () {
                var template = category ? templates[category.value] : null;
                if (!template) {
                    return;
                }
                if (specField.value.trim() && !window.confirm('Replace the current specifications with the category template?')) {
                    return;
                }
                specField.value = template.content;
                updateSpecPreview();
            });
        }

        if (specPreviewBtn && specPreviewBox && specField) {
            specPreviewBtn.addEventListener('click', function () {
                var nextHidden = !specPreviewBox.hidden;
                specPreviewBox.hidden = nextHidden;
                specPreviewBtn.setAttribute('aria-expanded', nextHidden ? 'false' : 'true');
                specPreviewBtn.innerHTML = nextHidden
                    ? '<i class="icon-eye-open"></i> Preview table'
                    : '<i class="icon-eye-close"></i> Hide preview';
                if (!nextHidden) {
                    updateSpecPreview();
                }
            });
            specField.addEventListener('input', updateSpecPreview);
            specField.addEventListener('change', updateSpecPreview);
        }

        function bindImagePreview(inputId, previewId, maxFiles) {
            var input = document.getElementById(inputId);
            var previewContainer = document.getElementById(previewId);
            if (!input || !previewContainer) {
                return;
            }
            input.addEventListener('change', function () {
                previewContainer.innerHTML = '';
                Array.prototype.slice.call(input.files || [], 0, maxFiles).forEach(function (file) {
                    var image = document.createElement('img');
                    image.src = window.URL.createObjectURL(file);
                    image.alt = file.name;
                    image.className = 'product-preview-thumb';
                    image.onload = function () {
                        window.URL.revokeObjectURL(image.src);
                    };
                    previewContainer.appendChild(image);
                });
            });
        }

        bindImagePreview('product_image', 'primary-image-preview', 1);
        bindImagePreview('gallery_images', 'new-gallery-preview', 10);

        filterSubcategories(true);
        showAttributes();
        showSeries();
        refreshSpecTemplate();
        requestCodePreview();

        if (window.jQuery) {
            window.jQuery(function () {
                refreshChosen(company);
                refreshChosen(category);
                refreshChosen(subCategory);
                refreshChosen(brand);
                refreshChosen(series);
            });
        }
    });
}(window, document));
