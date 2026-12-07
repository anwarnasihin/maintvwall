
@extends('layouts.master')

@section('content')

<style>
    .monitoring-header {
        background: linear-gradient(135deg, #008ED3, #001a33);
        color: white;
        padding: 22px;
        border-radius: 12px;
        margin-bottom: 20px;
    }

    .monitoring-stat {
        border-radius: 12px;
        padding: 18px;
        background: white;
        box-shadow: 0 3px 12px rgba(0,0,0,.08);
        border-left: 5px solid #008ED3;
        margin-bottom: 15px;
    }

    .monitoring-stat.online { border-left-color: #28a745; }
    .monitoring-stat.offline { border-left-color: #dc3545; }
    .monitoring-stat.disabled { border-left-color: #6c757d; }

    .monitoring-stat h3 {
        font-size: 30px;
        font-weight: 800;
        margin: 0;
    }

    .monitoring-stat p {
        margin: 5px 0 0;
        color: #777;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 12px;
    }

    .display-card {
        background: white;
        border-radius: 12px;
        padding: 18px;
        margin-bottom: 18px;
        box-shadow: 0 3px 12px rgba(0,0,0,.08);
        border-top: 4px solid #008ED3;
        transition: .25s;
    }

    .display-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0,0,0,.12);
    }

    .display-card.status-online { border-top-color: #28a745; }
    .display-card.status-offline { border-top-color: #dc3545; }
    .display-card.status-disabled { border-top-color: #6c757d; }

    .display-icon {
        font-size: 30px;
        color: #008ED3;
    }

    .display-detail {
        font-size: 13px;
        color: #666;
        margin-top: 10px;
        line-height: 1.8;
        overflow-wrap: anywhere;
    }

    .status-indicator {
        font-size: 11px;
        font-weight: 800;
        padding: 6px 12px;
        border-radius: 20px;
    }

    .status-online {
        background: #d4edda;
        color: #155724;
    }

    .status-offline {
        background: #f8d7da;
        color: #721c24;
    }

    .status-disabled {
        background: #e2e3e5;
        color: #383d41;
    }

    .monitoring-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 15px;
    }

    #monitoring-error {
        display: none;
    }

    .group-switcher {
    margin-top: 15px;
    padding-top: 12px;
    border-top: 1px solid #eee;
}

.group-switcher label {
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 6px;
}

.group-switcher select {
    font-size: 13px;
}

.active-group-label {
    font-size: 13px;
    margin-top: 10px;
}

.group-switcher button {
    margin-top: 8px;
}
</style>

<section class="content">
    <div class="container-fluid pt-3">

        <!-- HEADER -->
        <div class="monitoring-header">
            <div class="d-flex align-items-center">
                <i class="fas fa-desktop fa-3x mr-3"></i>
                <div>
                    <h4 class="font-weight-bold mb-1">
                        TV WALL DISPLAY MONITORING
                    </h4>
                    <div>
                        Monitoring kondisi perangkat TV Wall secara real-time
                    </div>
                </div>
            </div>
        </div>

        <!-- SUMMARY -->
        <div class="row">

            <div class="col-md-3 col-6">
                <div class="monitoring-stat">
                    <h3 id="total-display">0</h3>
                    <p>Total Display</p>
                </div>
            </div>

            <div class="col-md-3 col-6">
                <div class="monitoring-stat online">
                    <h3 id="online-display">0</h3>
                    <p>Online</p>
                </div>
            </div>

            <div class="col-md-3 col-6">
                <div class="monitoring-stat offline">
                    <h3 id="offline-display">0</h3>
                    <p>Offline</p>
                </div>
            </div>

            <div class="col-md-3 col-6">
                <div class="monitoring-stat disabled">
                    <h3 id="disabled-display">0</h3>
                    <p>Disabled</p>
                </div>
            </div>

        </div>

        <!-- TOOLBAR -->
        <div class="card">
            <div class="card-body">

                <div class="monitoring-toolbar">
                    <div>
                        <h5 class="font-weight-bold mb-1">
                            <i class="fas fa-network-wired mr-2"></i>
                            Daftar Perangkat
                        </h5>
                        <small class="text-muted">
                            Status diperbarui otomatis setiap 10 detik.
                        </small>
                    </div>

                    <div>
                        <button type="button"
                                class="btn btn-success btn-sm mr-1"
                                id="open-register-display"
                                data-toggle="modal"
                                data-target="#registerDisplayModal">
                            <i class="fas fa-plus mr-1"></i>
                            Tambah Display
                        </button>

                        <button type="button"
                                class="btn btn-primary btn-sm"
                                id="refresh-monitoring">
                            <i class="fas fa-sync-alt mr-1"></i>
                            Refresh
                        </button>
                    </div>
                </div>

                <div id="monitoring-error"
                     class="alert alert-danger">
                    Gagal mengambil data monitoring.
                    <span id="monitoring-error-message"></span>
                </div>

                <div class="text-muted small mb-3">
                    Terakhir diperbarui:
                    <strong id="last-updated">Belum tersedia</strong>
                </div>

                <!-- DISPLAY CARDS -->
                <div class="row" id="display-list">

                    <div class="col-12 text-center text-muted py-4">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Mengambil data perangkat...
                    </div>

                </div>

            </div>
        </div>

    </div>
    <!-- MODAL TAMBAH DISPLAY -->
    <div class="modal fade" id="registerDisplayModal" tabindex="-1"
         role="dialog" aria-labelledby="registerDisplayModalLabel"
         aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="registerDisplayModalLabel">
                        <i class="fas fa-desktop mr-2"></i>
                        Daftarkan Display Baru
                    </h5>
                    <button type="button" class="close" data-dismiss="modal"
                            aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="register-display-form">
                    <div class="modal-body">

                        <div id="register-display-error"
                             class="alert alert-danger" style="display:none;">
                        </div>

                        <div class="form-group">
                            <label for="new-display-name">Nama Display</label>
                            <input type="text"
                                   class="form-control"
                                   id="new-display-name"
                                   name="display_name"
                                   maxlength="150"
                                   placeholder="Contoh: TV Wall Lobby"
                                   required>
                        </div>

                        <div class="form-group">
                            <label>Group yang Ditugaskan</label>
                            <div id="new-display-groups"
                                 class="border rounded p-3">
                                <span class="text-muted">
                                    Memuat daftar Group...
                                </span>
                            </div>
                            <small class="form-text text-muted">
                                Pilih satu atau beberapa Group untuk Display ini.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="new-display-active-group">
                                Active Group
                            </label>
                            <select class="form-control"
                                    id="new-display-active-group"
                                    name="active_group_id"
                                    required
                                    disabled>
                                <option value="">Pilih Active Group</option>
                            </select>
                        </div>

                        <div id="register-display-result"
                             class="alert alert-success"
                             style="display:none;">
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                                data-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-primary"
                                id="submit-register-display">
                            <i class="fas fa-save mr-1"></i>
                            Daftarkan Display
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

</section>

<!-- MODAL KELOLA GROUP DISPLAY -->
<div class="modal fade" id="manageDisplayGroupsModal" tabindex="-1"
     role="dialog" aria-labelledby="manageDisplayGroupsModalLabel"
     aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="manageDisplayGroupsModalLabel">
                    <i class="fas fa-layer-group mr-2"></i>
                    Kelola Group Display
                </h5>
                <button type="button" class="close" data-dismiss="modal"
                        aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="manage-display-groups-form">
                <div class="modal-body">
                    <div id="manage-display-groups-error"
                         class="alert alert-danger" style="display:none;"></div>
                    <p class="text-muted">
                        Pilih Group yang boleh digunakan oleh Display ini.
                    </p>
                    <div id="manage-display-groups-list"
                         class="border rounded p-3">
                        Memuat daftar Group...
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                            data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"
                            id="save-display-groups">
                        <i class="fas fa-save mr-1"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    const statusUrl = @json(route('admin.displayMonitoring.status'));
    const changeGroupUrl = @json(url('/admin/display-monitoring'));
    const csrfToken = @json(csrf_token());
    const updateGroupsUrl = @json(url('/admin/display-monitoring'));
    const manageGroupsModal = document.getElementById('manageDisplayGroupsModal');
    const manageGroupsForm = document.getElementById('manage-display-groups-form');
    const manageGroupsList = document.getElementById('manage-display-groups-list');
    const manageGroupsError = document.getElementById('manage-display-groups-error');
    const saveGroupsButton = document.getElementById('save-display-groups');
    let editingDisplayId = null;

    const displayList = document.getElementById('display-list');
    const errorBox = document.getElementById('monitoring-error');
    const errorMessage = document.getElementById('monitoring-error-message');
    let availableGroupsCache = [];
    let currentDisplays = [];
    let registrationSucceeded = false;


    const registerForm = document.getElementById('register-display-form');
    const registerGroups = document.getElementById('new-display-groups');
    const activeGroupSelect = document.getElementById('new-display-active-group');
    const registerError = document.getElementById('register-display-error');
    const registerResult = document.getElementById('register-display-result');
    const registerButton = document.getElementById('submit-register-display');

    function openManageGroupsModal(displayId) {
        const display = currentDisplays.find(item =>
            Number(item.id) === Number(displayId)
        );

        if (!display) {
            alert('Data Display tidak ditemukan. Silakan refresh monitoring.');
            return;
        }

        editingDisplayId = Number(displayId);

        const assignedIds = (display.groups || []).map(group =>
            Number(group.id)
        );

        document.getElementById('manageDisplayGroupsModalLabel').innerHTML =
            '<i class="fas fa-layer-group mr-2"></i> Kelola Grup - ' +
            escapeHtml(display.display_name);

        manageGroupsError.style.display = 'none';

        manageGroupsList.innerHTML = availableGroupsCache.map(group => `
            <div class="custom-control custom-checkbox mb-2">
                <input type="checkbox"
                       class="custom-control-input manage-group-checkbox"
                       id="manage-group-${Number(group.id)}"
                       value="${Number(group.id)}"
                       ${(
                           assignedIds.includes(Number(group.id)) ||
                           (display.active_group &&
                            Number(display.active_group.id) === Number(group.id))
                       ) ? 'checked' : ''}
                       ${(
                           display.active_group &&
                           Number(display.active_group.id) === Number(group.id)
                       ) ? 'disabled' : ''}>
                <label class="custom-control-label"
                       for="manage-group-${Number(group.id)}">
                    ${escapeHtml(group.name)}
                    ${display.active_group &&
                      Number(display.active_group.id) === Number(group.id)
                        ? '<span class="badge badge-success ml-2">Aktif</span>'
                        : ''}
                </label>
            </div>
        `).join('') || '<span class="text-muted">Belum ada Group tersedia.</span>';

        $('#manageDisplayGroupsModal').modal('show');
    }

    function updateActiveGroupOptions() {
        const selected = Array.from(
            registerGroups.querySelectorAll('input[name="group_ids[]"]:checked')
        ).map(input => Number(input.value));

        const previous = activeGroupSelect.value;
        activeGroupSelect.innerHTML = '<option value="">Pilih Active Group</option>';

        availableGroupsCache.filter(group =>
            selected.includes(Number(group.id))
        ).forEach(group => {
            const option = document.createElement('option');
            option.value = group.id;
            option.textContent = group.name;
            activeGroupSelect.appendChild(option);
        });

        activeGroupSelect.disabled = selected.length === 0;

        if (selected.includes(Number(previous))) {
            activeGroupSelect.value = previous;
        } else if (selected.length === 1) {
            activeGroupSelect.value = String(selected[0]);
        }
    }

    function renderRegistrationGroups() {
        registerButton.disabled = availableGroupsCache.length === 0;

        if (!availableGroupsCache.length) {
            registerGroups.textContent = 'Belum ada Group tersedia.';
            activeGroupSelect.innerHTML = '<option value="">Tidak tersedia</option>';
            activeGroupSelect.disabled = true;
            return;
        }

        registerGroups.innerHTML = availableGroupsCache.map(group => `
            <div class="custom-control custom-checkbox mb-2">
                <input type="checkbox"
                       class="custom-control-input"
                       id="registration-group-${Number(group.id)}"
                       name="group_ids[]"
                       value="${Number(group.id)}">
                <label class="custom-control-label"
                       for="registration-group-${Number(group.id)}">
                    ${escapeHtml(group.name)}
                </label>
            </div>
        `).join('');

        updateActiveGroupOptions();
    }

    document.getElementById('open-register-display')
        .addEventListener('click', function () {
            registerForm.reset();
            registrationSucceeded = false;
            registerError.style.display = 'none';
            registerResult.style.display = 'none';
            registerButton.disabled = false;
            renderRegistrationGroups();
        });

    registerGroups.addEventListener('change', updateActiveGroupOptions);

    registerForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        registerError.style.display = 'none';
        registerResult.style.display = 'none';

        const groupIds = Array.from(
            registerGroups.querySelectorAll('input[name="group_ids[]"]:checked')
        ).map(input => Number(input.value));

        const displayName = document.getElementById('new-display-name')
            .value.trim();

        const activeGroupId = Number(activeGroupSelect.value);

        if (!displayName || !groupIds.length ||
            !groupIds.includes(activeGroupId)) {
            registerError.textContent =
                'Isi nama Display, pilih Group, dan tentukan Active Group.';
            registerError.style.display = 'block';
            return;
        }

        registerButton.disabled = true;
        registerButton.textContent = 'Mendaftarkan...';

        try {
            const response = await fetch(changeGroupUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    display_name: displayName,
                    group_ids: groupIds,
                    active_group_id: activeGroupId
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                const errors = result.errors
                    ? Object.values(result.errors).flat().join(' ')
                    : '';

                throw new Error(
                    (result.message || 'Pendaftaran gagal.') + ' ' + errors
                );
            }

            if (!result.display?.display_code || !result.api_token) {
                throw new Error('Respons server tidak memuat Display Code atau API Token.');
            }

            registrationSucceeded = true;

            registerResult.innerHTML = `
                <h6 class="font-weight-bold">Display berhasil didaftarkan!</h6>
                <p class="mb-1">Nama: ${escapeHtml(result.display.display_name)}</p>
                <p class="mb-2">Display Code:
                    <code>${escapeHtml(result.display.display_code)}</code>
                </p>
                <label>API Token (simpan sekarang):</label>
                <input type="text" class="form-control"
                       id="new-display-api-token"
                       value="${escapeHtml(result.api_token)}" readonly>
                <button type="button" class="btn btn-outline-primary btn-sm mt-2"
                        id="copy-display-token">Salin API Token</button>
                <div class="alert alert-warning mt-3 mb-0">
                    API Token hanya ditampilkan sekali. Simpan dengan aman.
                </div>
            `;

            registerResult.style.display = 'block';

            document.getElementById('copy-display-token')
                .addEventListener('click', async function () {
                    const token = document.getElementById('new-display-api-token');
                    token.select();

                    try {
                        if (navigator.clipboard && window.isSecureContext) {
                            await navigator.clipboard.writeText(token.value);
                        } else if (!document.execCommand('copy')) {
                            throw new Error('Salin manual.');
                        }
                        alert('API Token berhasil disalin.');
                    } catch (error) {
                        alert('Silakan salin API Token secara manual.');
                    }
                });

            await loadMonitoring();

        } catch (error) {
            registerError.textContent = error.message;
            registerError.style.display = 'block';
        } finally {
            registerButton.disabled = registrationSucceeded;
            registerButton.innerHTML =
                '<i class="fas fa-save mr-1"></i> Daftarkan Display';
        }
    });

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function formatDate(value) {
        if (!value) return 'Belum pernah';

        const date = new Date(value);

        if (isNaN(date.getTime())) return '-';

        return date.toLocaleString('id-ID', {
            timeZone: 'Asia/Jakarta',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        }) + ' WIB';
    }

    function getStatusLabel(status) {
        const labels = {
            online: 'ONLINE',
            offline: 'OFFLINE',
            disabled: 'DISABLED'
        };

        return labels[status] || 'UNKNOWN';
    }

    function renderDisplays(displays, availableGroups) {

        currentDisplays = displays || [];
        availableGroupsCache = availableGroups || [];

        if (!displays.length) {
            displayList.innerHTML = `
                <div class="col-12 text-center text-muted py-4">
                    <i class="fas fa-info-circle mr-2"></i>
                    Belum ada perangkat Display terdaftar.
                </div>
            `;
            return;
        }

        displayList.innerHTML = displays.map(function (display) {

            const status = ['online', 'offline', 'disabled']
                .includes(display.status) ? display.status : 'offline';

            const assignedGroups = Array.isArray(display.groups)
                ? display.groups
                : [];

            const groups = assignedGroups.length
                ? assignedGroups.map(group => escapeHtml(group.name)).join(', ')
                : 'Belum ditentukan';

            const activeGroup = display.active_group || null;

            const activeGroupName = activeGroup
                ? escapeHtml(activeGroup.name)
                : 'Belum dipilih';

            const groupOptions = assignedGroups.map(group => `
                <option
                    value="${Number(group.id)}"
                    ${activeGroup && Number(activeGroup.id) === Number(group.id) ? 'selected' : ''}
                >
                    ${escapeHtml(group.name)}
                </option>
            `).join('');

            return `
                <div class="col-xl-4 col-md-6 col-12">
                    <div class="display-card status-${status}">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>
                                <i class="fas fa-desktop display-icon"></i>

                                <h5 class="font-weight-bold mt-2 mb-1">
                                    ${escapeHtml(display.display_name)}
                                </h5>

                                <small class="text-muted">
                                    ${escapeHtml(display.display_code)}
                                </small>
                            </div>

                            <span class="status-indicator status-${status}">
                                ${getStatusLabel(status)}
                            </span>

                        </div>

                        <div class="display-detail">

                            <div>
                                <i class="fas fa-server mr-2"></i>
                                Hostname:
                                ${escapeHtml(display.hostname || '-')}
                            </div>

                            <div>
                                <i class="fas fa-network-wired mr-2"></i>
                                IP Address:
                                ${escapeHtml(display.ip_address || '-')}
                            </div>

                            <div>
                                <i class="fas fa-layer-group mr-2"></i>
                                Group:
                                ${groups}
                            </div>

                            <div class="active-group-label">
                                <i class="fas fa-check-circle text-success mr-2"></i>
                                Group Aktif:
                                <strong>${activeGroupName}</strong>
                            </div>


                            ${assignedGroups.length > 0 ? `
                                <div class="group-switcher">
                                    <label for="group-select-${Number(display.id)}">
                                        PILIH GROUP BARU
                                    </label>

                                    <select
                                        class="form-control group-select"
                                        id="group-select-${Number(display.id)}"
                                        data-display-id="${Number(display.id)}"
                                                                        >
                                        <option value="" disabled ${activeGroup ? '' : 'selected'}>
                                            -- Pilih Group --
                                        </option>
                                        ${groupOptions}
                                    </select>

                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm btn-block change-group-btn"
                                        data-display-id="${Number(display.id)}"
                                    >
                                        <i class="fas fa-exchange-alt mr-1"></i>
                                        Ganti Group
                                    </button>
                                </div>
                            ` : `
                                <div class="alert alert-warning mt-3 mb-0">
                                    Belum ada Group yang tersedia.
                                </div>
                            `}

                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm btn-block mb-3 manage-groups-btn"
                                data-display-id="${Number(display.id)}"
                            >
                                <i class="fas fa-layer-group mr-1"></i>
                                Kelola Grup
                            </button>

                            <div class="d-flex mb-3">
                                <button type="button"
                                    class="btn btn-outline-warning btn-sm flex-fill mr-2 edit-display-btn"
                                    data-display-id="${Number(display.id)}">
                                    <i class="fas fa-edit mr-1"></i> Edit Nama
                                </button>
                                <button type="button"
                                    class="btn btn-outline-danger btn-sm flex-fill delete-display-btn"
                                    data-display-id="${Number(display.id)}"
                                    data-display-name="${escapeHtml(display.display_name)}">
                                    <i class="fas fa-trash mr-1"></i> Hapus
                                </button>
                            </div>

                            <div>
                                <i class="fas fa-heartbeat mr-2"></i>
                                Last Heartbeat:
                                ${formatDate(display.last_seen_at)}
                            </div>

                            <div>
                                <i class="fas fa-sync-alt mr-2"></i>
                                Last Sync:
                                ${formatDate(display.last_sync_at)}
                            </div>

                            <div>
                                <i class="fas fa-code-branch mr-2"></i>
                                Agent:
                                ${escapeHtml(display.agent_version || '-')}
                            </div>

                        </div>

                    </div>
                </div>
            `;

        }).join('');
    }


    async function changeActiveGroup(displayId) {

        const select = document.getElementById(`group-select-${displayId}`);
        const button = document.querySelector(
            `.change-group-btn[data-display-id="${displayId}"]`
        );

        if (!select || !button) return;

        const groupId = Number(select.value);

        if (!groupId) {
            alert('Silakan pilih Group terlebih dahulu.');
            return;
        }

        const originalText = button.innerHTML;

        button.disabled = true;
        button.innerHTML = 'Menyimpan...';

        try {
            const response = await fetch(
                `${changeGroupUrl}/${displayId}/active-group`,
                {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        group_id: groupId
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Gagal mengubah Group.'
                );
            }

            alert(result.message || 'Group aktif berhasil diperbarui.');

            await loadMonitoring();

        } catch (error) {
            alert(error.message);

        } finally {
            button.disabled = false;
            button.innerHTML = originalText;
        }
    }


    async function loadMonitoring() {

        const refreshButton = document.getElementById('refresh-monitoring');

        refreshButton.disabled = true;

        try {

            const response = await fetch(statusUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const result = await response.json();

            if (!result.success) {
                throw new Error('Respons server tidak valid.');
            }

            document.getElementById('total-display').textContent =
                result.summary.total;

            document.getElementById('online-display').textContent =
                result.summary.online;

            document.getElementById('offline-display').textContent =
                result.summary.offline;

            document.getElementById('disabled-display').textContent =
                result.summary.disabled;

            renderDisplays(
    		result.displays || [],
    		result.available_groups || []
		);

            document.getElementById('last-updated').textContent =
                formatDate(result.server_time);

            errorBox.style.display = 'none';

        } catch (error) {

            errorBox.style.display = 'block';
            errorMessage.textContent = error.message;

        } finally {

            refreshButton.disabled = false;

        }
    }

        document.getElementById('refresh-monitoring')
            .addEventListener('click', loadMonitoring);

        manageGroupsForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            if (!editingDisplayId) return;

            const selectedGroupIds = Array.from(
                manageGroupsForm.querySelectorAll(
                    '.manage-group-checkbox:checked'
                )
            ).map(input => Number(input.value));

            if (selectedGroupIds.length === 0) {
                manageGroupsError.textContent =
                    'Pilih minimal satu Group untuk Display ini.';
                manageGroupsError.style.display = 'block';
                return;
            }

            saveGroupsButton.disabled = true;
            saveGroupsButton.innerHTML = 'Menyimpan...';
            manageGroupsError.style.display = 'none';

            try {
                const response = await fetch(
                    `${updateGroupsUrl}/${editingDisplayId}/groups`,
                    {
                        method: 'PUT',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            group_ids: selectedGroupIds
                        })
                    }
                );

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || 'Gagal memperbarui penugasan Group.'
                    );
                }

                $('#manageDisplayGroupsModal').modal('hide');

                alert(result.message || 'Penugasan Group berhasil diperbarui.');

                await loadMonitoring();

            } catch (error) {
                manageGroupsError.textContent =
                    error.message || 'Terjadi kesalahan saat menyimpan Group.';
                manageGroupsError.style.display = 'block';

            } finally {
                saveGroupsButton.disabled = false;
                saveGroupsButton.innerHTML =
                    '<i class="fas fa-save mr-1"></i> Simpan Perubahan';
            }
        });

        displayList.addEventListener('click', async function (event) {

            const editButton = event.target.closest('.edit-display-btn');
            if (editButton) {
                const displayId = Number(editButton.dataset.displayId);
                const display = currentDisplays.find(item => Number(item.id) === displayId);
                if (!display) return;

                const newName = prompt('Masukkan nama Display:', display.display_name);
                if (newName === null) return;
                if (!newName.trim()) {
                    alert('Nama Display tidak boleh kosong.');
                    return;
                }

                try {
                    const response = await fetch(`${changeGroupUrl}/${displayId}`, {
                        method: 'PUT',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({display_name: newName.trim()})
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Gagal mengubah nama Display.');
                    }
                    alert(result.message);
                    await loadMonitoring();
                } catch (error) {
                    alert(error.message || 'Terjadi kesalahan.');
                }
                return;
            }

            const deleteButton = event.target.closest('.delete-display-btn');
            if (deleteButton) {
                const displayId = Number(deleteButton.dataset.displayId);
                const displayName = deleteButton.dataset.displayName || 'Display ini';

                if (!confirm(
                    `Yakin ingin menghapus ${displayName}?\n\n` +
                    'Perangkat ini akan kehilangan akses ke API. Tindakan ini tidak dapat dibatalkan.'
                )) return;

                try {
                    const response = await fetch(`${changeGroupUrl}/${displayId}`, {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Gagal menghapus Display.');
                    }
                    alert(result.message);
                    await loadMonitoring();
                } catch (error) {
                    alert(error.message || 'Terjadi kesalahan.');
                }
                return;
            }

            const manageButton = event.target.closest('.manage-groups-btn');

            if (manageButton) {
                const displayId = Number(manageButton.dataset.displayId);

                if (displayId) {
                    openManageGroupsModal(displayId);
                }

                return;
            }

            const changeButton = event.target.closest('.change-group-btn');

            if (!changeButton) return;

            const displayId = Number(changeButton.dataset.displayId);

            if (!displayId) return;

            changeActiveGroup(displayId);
        });

        loadMonitoring();

        setInterval(loadMonitoring, 10000);

});
</script>

@endsection
