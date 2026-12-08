<?php

namespace App\Http\Requests;

use App\Enums\ProductPhotoInquiryType;
use App\Services\CloudinaryProductImages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreProductPhotoInquiryRequest extends FormRequest
{
    public function __construct(private readonly CloudinaryProductImages $images) {}

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'type' => ['required', Rule::enum(ProductPhotoInquiryType::class)],
            'order_reference' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:1000'],
            'image_token' => ['required', 'string', 'max:100'],
            'image_version' => ['required', 'integer', 'min:1'],
            'image_signature' => ['required', 'string', 'size:40'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                try {
                    $publicId = $this->images->verifyProductInquiryUpload(
                        (string) $this->input('image_token'),
                        (int) $this->input('image_version'),
                        (string) $this->input('image_signature'),
                    );
                } catch (ValidationException $exception) {
                    foreach ($exception->errors() as $field => $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add($field, $message);
                        }
                    }

                    return;
                }

                $this->attributes->set('product_photo_image_public_id', $publicId);
            },
        ];
    }
}
