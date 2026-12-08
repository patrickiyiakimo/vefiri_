<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductPhotoInquiryRequest;
use App\Models\ProductPhotoInquiry;
use App\Services\CloudinaryProductImages;
use Illuminate\Http\JsonResponse;
use Throwable;

class ProductPhotoInquiryController extends Controller
{
    public function __construct(private readonly CloudinaryProductImages $images) {}

    public function signature(): JsonResponse
    {
        if (! $this->images->isConfigured()) {
            return response()->json([
                'message' => 'Photo uploads are not configured. Please contact support.',
            ], 503);
        }

        return response()->json($this->images->signProductInquiryUpload(), JsonResponse::HTTP_CREATED);
    }

    public function store(StoreProductPhotoInquiryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $imagePath = (string) $request->attributes->get('product_photo_image_public_id');

        try {
            ProductPhotoInquiry::query()->create([
                'user_id' => $request->user()?->getKey(),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'order_reference' => $data['order_reference'] ?? null,
                'type' => $data['type'],
                'message' => $data['message'] ?? null,
                'image_path' => $imagePath,
            ]);
        } catch (Throwable $exception) {
            $this->images->delete($imagePath);

            throw $exception;
        }

        return response()->json([
            'message' => 'Photo sent. Our team will review it and get back to you.',
        ], JsonResponse::HTTP_CREATED);
    }
}
