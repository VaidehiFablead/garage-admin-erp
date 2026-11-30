<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\JobCard;

class JobCardVehiclePhotoTest extends TestCase
{
    public function test_job_card_model_supports_vehicle_photos()
    {
        $jobCard = new JobCard();
        $this->assertContains('vehicle_photos', $jobCard->getFillable());
        $this->assertEquals('array', $jobCard->getCasts()['vehicle_photos'] ?? null);
    }

    public function test_vehicle_photos_partial_renders_upload_and_camera_controls()
    {
        $html = view('job-card.partials.vehicle_photos')->render();

        $this->assertStringContainsString('Upload Photo', $html);
        $this->assertStringContainsString('Capture from Camera', $html);
        $this->assertStringContainsString('id="vehiclePhotoUploadInput"', $html);
        $this->assertStringContainsString('id="vehiclePhotoCameraInput"', $html);
        $this->assertStringContainsString('capture="environment"', $html);
        $this->assertStringContainsString('appendVehiclePhotosToFormData', $html);
    }
}
