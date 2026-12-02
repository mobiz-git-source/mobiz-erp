<?php
namespace App\Admin\Helper;

use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

Trait File
{   



public function file($file, $path): string
{
    try {
        if ($file && $file->isValid()) {

            // Numeric filename: timestamp + random number
            $imageName = time() . rand(1000, 9999) . '.' . strtolower($file->getClientOriginalExtension());

            $destinationPath = public_path($path);
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

            if (in_array($extension, $allowedImageExtensions)) {
                $img = Image::make($file->getRealPath());

                if ($img->width() > 1200) {
                    $img->resize(1200, null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }

                $img->save($destinationPath . '/' . $imageName, 80);
            } else {
                $file->move($destinationPath, $imageName);
            }

            return $imageName;
        }

        return 'default.jpg';
    } catch (\Exception $e) {
        \Log::error('File upload error: ' . $e->getMessage());
        return 'default.jpg';
    }
}
   
}