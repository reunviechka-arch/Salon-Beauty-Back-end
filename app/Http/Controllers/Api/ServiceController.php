<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::query();

        $user = $request->user('sanctum'); // null បើជាអ្នកមើលមិនទាន់ login
        $isAdmin = $user && $user->role === 'admin';

        if ($isAdmin && $request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        } elseif (! $isAdmin) {
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $query->where('service_name', 'ilike', '%' . $request->search . '%');
        }

        $perPage = (int) $request->input('per_page', 15);

        if ($isAdmin) {
            $query->orderBy('service_id', 'desc');
        } else {
            $query->orderBy('service_id');
        }

        $paginated = $query->paginate($perPage);

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function show(Request $request, $id)
    {
        $service = Service::find($id);

        $user = $request->user('sanctum');
        $isAdmin = $user && $user->role === 'admin';

        if (! $service || (! $service->is_active && ! $isAdmin)) {
            return response()->json(['message' => 'Service not found.'], 404);
        }

        return response()->json(['data' => $service, 'message' => 'OK']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_name' => 'required|string|max:100|unique:services,service_name',
            'description' => 'nullable|string',
            'duration' => 'required|integer|min:5|max:480',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'image_url' => 'nullable|url|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $uploaded = $this->uploadToCloudinary($request->file('image'));
            $validated['image_url'] = $uploaded['secure_url'];
            $validated['image_public_id'] = $uploaded['public_id'];
        }

        unset($validated['image']);

        $service = Service::create($validated);

        return response()->json([
            'data' => $service,
            'message' => 'Service created',
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $service = Service::find($id);
        if (! $service) {
            return response()->json(['message' => 'Service not found.'], 404);
        }

        $validated = $request->validate([
            'service_name' => 'required|string|max:100|unique:services,service_name,' . $service->service_id . ',service_id',
            'description' => 'nullable|string',
            'duration' => 'required|integer|min:5|max:480',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'image_url' => 'nullable|url|max:2048',
        ]);

        if ($request->hasFile('image')) {
            if (! empty($service->image_public_id)) {
                $this->deleteFromCloudinary($service->image_public_id);
            }

            $uploaded = $this->uploadToCloudinary($request->file('image'));
            $validated['image_url'] = $uploaded['secure_url'];
            $validated['image_public_id'] = $uploaded['public_id'];
        }

        unset($validated['image']);

        $service->update($validated);

        return response()->json([
            'data' => $service,
            'message' => 'Service updated',
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $service = Service::find($id);
        if (! $service) {
            return response()->json(['message' => 'Service not found.'], 404);
        }

        // ប្រើ ?force_delete=1 បើចង់លុប record និងរូបចេញពី Cloudinary ពិតប្រាកដ
        if ($request->boolean('force_delete')) {
            if (! empty($service->image_public_id)) {
                $this->deleteFromCloudinary($service->image_public_id);
            }

            $serviceId = $service->service_id;
            $service->delete();

            return response()->json([
                'data' => [
                    'service_id' => $serviceId,
                    'deleted' => true,
                ],
                'message' => 'Service permanently deleted',
            ]);
        }

        $service->update(['is_active' => false]);

        return response()->json([
            'data' => [
                'service_id' => $service->service_id,
                'is_active' => false,
            ],
            'message' => 'Service deactivated',
        ]);
    }

    private function cloudinaryClient(): Cloudinary
    {
        $cloudUrl = config('services.cloudinary.url') ?: env('CLOUDINARY_URL');

        if ($cloudUrl) {
            return new Cloudinary($cloudUrl);
        }

        return new Cloudinary([
            'cloud' => [
                'cloud_name' => config('services.cloudinary.cloud_name', env('CLOUDINARY_CLOUD_NAME')),
                'api_key' => config('services.cloudinary.api_key', env('CLOUDINARY_API_KEY')),
                'api_secret' => config('services.cloudinary.api_secret', env('CLOUDINARY_API_SECRET')),
            ],
            'url' => [
                'secure' => true,
            ],
        ]);
    }

    private function uploadToCloudinary($file): array
    {
        $result = $this->cloudinaryClient()
            ->uploadApi()
            ->upload($file->getRealPath(), [
                'folder' => 'belle_salon/services',
                'resource_type' => 'image',
            ]);

        return [
            'secure_url' => $result['secure_url'],
            'public_id' => $result['public_id'],
        ];
    }

    private function deleteFromCloudinary(string $publicId): void
    {
        $this->cloudinaryClient()
            ->uploadApi()
            ->destroy($publicId, [
                'resource_type' => 'image',
            ]);
    }
}