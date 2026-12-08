<?php

namespace Tests\Feature;

use App\Enums\ProductPhotoInquiryType;
use App\Models\ProductPhotoInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\UsesCloudinary;
use Tests\TestCase;

class ProductPhotoInquiryTest extends TestCase
{
    use RefreshDatabase;
    use UsesCloudinary;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureCloudinary();
    }

    public function test_anyone_can_request_a_signature_for_a_product_photo_upload(): void
    {
        $this->postJson(route('product-photo-inquiries.signature'))
            ->assertCreated()
            ->assertJsonStructure(['token', 'url', 'publicId', 'apiKey', 'timestamp', 'signature']);
    }

    public function test_guest_can_send_a_product_photo_stored_in_cloudinary(): void
    {
        Storage::fake('public');

        $response = $this->post(route('product-photo-inquiries.store'), $this->inquiryPayload(
            'Ada Obi',
            'ada@example.com',
            ProductPhotoInquiryType::DamagedProduct->value,
            'ORD-123456',
            'The handle arrived broken.',
        ));

        $response->assertCreated();

        $inquiry = ProductPhotoInquiry::query()->firstOrFail();

        $this->assertDatabaseHas('product_photo_inquiries', [
            'id' => $inquiry->getKey(),
            'user_id' => null,
            'customer_name' => 'Ada Obi',
            'customer_email' => 'ada@example.com',
            'order_reference' => 'ORD-123456',
            'type' => ProductPhotoInquiryType::DamagedProduct->value,
            'message' => 'The handle arrived broken.',
            'image_path' => $inquiry->image_path,
        ]);
        $this->assertStringStartsWith('cloudinary/product-inquiries/', $inquiry->image_path);
        $this->assertStringContainsString('res.cloudinary.com/test-cloud/image/upload/f_auto,q_auto,c_limit,w_1200/cloudinary/product-inquiries/', $inquiry->imageUrl());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_signed_in_customer_is_linked_to_the_inquiry(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('product-photo-inquiries.store'), $this->inquiryPayload(
                $customer->name,
                $customer->email,
                ProductPhotoInquiryType::ProductRequest->value,
                null,
                'Please tell me when this is available again.',
            ))
            ->assertCreated();

        $this->assertDatabaseHas('product_photo_inquiries', [
            'user_id' => $customer->getKey(),
            'customer_email' => $customer->email,
            'type' => ProductPhotoInquiryType::ProductRequest->value,
        ]);
    }

    public function test_a_cloudinary_photo_upload_is_required(): void
    {
        $this->post(route('product-photo-inquiries.store'), [
            'customer_name' => 'Ada Obi',
            'customer_email' => 'ada@example.com',
            'type' => ProductPhotoInquiryType::DamagedProduct->value,
        ])->assertSessionHasErrors('image_token');
    }

    public function test_a_tampered_cloudinary_photo_signature_is_rejected(): void
    {
        $image = $this->cloudinaryInquiryImagePayload();
        $image['image_signature'] = str_repeat('0', 40);

        $this->post(route('product-photo-inquiries.store'), [
            ...$this->inquiryPayload(
                'Ada Obi',
                'ada@example.com',
                ProductPhotoInquiryType::DamagedProduct->value,
                null,
                null,
            ),
            ...$image,
        ])->assertSessionHasErrors('image_signature');

        $this->assertDatabaseCount('product_photo_inquiries', 0);
    }

    public function test_legacy_local_product_photos_still_resolve_from_the_disk(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('product-inquiries/broken.jpg', 'image-bytes');

        $inquiry = ProductPhotoInquiry::factory()->create([
            'image_path' => 'product-inquiries/broken.jpg',
        ]);

        $this->assertStringContainsString('product-inquiries/broken.jpg', $inquiry->imageUrl());
    }

    public function test_storefront_exposes_the_camera_upload_control(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-photo-inquiry-open', false)
            ->assertSee('data-photo-inquiry-modal', false)
            ->assertSee('data-cloudinary-signature-url="'.route('product-photo-inquiries.signature').'"', false)
            ->assertSeeText('Send a product photo');
    }

    private function inquiryPayload(
        string $name,
        string $email,
        string $type,
        ?string $orderReference,
        ?string $message,
    ): array {
        return [
            'customer_name' => $name,
            'customer_email' => $email,
            'type' => $type,
            'order_reference' => $orderReference,
            'message' => $message,
            ...$this->cloudinaryInquiryImagePayload(),
        ];
    }
}
