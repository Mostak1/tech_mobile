<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\StoreBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Intervention\Image\Facades\Image;

class BannersApiController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', StoreBanner::class);
        StoreBanner::ensureCmsColumns();

        $per = (int) $request->query('per_page', 10);
        $sort = $request->query('sort', 'sort_order');
        $dir = $request->query('dir', 'asc');
        $allowedSorts = ['id', 'title', 'position', 'sort_order', 'active', 'updated_at'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'sort_order';
        }
        $dir = strtolower((string) $dir) === 'desc' ? 'desc' : 'asc';

        $q = StoreBanner::query()->orderBy($sort, $dir)->orderBy('id', 'desc')->paginate($per);

        $rows = collect($q->items())->map(function (StoreBanner $b) {
            return [
                'id' => $b->id,
                'title' => $b->title,
                'subtitle' => $b->subtitle,
                'badge' => $b->badge,
                'position' => $b->position,
                'sort_order' => (int) ($b->sort_order ?? 0),
                'link' => $b->link,
                'active' => $b->active,
                'updated_at' => $b->updated_at?->toDateTimeString(),
                'image' => $b->image,
                'image_url' => $b->image ? asset($b->image) : asset('images/brands/no-image.png'),
            ];
        });

        return response()->json([
            'data' => $rows,
            'meta' => ['total' => $q->total()],
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', StoreBanner::class);
        StoreBanner::ensureCmsColumns();

        $request->merge(['active' => $request->boolean('active')]);

        $data = $request->validate([
            'title' => 'nullable|string|max:190',
            'subtitle' => 'nullable|string|max:255',
            'badge' => 'nullable|string|max:80',
            'position' => 'nullable|string|max:60',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'link' => 'nullable|string|max:500',
            'active' => 'boolean',
            // Laravel 12: image rule excludes SVG by default; use file + mimes
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif|max:4096',
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($request->hasFile('image')) {
            $image = $request->file('image');

            // Generate unique name
            $filename = rand(11111111, 99999999).$image->getClientOriginalName();

            // Create folder if it doesn’t exist
            $path = public_path('images/banners');
            if (! file_exists($path)) {
                mkdir($path, 0755, true);
            }

            // Resize / process with Intervention
            $image_resize = Image::make($image->getRealPath());
            $image_resize->save($path.'/'.$filename);

        } else {
            $filename = 'no-image.png'; // <-- put this file manually into public/images/brands
        }

        $data['image'] = 'images/banners/'.$filename;

        $banner = StoreBanner::create($data);

        return response()->json(array_merge($banner->toArray(), [
            'image_url' => asset($data['image']),
        ]), 201);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'view', StoreBanner::class);
        StoreBanner::ensureCmsColumns();
        $b = StoreBanner::findOrFail($id);
        $arr = $b->toArray();
        $arr['image_url'] = $b->image ? asset($b->image) : asset('images/brands/no-image.png');

        return response()->json($arr);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'view', StoreBanner::class);
        StoreBanner::ensureCmsColumns();
        $b = StoreBanner::findOrFail($id);

        // Normalize boolean to satisfy validator
        $request->merge(['active' => $request->boolean('active')]);

        $data = $request->validate([
            'title' => 'nullable|string|max:190',
            'subtitle' => 'nullable|string|max:255',
            'badge' => 'nullable|string|max:80',
            'position' => 'nullable|string|max:60',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'link' => 'nullable|string|max:500',
            'active' => 'boolean',
            // Laravel 12: image rule excludes SVG by default; use file + mimes
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif|max:4096',
        ]);

        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        }

        // If a new image is uploaded, delete the old one (simple unlink pattern) and save the new one.
        if ($request->hasFile('image')) {
            // delete old
            if (! empty($b->image) && $b->image !== 'no-image.png') {
                // if DB ever stored a path, basename() keeps it safe
                $oldName = basename($b->image);
                $pathIMG = public_path().'/images/banners/'.$oldName;
                if (file_exists($pathIMG)) {
                    @unlink($pathIMG);
                }
            }

            // save new
            $image = $request->file('image');
            $filename = rand(11111111, 99999999).$image->getClientOriginalName();
            $path = public_path('images/banners');
            if (! file_exists($path)) {
                mkdir($path, 0755, true);
            }

            $img = Image::make($image->getRealPath());
            $img->save($path.'/'.$filename);

            // store only the filename in DB
            $data['image'] = 'images/banners/'.$filename;
        }

        $b->fill($data)->save();

        // respond with a ready-to-use URL
        $arr = $b->toArray();
        $arr['image_url'] = $b->image
            ? asset('images/banners/'.basename($b->image))
            : asset('images/banners/no-image.png');

        return response()->json($arr);
    }

    public function destroy(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'view', StoreBanner::class);
        $b = StoreBanner::findOrFail($id);

        if (! empty($b->image)) {
            $filename = basename($b->image); // in case a path was stored
            if ($filename !== 'no-image.png') {
                $pathIMG = public_path('/images/banners/'.$filename);
                if (file_exists($pathIMG)) {
                    @unlink($pathIMG);
                }
            }
        }

        $b->delete();

        return response()->json(['ok' => true]);
    }
}
