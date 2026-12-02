@php
    $vpSetting = $setting ?? (isset($jobCard) && !empty($jobCard->branch_id) ? \App\Models\Setting::where('branch_id', $jobCard->branch_id)->first() : null) ?? \App\Models\Setting::first();
    $showVehiclePhoto = $vpSetting ? (bool) ($vpSetting->show_vehicle_photo ?? true) : true;

    $rawVehiclePhotos = $showVehiclePhoto
        ? (is_array($jobCard->vehicle_photos ?? null)
            ? $jobCard->vehicle_photos
            : (json_decode($jobCard->vehicle_photos ?? '[]', true) ?: []))
        : [];

    $resolvedVehiclePhotos = [];
    foreach ($rawVehiclePhotos as $photoPath) {
        if (!is_string($photoPath) || trim($photoPath) === '') {
            continue;
        }
        $rel = ltrim($photoPath, '/');
        $candidates = [
            storage_path('app/public/' . $rel),
            public_path('storage/' . $rel),
        ];
        foreach ($candidates as $fullPath) {
            if ($fullPath && file_exists($fullPath) && is_file($fullPath)) {
                $mime = @mime_content_type($fullPath) ?: 'image/jpeg';
                if (str_contains($mime, 'webp') && function_exists('imagecreatefromwebp')) {
                    $img = @imagecreatefromwebp($fullPath);
                    if ($img) {
                        ob_start();
                        imagepng($img);
                        $pngData = ob_get_clean();
                        imagedestroy($img);
                        if ($pngData) {
                            $resolvedVehiclePhotos[] = 'data:image/png;base64,' . base64_encode($pngData);
                            break;
                        }
                    }
                }
                $bytes = @file_get_contents($fullPath);
                if ($bytes !== false) {
                    $resolvedVehiclePhotos[] = 'data:' . $mime . ';base64,' . base64_encode($bytes);
                    break;
                }
            }
        }
    }
@endphp

@if (!empty($resolvedVehiclePhotos))
    <table style="width: 100%; border-collapse: collapse; margin-top: 8px; border: 1px solid #cbd5e1;">
        <tr>
            <td colspan="4" style="background: #f1f5f9; padding: 5px 8px; font-weight: bold; font-size: 10px; text-transform: uppercase; color: #0f172a; border-bottom: 1px solid #cbd5e1;">
                VEHICLE PHOTOS ({{ count($resolvedVehiclePhotos) }})
            </td>
        </tr>
        @foreach (array_chunk($resolvedVehiclePhotos, 4) as $photoRow)
            <tr>
                @foreach ($photoRow as $imgSrc)
                    <td style="width: 25%; padding: 6px; text-align: center; vertical-align: middle; border: 1px solid #e2e8f0;">
                        <img src="{{ $imgSrc }}" alt="Vehicle Photo" style="max-width: 100%; max-height: 110px; width: auto; height: auto; border: 1px solid #cbd5e1;">
                    </td>
                @endforeach
                @for ($i = count($photoRow); $i < 4; $i++)
                    <td style="width: 25%; padding: 6px; border: 1px solid #e2e8f0;"></td>
                @endfor
            </tr>
        @endforeach
    </table>
@endif
