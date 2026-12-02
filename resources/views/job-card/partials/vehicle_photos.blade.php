@php
    $vpUser = auth()->user();
    $vpBranchId = session('selectedSubAdminId') ?? ($vpUser?->branch_id ?? ($vpUser?->id ?? 1));
    $vpSetting = $setting ?? (\App\Models\Setting::where('branch_id', $vpBranchId)->first() ?? \App\Models\Setting::first());
    $showVehiclePhoto = $vpSetting ? (bool) ($vpSetting->show_vehicle_photo ?? true) : true;

    $existingVehiclePhotos = [];
    if ($showVehiclePhoto && isset($jobCard) && !empty($jobCard->vehicle_photos)) {
        $existingVehiclePhotos = is_array($jobCard->vehicle_photos)
            ? $jobCard->vehicle_photos
            : (json_decode($jobCard->vehicle_photos, true) ?: []);
    }
@endphp

@if ($showVehiclePhoto)
<div class="card border mt-3 mb-2 shadow-none" id="vehiclePhotoSection">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-camera me-1 text-primary"></i> Vehicle Photos
                </h6>
                <small class="text-muted">Upload from device or capture from camera (Max 10 photos)</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnUploadVehiclePhoto">
                    <i class="fas fa-upload me-1"></i> Upload Photo
                </button>
                <button type="button" class="btn btn-sm btn-submit d-none" id="btnCaptureVehiclePhoto">
                    <i class="fas fa-camera me-1"></i> Capture from Camera
                </button>
            </div>
        </div>

        {{-- Hidden File Inputs --}}
        <input type="file" id="vehiclePhotoUploadInput" accept="image/*" multiple class="d-none">
        <input type="file" id="vehiclePhotoCameraInput" accept="image/*" capture="environment" class="d-none">

        {{-- Container for removed existing photos (Edit mode) --}}
        <div id="removedVehiclePhotosContainer"></div>

        {{-- Preview Grid --}}
        <div id="vehiclePhotosPreview" class="d-flex flex-wrap gap-2 mt-2">
            @foreach ($existingVehiclePhotos as $photoPath)
                @php
                    $photoUrl = asset('storage/' . ltrim($photoPath, '/'));
                @endphp
                <div class="vehicle-photo-thumb position-relative border rounded overflow-hidden" data-existing-path="{{ $photoPath }}" style="width: 92px; height: 92px; background: #f8fafc;">
                    <img src="{{ $photoUrl }}" alt="Vehicle Photo" class="w-100 h-100 js-preview-photo-zoom" style="object-fit: cover; cursor: pointer;">
                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 js-remove-existing-photo"
                        title="Remove Photo"
                        style="width: 22px; height: 22px; line-height: 20px; border-radius: 0 0 0 6px; font-size: 12px;">
                        &times;
                    </button>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Desktop Webcam Capture Modal --}}
<div class="modal fade" id="vehicleCameraModal" tabindex="-1" aria-labelledby="vehicleCameraModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="vehicleCameraModalLabel">
                    <i class="fas fa-camera me-1 text-primary"></i> Capture Vehicle Photo
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="bg-dark rounded overflow-hidden position-relative" style="min-height: 240px;">
                    <video id="vehicleCameraVideo" autoplay playsinline class="w-100 rounded" style="max-height: 360px; object-fit: cover;"></video>
                    <canvas id="vehicleCameraCanvas" class="d-none"></canvas>
                </div>
                <div id="vehicleCameraError" class="text-danger small mt-2 d-none"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnSwitchVehicleCamera">
                    <i class="fas fa-sync-alt me-1"></i> Switch Camera
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-cancel" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-sm btn-submit" id="btnSnapVehiclePhoto">
                        <i class="fas fa-camera me-1"></i> Take Photo
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Photo Zoom Modal --}}
<div class="modal fade" id="vehiclePhotoZoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-transparent border-0 shadow-none">
            <div class="modal-body text-center p-0 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2 bg-dark p-2 rounded-circle" data-bs-dismiss="modal" aria-label="Close"></button>
                <img id="vehiclePhotoZoomImg" src="" alt="Vehicle Photo" class="img-fluid rounded shadow-lg" style="max-height: 85vh;">
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__vehiclePhotoModuleInitialized) return;
        window.__vehiclePhotoModuleInitialized = true;

        const selectedFiles = [];
        let cameraStream = null;
        let currentFacingMode = 'environment';

        const uploadBtn = document.getElementById('btnUploadVehiclePhoto');
        const captureBtn = document.getElementById('btnCaptureVehiclePhoto');
        const uploadInput = document.getElementById('vehiclePhotoUploadInput');
        const cameraInput = document.getElementById('vehiclePhotoCameraInput');
        const previewGrid = document.getElementById('vehiclePhotosPreview');
        const removedContainer = document.getElementById('removedVehiclePhotosContainer');

        const cameraModalEl = document.getElementById('vehicleCameraModal');
        const videoEl = document.getElementById('vehicleCameraVideo');
        const canvasEl = document.getElementById('vehicleCameraCanvas');
        const snapBtn = document.getElementById('btnSnapVehiclePhoto');
        const switchBtn = document.getElementById('btnSwitchVehicleCamera');
        const cameraErrorEl = document.getElementById('vehicleCameraError');

        const zoomModalEl = document.getElementById('vehiclePhotoZoomModal');
        const zoomImgEl = document.getElementById('vehiclePhotoZoomImg');

        function isMobileOrTablet() {
            const uaMatch = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            const coarsePointer = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
            return uaMatch || coarsePointer;
        }

        // Only show "Capture from Camera" on phone/tablet; keep hidden on desktop
        if (captureBtn && isMobileOrTablet()) {
            captureBtn.classList.remove('d-none');
        }

        function totalPhotoCount() {
            return previewGrid.querySelectorAll('.vehicle-photo-thumb').length;
        }

        function addFiles(files) {
            if (!files || !files.length) return;
            for (const file of files) {
                if (!file.type || !file.type.startsWith('image/')) continue;
                if (totalPhotoCount() >= 10) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'warning', title: 'Limit Reached', text: 'You can attach up to 10 vehicle photos.' });
                    } else {
                        alert('You can attach up to 10 vehicle photos.');
                    }
                    break;
                }
                const fileIndex = selectedFiles.length;
                selectedFiles.push(file);
                renderNewThumb(file, fileIndex);
            }
        }

        function renderNewThumb(file, fileIndex) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const wrapper = document.createElement('div');
                wrapper.className = 'vehicle-photo-thumb position-relative border rounded overflow-hidden';
                wrapper.dataset.newIndex = String(fileIndex);
                wrapper.style.cssText = 'width: 92px; height: 92px; background: #f8fafc;';

                const img = document.createElement('img');
                img.src = e.target.result;
                img.alt = file.name || 'Vehicle Photo';
                img.className = 'w-100 h-100 js-preview-photo-zoom';
                img.style.cssText = 'object-fit: cover; cursor: pointer;';

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn btn-danger btn-sm position-absolute top-0 end-0 p-0';
                removeBtn.title = 'Remove Photo';
                removeBtn.innerHTML = '&times;';
                removeBtn.style.cssText = 'width: 22px; height: 22px; line-height: 20px; border-radius: 0 0 0 6px; font-size: 12px;';
                removeBtn.addEventListener('click', function () {
                    selectedFiles[fileIndex] = null;
                    wrapper.remove();
                });

                wrapper.appendChild(img);
                wrapper.appendChild(removeBtn);
                previewGrid.appendChild(wrapper);
            };
            reader.readAsDataURL(file);
        }

        // Upload from device (Desktop / Phone / Tablet)
        uploadBtn?.addEventListener('click', function () {
            uploadInput.value = '';
            uploadInput.click();
        });

        uploadInput?.addEventListener('change', function () {
            addFiles(this.files);
        });

        // Mobile/Tablet native camera capture
        cameraInput?.addEventListener('change', function () {
            addFiles(this.files);
        });

        function stopCameraStream() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(t => t.stop());
                cameraStream = null;
            }
            if (videoEl) {
                videoEl.srcObject = null;
            }
        }

        async function startCameraStream(facingMode) {
            stopCameraStream();
            cameraErrorEl.classList.add('d-none');
            cameraErrorEl.textContent = '';

            try {
                cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: facingMode } },
                    audio: false
                });
                videoEl.srcObject = cameraStream;
            } catch (err) {
                cameraErrorEl.textContent = 'Camera access unavailable or denied. You can use "Upload Photo" instead.';
                cameraErrorEl.classList.remove('d-none');
            }
        }

        // Capture button click
        captureBtn?.addEventListener('click', function () {
            // On phone/tablet, use native camera directly via input[capture="environment"]
            if (isMobileOrTablet()) {
                cameraInput.value = '';
                cameraInput.click();
                return;
            }

            // On desktop, open webcam modal if supported; otherwise fallback to native input
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.bootstrap) {
                const modal = bootstrap.Modal.getOrCreateInstance(cameraModalEl);
                modal.show();
                startCameraStream(currentFacingMode);
            } else {
                cameraInput.value = '';
                cameraInput.click();
            }
        });

        switchBtn?.addEventListener('click', function () {
            currentFacingMode = currentFacingMode === 'environment' ? 'user' : 'environment';
            startCameraStream(currentFacingMode);
        });

        snapBtn?.addEventListener('click', function () {
            if (!cameraStream || !videoEl.videoWidth) return;
            canvasEl.width = videoEl.videoWidth;
            canvasEl.height = videoEl.videoHeight;
            const ctx = canvasEl.getContext('2d');
            ctx.drawImage(videoEl, 0, 0, canvasEl.width, canvasEl.height);

            canvasEl.toBlob(function (blob) {
                if (!blob) return;
                const fileName = 'vehicle_cam_' + Date.now() + '.jpg';
                const file = new File([blob], fileName, { type: 'image/jpeg' });
                addFiles([file]);

                const modal = bootstrap.Modal.getInstance(cameraModalEl);
                if (modal) modal.hide();
            }, 'image/jpeg', 0.9);
        });

        cameraModalEl?.addEventListener('hidden.bs.modal', function () {
            stopCameraStream();
        });

        // Remove existing photo (edit mode)
        previewGrid?.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.js-remove-existing-photo');
            if (removeBtn) {
                const thumb = removeBtn.closest('.vehicle-photo-thumb');
                const path = thumb?.dataset.existingPath;
                if (path && removedContainer) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'removed_vehicle_photos[]';
                    hidden.value = path;
                    removedContainer.appendChild(hidden);
                }
                thumb?.remove();
                return;
            }

            const img = e.target.closest('.js-preview-photo-zoom');
            if (img && zoomImgEl && zoomModalEl && window.bootstrap) {
                zoomImgEl.src = img.src;
                bootstrap.Modal.getOrCreateInstance(zoomModalEl).show();
            }
        });

        // Helper called before submitting FormData
        window.appendVehiclePhotosToFormData = function (formData) {
            for (const file of selectedFiles) {
                if (file) {
                    formData.append('vehicle_photos[]', file);
                }
            }
        };
    })();
</script>
@endif
