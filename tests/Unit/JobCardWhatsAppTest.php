<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\PersonalWhatsAppService;
use App\Services\WhatsAppService;

class JobCardWhatsAppTest extends TestCase
{
    public function test_invoice_public_url_generation()
    {
        $fileName = 'jobcard_15_20261130_120000.pdf';
        $url = PersonalWhatsAppService::invoicePublicUrl($fileName);

        $this->assertNotEmpty($url);
        $this->assertStringContainsString('wa-invoice', $url);
        $this->assertStringContainsString($fileName, $url);
    }

    public function test_invoice_pdf_bytes_direct_bytes_support()
    {
        $fakeBytes = '%PDF-1.4 test bytes stream';
        $meta = [
            'file_name' => 'jobcard_15_test.pdf',
            'pdf_bytes' => $fakeBytes,
        ];

        $bytes = PersonalWhatsAppService::invoicePdfBytes($meta);
        $this->assertEquals($fakeBytes, $bytes);
    }

    public function test_send_document_message_method_exists()
    {
        $this->assertTrue(method_exists(WhatsAppService::class, 'sendDocumentMessage'));
    }
}
