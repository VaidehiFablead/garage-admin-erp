<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\JobCard;
use Illuminate\Support\Facades\Storage;

class JobCardVehiclePhotoTest extends TestCase
{
    public function test_job_card_model_supports_vehicle_photos()
    {
        $jobCard = new JobCard();
        $this->assertContains('vehicle_photos', $jobCard->getFillable());
        $this->assertEquals('array', $jobCard->getCasts()['vehicle_photos'] ?? null);
    }

    public function test_vehicle_photos_partial_renders_upload_and_hidden_desktop_camera_controls()
    {
        $html = view('job-card.partials.vehicle_photos')->render();

        $this->assertStringContainsString('Upload Photo', $html);
        $this->assertStringContainsString('Capture from Camera', $html);
        $this->assertStringContainsString('id="btnCaptureVehiclePhoto"', $html);
        $this->assertStringContainsString('btn-submit d-none', $html);
        $this->assertStringContainsString('id="vehiclePhotoUploadInput"', $html);
        $this->assertStringContainsString('id="vehiclePhotoCameraInput"', $html);
        $this->assertStringContainsString('capture="environment"', $html);
        $this->assertStringContainsString('appendVehiclePhotosToFormData', $html);
    }

    public function test_pdf_vehicle_photos_renders_nothing_when_empty()
    {
        $jobCard = new JobCard(['vehicle_photos' => []]);
        $html = view('job-card.partials.pdf_vehicle_photos', compact('jobCard'))->render();

        $this->assertEquals('', trim($html));
    }

    public function test_pdf_vehicle_photos_renders_base64_when_photo_exists()
    {
        Storage::disk('public')->put('job-cards/vehicle-photos/test_unit_photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        try {
            $jobCard = new JobCard(['vehicle_photos' => ['job-cards/vehicle-photos/test_unit_photo.png']]);
            $html = view('job-card.partials.pdf_vehicle_photos', compact('jobCard'))->render();

            $this->assertStringContainsString('VEHICLE PHOTOS (1)', $html);
            $this->assertStringContainsString('data:image/png;base64,', $html);
        } finally {
            Storage::disk('public')->delete('job-cards/vehicle-photos/test_unit_photo.png');
        }
    }
}
