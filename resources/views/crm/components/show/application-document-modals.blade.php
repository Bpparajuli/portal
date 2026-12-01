{{-- CRM student show: Add Application + Add Document popups --}}
@php
    $__modalUser = auth()->user();
    $__modalAppPrefix = $__modalUser->is_admin ? 'admin' : ($__modalUser->is_staff ? 'staff' : 'agent');
    $__modalDocPrefix = $__modalAppPrefix;
    $__modalDocTypes = \App\Http\Controllers\DocumentController::allDocumentTypes();
    $__modalUploaded = $student->documents
        ->pluck('document_type')
        ->map(fn ($t) => strtolower(str_replace(' ', '', (string) $t)))
        ->unique()
        ->all();
    $__modalCanApply = $__modalUser->is_agent ? empty(array_diff($__modalDocTypes, $__modalUploaded)) : true;
    $__modalUniversities = $universities ?? collect();
@endphp

{{-- MODAL: ADD APPLICATION --}}
@if ($__modalCanApply)
<div id="addApplicationModal" class="modal-overlay" style="display:none;">
    <div class="modal-content large" style="max-width:720px;">
        <div class="modal-header">
            <span><i class="fas fa-plus-circle" style="color:#820b5c;"></i> Add Application</span>
            <button type="button" onclick="closeModal('addApplicationModal')"
                style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form id="addApplicationForm">
            @csrf
            <input type="hidden" name="student_id" value="{{ $student->id }}">
            <div class="modal-body">
                <div id="addAppAlert" class="alert alert-danger py-2" style="display:none; font-size:.78rem;"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.72rem;font-weight:700;color:#475569;">University *</label>
                        <select name="university_id" id="addAppUniversity" class="form-select form-select-sm" required>
                            <option value="">-- Select University --</option>
                            @foreach ($__modalUniversities as $uni)
                                <option value="{{ $uni->id }}">{{ $uni->name }}@if ($uni->city) - {{ $uni->city }}@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.72rem;font-weight:700;color:#475569;">Course *</label>
                        <select name="course_id" id="addAppCourse" class="form-select form-select-sm" required disabled>
                            <option value="">-- Select university first --</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.72rem;font-weight:700;color:#475569;">Intake <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="intake" id="addAppIntake" class="form-control form-control-sm"
                            placeholder="e.g. 2026 Fall / September">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:.72rem;font-weight:700;color:#475569;">SOP Document *</label>
                        <input type="file" name="sop_file" id="addAppSop" class="form-control form-control-sm"
                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                        <div class="text-muted" style="font-size:.62rem;">PDF, DOC, DOCX, JPG, PNG &middot; max 15MB</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="closeModal('addApplicationModal')">Cancel</button>
                <button type="submit" class="btn btn-sm" id="addAppSubmit" style="background:#1a0262;color:#fff;border-color:#1a0262;">
                    <i class="fas fa-save me-1"></i>Save Application
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL: ADD DOCUMENT --}}
<div id="addDocumentModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="max-width:560px;">
        <div class="modal-header">
            <span><i class="fas fa-file-upload" style="color:#820b5c;"></i> Add Document</span>
            <button type="button" onclick="closeModal('addDocumentModal')"
                style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form id="addDocumentForm">
            @csrf
            <div class="modal-body">
                <div id="addDocAlert" class="alert alert-danger py-2" style="display:none; font-size:.78rem;"></div>
                <div class="mb-3">
                    <label class="form-label" style="font-size:.72rem;font-weight:700;color:#475569;">Document Type *</label>
                    <select name="document_type" id="addDocType" class="form-select form-select-sm" required>
                        <option value="">-- Select Document Type --</option>
                        @foreach ($__modalDocTypes as $type)
                            @php $__already = in_array($type, $__modalUploaded, true); @endphp
                            <option value="{{ $type }}" @disabled($__already)>
                                {{ ucwords(str_replace('_', ' ', $type)) }}{{ $__already ? ' (already uploaded)' : '' }}
                            </option>
                        @endforeach
                        <option value="__other__">Other (custom name)</option>
                    </select>
                </div>
                <div class="mb-3" id="addDocCustomWrap" style="display:none;">
                    <label class="form-label" style="font-size:.72rem;font-weight:700;color:#475569;">Document Name *</label>
                    <input type="text" name="custom_name" id="addDocCustomName" class="form-control form-control-sm"
                        placeholder="Enter document name">
                </div>
                <div class="mb-1">
                    <label class="form-label" style="font-size:.72rem;font-weight:700;color:#475569;">File *</label>
                    <input type="file" name="file" id="addDocFile" class="form-control form-control-sm"
                        accept=".jpg,.jpeg,.png,.pdf" required>
                    <div class="text-muted" style="font-size:.62rem;">JPG, PNG, PDF &middot; max 50MB</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="closeModal('addDocumentModal')">Cancel</button>
                <button type="submit" class="btn btn-sm" id="addDocSubmit" style="background:#1a0262;color:#fff;border-color:#1a0262;">
                    <i class="fas fa-upload me-1"></i>Upload Document
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const appStoreUrl = @json(route($__modalAppPrefix . '.applications.store'));
    const coursesUrl = @json(route($__modalAppPrefix . '.applications.get-courses', ['universityId' => '__ID__']));
    const docStoreUrl = @json(route($__modalDocPrefix . '.documents.store', $student));
    const docOtherUrl = @json(route($__modalDocPrefix . '.documents.storeOther', $student));

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function showErrors(el, data) {
        const msgs = [];
        if (data && data.errors) {
            Object.values(data.errors).forEach(arr => (arr || []).forEach(m => msgs.push(m)));
        }
        if (!msgs.length && data && data.message) msgs.push(data.message);
        if (!msgs.length) msgs.push('Something went wrong. Please try again.');
        el.innerHTML = '<ul style="margin:0;padding-left:1.1rem;">' + msgs.map(m => '<li>' + esc(m) + '</li>').join('') + '</ul>';
        el.style.display = 'block';
    }

    function hideErrors(el) { el.style.display = 'none'; el.innerHTML = ''; }

    function goToTab(tab) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.location.href = url.toString();
    }

    // Activate tab from ?tab= after reload
    const wantedTab = new URLSearchParams(window.location.search).get('tab');
    if (wantedTab === 'applications' || wantedTab === 'documents') {
        const tabBtn = document.querySelector('.crm-tab[onclick*="\'' + wantedTab + '\'"]');
        if (tabBtn && typeof switchTab === 'function') {
            switchTab(wantedTab, tabBtn);
            const clean = new URL(window.location.href);
            clean.searchParams.delete('tab');
            window.history.replaceState({}, '', clean.toString());
        }
    }

    // ---------- APPLICATION MODAL ----------
    const appModal = document.getElementById('addApplicationModal');
    const appForm = document.getElementById('addApplicationForm');
    const appAlert = document.getElementById('addAppAlert');
    const appUni = document.getElementById('addAppUniversity');
    const appCourse = document.getElementById('addAppCourse');
    const appBtn = document.getElementById('addAppSubmit');

    function loadCourses(uniId) {
        if (!appCourse) return;
        if (!uniId) {
            appCourse.innerHTML = '<option value="">-- Select university first --</option>';
            appCourse.disabled = true;
            return;
        }
        appCourse.innerHTML = '<option value="">Loading...</option>';
        appCourse.disabled = true;
        fetch(coursesUrl.replace('__ID__', uniId), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(r => r.json())
            .then(data => {
                if (Array.isArray(data) && data.length) {
                    let opts = '<option value="">-- Select Course --</option>';
                    data.forEach(c => { opts += '<option value="' + c.id + '">' + esc(c.title) + '</option>'; });
                    appCourse.innerHTML = opts;
                    appCourse.disabled = false;
                } else {
                    appCourse.innerHTML = '<option value="">No courses available</option>';
                    appCourse.disabled = true;
                }
            })
            .catch(() => {
                appCourse.innerHTML = '<option value="">Failed to load courses</option>';
                appCourse.disabled = true;
            });
    }

    window.openAddApplicationModal = function () {
        if (!appModal) return;
        appForm.reset();
        hideErrors(appAlert);
        appCourse.innerHTML = '<option value="">-- Select university first --</option>';
        appCourse.disabled = true;
        appBtn.disabled = false;
        appBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save Application';
        appModal.style.display = 'flex';
    };

    if (appUni) {
        appUni.addEventListener('change', function () { loadCourses(this.value); });
    }

    if (appForm) {
        appForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (appBtn.disabled) return;
            hideErrors(appAlert);
            appBtn.disabled = true;
            appBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

            fetch(appStoreUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                body: new FormData(appForm)
            })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    if (ok && data.success) {
                        closeModal('addApplicationModal');
                        goToTab('applications');
                        return;
                    }
                    showErrors(appAlert, data);
                })
                .catch(() => showErrors(appAlert, { message: 'Unable to save the application. Please try again.' }))
                .finally(() => {
                    appBtn.disabled = false;
                    appBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save Application';
                });
        });
    }

    // ---------- DOCUMENT MODAL ----------
    const docModal = document.getElementById('addDocumentModal');
    const docForm = document.getElementById('addDocumentForm');
    const docAlert = document.getElementById('addDocAlert');
    const docType = document.getElementById('addDocType');
    const docCustomWrap = document.getElementById('addDocCustomWrap');
    const docCustomName = document.getElementById('addDocCustomName');
    const docBtn = document.getElementById('addDocSubmit');

    function syncDocType() {
        const isOther = docType.value === '__other__';
        docCustomWrap.style.display = isOther ? 'block' : 'none';
        docCustomName.required = isOther;
        if (!isOther) docCustomName.value = '';
    }

    window.openAddDocumentModal = function () {
        if (!docModal) return;
        docForm.reset();
        hideErrors(docAlert);
        syncDocType();
        docBtn.disabled = false;
        docBtn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload Document';
        docModal.style.display = 'flex';
    };

    if (docType) {
        docType.addEventListener('change', syncDocType);
    }

    if (docForm) {
        docForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (docBtn.disabled) return;
            hideErrors(docAlert);
            docBtn.disabled = true;
            docBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Uploading...';

            const isOther = docType.value === '__other__';
            const url = isOther ? docOtherUrl : docStoreUrl;

            fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                body: new FormData(docForm)
            })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    if (ok && data.success) {
                        closeModal('addDocumentModal');
                        goToTab('documents');
                        return;
                    }
                    showErrors(docAlert, data);
                })
                .catch(() => showErrors(docAlert, { message: 'Unable to upload the document. Please try again.' }))
                .finally(() => {
                    docBtn.disabled = false;
                    docBtn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload Document';
                });
        });
    }
});
</script>
