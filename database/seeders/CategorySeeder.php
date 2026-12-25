<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/** Reference categories (not demo content). Idempotent. */
class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'teacher' => ['📚', 'Teacher', 'शिक्षक', true],
        'maid' => ['🧹', 'Maid / Househelp', 'घरेलू सहायक', true],
        'doctor' => ['🩺', 'Doctor', 'डॉक्टर', true],
        'nurse' => ['💉', 'Nurse', 'नर्स', true],
        'hospital' => ['🏥', 'Hospital staff', 'अस्पताल स्टाफ', true],
        'school' => ['🏫', 'School', 'स्कूल', true],
        'college' => ['🎓', 'College', 'कॉलेज', true],
        'driver' => ['🚗', 'Driver', 'ड्राइवर', true],
        'security' => ['🛡️', 'Security guard', 'सुरक्षा गार्ड', true],
        'it' => ['💻', 'IT / Software', 'आईटी / सॉफ़्टवेयर', false],
        'sales' => ['🛍️', 'Sales', 'बिक्री', false],
        'construction' => ['🧱', 'Construction', 'निर्माण', false],
        'delivery' => ['📦', 'Delivery', 'डिलीवरी', true],
        'cook' => ['🍳', 'Cook', 'रसोइया', true],
        'electrician' => ['🔌', 'Electrician', 'इलेक्ट्रीशियन', true],
        'govt' => ['🏛️', 'Government', 'सरकारी', false],
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::CATEGORIES as $key => [$icon, $en, $hi, $nearby]) {
            Category::firstOrCreate(['key' => $key], [
                'name' => ['en' => $en, 'hi' => $hi],
                'icon' => $icon,
                'sort_order' => $order += 10,
                'is_nearby' => $nearby,
                'is_active' => true,
            ]);
        }
    }
}
