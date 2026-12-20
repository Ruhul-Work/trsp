<?php

use App\Models\Option;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use Illuminate\Support\Facades\Mail;
use App\Models\Coupon;
use Illuminate\Support\Facades\Session;
use App\Models\Counter;

if (!function_exists('get_option')) {

    function get_option($name)
    {
        if (!empty($name)) {
            $option = Option::where("name", "=", $name)->first();
            if ($option) {
                return $option->value;
            } else {
                return '';
            }
        } else {
            return '';
        }
    }
}

if (!function_exists('get_active_option')) {

    function get_active_option($name)
    {
        if (!empty($name)) {
            $option = Option::where("name", "=", $name)->where('is_locked', 0)->first();
            if ($option) {
                return $option->value;
            } else {
                return null;
            }
        } else {
            return null;
        }
    }
}

if (!function_exists('get_client_ip')) {

    /**
     * get_client_ip
     *
     * @return string
     */
    function get_client_ip()
    {
        $ipaddress = '';
        if (getenv('HTTP_CLIENT_IP'))
            $ipaddress = getenv('HTTP_CLIENT_IP');
        else if (getenv('HTTP_X_FORWARDED_FOR'))
            $ipaddress = getenv('HTTP_X_FORWARDED_FOR');
        else if (getenv('HTTP_X_FORWARDED'))
            $ipaddress = getenv('HTTP_X_FORWARDED');
        else if (getenv('HTTP_FORWARDED_FOR'))
            $ipaddress = getenv('HTTP_FORWARDED_FOR');
        else if (getenv('HTTP_FORWARDED'))
            $ipaddress = getenv('HTTP_FORWARDED');
        else if (getenv('REMOTE_ADDR'))
            $ipaddress = getenv('REMOTE_ADDR');
        else
            $ipaddress = 'UNKNOWN';

        return $ipaddress;
    }
}


if (!function_exists('image')) {
    function image($src, $cdn = false)
    {

        if (!File::exists(($src))) {

            // return asset('theme/common/no_image.jpg');
            return asset('theme/frontend/assets/img/default/book.png');
        }

        //work pending
        return asset($src);
    }
}


if (!function_exists('is_active')) {

    function is_active($mainString, $prefix)
    {
        // Extracting the prefix before the dot
        $prefixFromMainString = substr($mainString, 0, strpos($mainString, '.'));

        // Customizing the regular expression pattern
        $pattern = '/^' . preg_quote($prefix, '/') . '/';

        // Testing with preg_match
        return (bool) preg_match($pattern, $prefixFromMainString);
    }
}

if (!function_exists('can_view')) {
    function can_view($url)
    {

        $site_url = get_option('site_url')."/";
        $url = str_replace("www.", "", $url);
        //dd($site_url);
        $currentPath = str_replace($site_url, "", $url);
        $user_role = Auth::user()->user_role;
        //super
        if ($user_role == 1) {
            return true;
        }

        ///$role = Role::whereId($user_role)->first();
        $permission = explode(",", Auth::user()->user_permission);

        foreach ($permission as $single) {

            $slug = Permission::whereId($single)->first();
            if ($slug) {

                if (in_array($currentPath, explode(",", $slug->slug))) {
                    return true;
                }
            }
        }


        return false;
    }
}

if (!function_exists('resizeImage')) {

    function resizeImage($filePath, $height, $width, $format)
    {
        list($originalWidth, $originalHeight) = getimagesize($filePath);

        if ($height == 0 || $width == 0) {
            $height = $originalHeight;
            $width = $originalWidth;
        } else {
            // Calculate new dimensions
            $aspectRatio = $originalWidth / $originalHeight;
            if ($width / $height > $aspectRatio) {
                $width = $height * $aspectRatio;
            } else {
                $height = $width / $aspectRatio;
            }
        }


        // Create a new true color image with new dimensions
        $newImage = imagecreatetruecolor($width, $height);

        // Create image resource based on the format
        switch ($format) {
            case 'jpeg':
            case 'jpg':
                $imageResource = imagecreatefromjpeg($filePath);
                break;
            case 'png':
                $imageResource = imagecreatefrompng($filePath);
                break;
            case 'webp':
                $imageResource = imagecreatefromjpeg($filePath);
                break;
            default:
                throw new \Exception("Unsupported format: $format");
        }

        // Copy and resize old image into new image
        imagecopyresampled($newImage, $imageResource, 0, 0, 0, 0, $width, $height, $originalWidth, $originalHeight);

        // Save the new image
        switch ($format) {
            case 'jpeg':
            case 'jpg':
                imagejpeg($newImage, $filePath);
                break;
            case 'png':
                imagepng($newImage, $filePath);
                break;
            case 'webp':
                imagewebp($newImage, $filePath);
                break;
            default:
                throw new \Exception("Unsupported format: $format");
        }

        // Free up memory
        imagedestroy($newImage);
        imagedestroy($imageResource);
    }
}




/*if (!function_exists('uploadImage')) {
    function uploadImage($file, $directory, $watermarkPath = null, $quality = 60)
    {
        if ($file) {
            // Generate a unique filename using time and a random number
            $uniqueId = uniqid(); // Generates a unique ID based on the current time in microseconds
            $imageName = $uniqueId . '.webp'; // Fixed extension to webp
            $imagePath = "uploads/$directory/" . date("Y/m/d/");

            // 0755 permissions allow the owner full control over the directory,
            // while group members and others have read and execute permissions only.
            if (!file_exists($imagePath)) {
                mkdir($imagePath, 0755, true);
            }

            // Move the uploaded file to the designated directory
            $file->move($imagePath, $imageName);
            
            
            //dd($imagePath . $imageName);

            // Load the uploaded image
            $image = imagecreatefromstring(file_get_contents($imagePath . $imageName));
           // $image = imagecreatefromwebp($imagePath . $imageName);

            // If a watermark is provided, add it to the image
            if ($watermarkPath) {
                // Load the watermark image
                $watermark = imagecreatefrompng($watermarkPath);

                // Get dimensions of the watermark
                $watermarkWidth = imagesx($watermark);
                $watermarkHeight = imagesy($watermark);

                // Calculate position for the watermark (center of the image)
                $x = (imagesx($image) - $watermarkWidth) / 2;
                $y = (imagesy($image) - $watermarkHeight) / 2;

                // Merge the watermark onto the image
                imagecopy($image, $watermark, $x, $y, 0, 0, $watermarkWidth, $watermarkHeight);

                // Free memory for the watermark
                imagedestroy($watermark);
            }


            // Save the final image with the specified quality
            imagewebp($image, $imagePath . $imageName, $quality);

            // Free memory
            imagedestroy($image);

            return $imagePath . $imageName;
        }
        return null;
    }
}*/

if (!function_exists('uploadImage')) {
    function uploadImage($file, $directory, $watermarkPath = null, $quality = 60)
    {
        if ($file) {
            // Generate a unique filename using time and a random number
            $uniqueId = uniqid(); // Generates a unique ID based on the current time in microseconds
            $imageName = $uniqueId . '.webp'; // Fixed extension to webp
            $imagePath = "uploads/$directory/" . date("Y/m/d/");

            // 0755 permissions allow the owner full control over the directory,
            // while group members and others have read and execute permissions only.
            if (!file_exists($imagePath)) {
                mkdir($imagePath, 0755, true);
            }

            // Move the uploaded file to the designated directory
            $file->move($imagePath, $imageName);
            
            // Load the uploaded image with ImageMagick
            $originalFilePath = $imagePath . $imageName;
            $outputPath = $imagePath . $imageName; // Output path for the converted WebP image

            // Use ImageMagick to convert the image to WebP
            exec("convert $originalFilePath -quality $quality $outputPath"); 

            // If a watermark is provided, add it to the image
            if ($watermarkPath && file_exists($watermarkPath)) {
                // Load the watermark image
                $watermark = new Imagick($watermarkPath);
                $watermarkWidth = $watermark->getImageWidth();
                $watermarkHeight = $watermark->getImageHeight();

                // Create an Imagick object from the converted image
                $image = new Imagick($outputPath);

                // Calculate position for the watermark (center of the image)
                $x = ($image->getImageWidth() - $watermarkWidth) / 2;
                $y = ($image->getImageHeight() - $watermarkHeight) / 2;

                // Composite the watermark onto the image
                $image->compositeImage($watermark, Imagick::COMPOSITE_OVER, $x, $y);

                // Save the final image
                $image->writeImage($outputPath);

                // Clean up
                $image->destroy();
                $watermark->destroy();
            }

            return $outputPath; // Return the path of the saved WebP image
        }
        return null;
    }
}



/*if (!function_exists('uploadImages')) {
    function uploadImages($image, $format, $path, $height, $width)
    {
        if ($image) {
            // Create the directory path
            $directoryPath = $path . date("Y") . "/" . date("m") . "/" . date("d") . "/";
            if (!Storage::exists($directoryPath)) {
                Storage::makeDirectory($directoryPath);
            }

            // Generate the image name
            $imageName = uniqid() . time() . '.' . $format;
            $imagePath = $directoryPath . $imageName;

            // Move the uploaded image to the target directory
            $image->move($directoryPath, $imageName);
            // Resize the image
            resizeImage($imagePath, $height, $width, $format);

            return $imagePath;
        }

        return null;
    }
}*/

if (!function_exists('uploadImages')) {
    function uploadImages($image, $format, $path, $height = null, $width = null)
    {
        if ($image) {
            // Create the directory path
            $directoryPath = $path . date("Y") . "/" . date("m") . "/" . date("d") . "/";
            if (!Storage::exists($directoryPath)) {
                Storage::makeDirectory($directoryPath);
            }

            // Generate the image name
            $imageName = uniqid() . time() . '.' . $format;
            $imagePath = $directoryPath . $imageName;

            // Move the uploaded image to the target directory
            $image->move($directoryPath, $imageName);

            // Return the path to the uploaded image
            return $imagePath;
        }

        return null;
    }
}


if (!function_exists('UserID')) {

    function UserID()
    {
        return (Auth::check()) ? Auth::user()->id : 0;
    }
}

if (!function_exists('formatPrice')) {

    function formatPrice($price)
    {
        if (is_numeric($price)) {
            return '৳ ' . number_format($price, 2);
        } else {
            return '৳ 0.00'; // Return a default price if the input is invalid
        }
    }
}

if (!function_exists('generateOrderStatusBadge')) {
    function generateOrderStatusBadge($orderStatusId)
    {
        // Define status colors mapping
        $statusColors = [
            1 => ['label' => 'Pending', 'class' => 'bg-warning'],
            2 => ['label' => 'Confirmed', 'class' => 'bg-blue'],
            3 => ['label' => 'Packing', 'class' => 'bg-teal'],
            4 => ['label' => 'On the way', 'class' => 'bg-purple'],
            5 => ['label' => 'Cancelled', 'class' => 'bg-danger'],
            6 => ['label' => 'Return', 'class' => 'bg-pink'],
            7 => ['label' => 'Completed', 'class' => 'bg-success'],
            8 => ['label' => 'Hold', 'class' => 'bg-dark'],
        ];

        // Check if the status ID exists in the colors mapping
        if (isset($statusColors[$orderStatusId])) {

            $status = $statusColors[$orderStatusId];

            return '<span class="badge rounded-pill   ' . $status['class'] . '">' . $status['label'] . '</span>';
        }
        return '';
    }
}


if (!function_exists('numberToWords')) {
    function numberToWords($number)
    {
        $hyphen = '-';
        $conjunction = ' and ';
        $separator = ', ';
        $negative = 'negative ';
        $decimal = ' point ';
        $dictionary = [
            0 => 'zero',
            1 => 'one',
            2 => 'two',
            3 => 'three',
            4 => 'four',
            5 => 'five',
            6 => 'six',
            7 => 'seven',
            8 => 'eight',
            9 => 'nine',
            10 => 'ten',
            11 => 'eleven',
            12 => 'twelve',
            13 => 'thirteen',
            14 => 'fourteen',
            15 => 'fifteen',
            16 => 'sixteen',
            17 => 'seventeen',
            18 => 'eighteen',
            19 => 'nineteen',
            20 => 'twenty',
            30 => 'thirty',
            40 => 'forty',
            50 => 'fifty',
            60 => 'sixty',
            70 => 'seventy',
            80 => 'eighty',
            90 => 'ninety',
            100 => 'hundred',
            1000 => 'thousand',
            1000000 => 'million',
            1000000000 => 'billion',
            1000000000000 => 'trillion',
            1000000000000000 => 'quadrillion',
            1000000000000000000 => 'quintillion'
        ];

        if (!is_numeric($number)) {
            return false;
        }

        if (($number >= 0 && (int) $number < 0) || (int) $number < 0 - PHP_INT_MAX) {
            // overflow
            trigger_error(
                'convert() only accepts numbers between -' . PHP_INT_MAX . ' and ' . PHP_INT_MAX,
                E_USER_WARNING
            );
            return false;
        }

        if ($number < 0) {
            return $negative . numberToWords(abs($number));
        }

        $string = $fraction = null;

        if (strpos($number, '.') !== false) {
            list($number, $fraction) = explode('.', $number);
        }

        switch (true) {
            case $number < 21:
                $string = $dictionary[$number];
                break;
            case $number < 100:
                $tens = ((int) ($number / 10)) * 10;
                $units = $number % 10;
                $string = $dictionary[$tens];
                if ($units) {
                    $string .= $hyphen . $dictionary[$units];
                }
                break;
            case $number < 1000:
                $hundreds = $number / 100;
                $remainder = $number % 100;
                $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
                if ($remainder) {
                    $string .= $conjunction . numberToWords($remainder);
                }
                break;
            default:
                $baseUnit = pow(1000, floor(log($number, 1000)));
                $numBaseUnits = (int) ($number / $baseUnit);
                $remainder = $number % $baseUnit;
                $string = numberToWords($numBaseUnits) . ' ' . $dictionary[$baseUnit];
                if ($remainder) {
                    $string .= $remainder < 100 ? $conjunction : $separator;
                    $string .= numberToWords($remainder);
                }
                break;
        }

        if (null !== $fraction && is_numeric($fraction)) {
            $string .= $decimal;
            $words = [];
            foreach (str_split((string) $fraction) as $number) {
                $words[] = $dictionary[$number];
            }
            $string .= implode(' ', $words);
        }

        return $string;
    }
}


// if (!function_exists('productSection')) {
//     function productSection($type)
//     {
//         if ($type == 'recent') {
//             // Retrieve the 10 most recent products
//             $latestProducts = Product::orderBy('created_at', 'desc')->take(10)->get();
//             return $latestProducts;
//         }

//         return collect(); // Return an empty collection if the type doesn't match
//     }
// }





if (!function_exists('sendMail')) {
    function sendMail($otp, $email, $name)
    {

        $data = [
            'otp' => $otp,
            'name' => $name,
        ];

        $result = Mail::to($email)->send(new \App\Mail\OtpEmail($data));
        return $result;
    }
}



// //updated
// if (!function_exists('productSection')) {
//     function productSection($type)
//     {
//         if ($type == 'recent') {

//             //$latestProducts = \App\Models\Product::where('product_type', //'book')->orderBy('created_at', 'desc')->take(10)->get();
            
//             // Get the product with id = 1
//           $featuredProduct = \App\Models\Product::find([1, 2, 3]);

            
//             // Get the latest products excluding the one with id = 1
//             $latestProducts = \App\Models\Product::where('product_type', 'book')
//                 ->whereNotIn('id', [1, 2, 3])
//                 ->orderBy('created_at', 'desc')
//                 ->take(7)
//                 ->get()
//                 ->sortBy('stock_status');
            
//             // Combine the featured product with the latest products
//             $finalProducts = $latestProducts->prepend($featuredProduct);


          

//             return  $finalProducts;
//         }

//         return collect();
//     }
// }

if (!function_exists('productSection')) {
    function productSection($type)
    {
        if ($type == 'recent') {
            // Get the featured products with ids 1, 2, 3
            $featuredProducts = \App\Models\Product::where('status', 1)->whereIn('id', [1, 2, 3])->get();

            // Get the latest products excluding the featured ones
            $latestProducts = \App\Models\Product::where('status', 1)->where('product_type', 'book')
                ->whereNotIn('id', [1, 2, 3])
                //->where('stock_status','in_stock')
                ->orderBy('created_at', 'desc')
                ->take(7)
                ->get()  // Fetch the results as a collection
                ->sortBy('stock_status'); // Sort the collection by stock_status

            // Combine the featured products with the latest products
            $finalProducts = $featuredProducts->merge($latestProducts);

            return $finalProducts;
        }

        return collect();
    }
}





// if (! function_exists('priceAfterDiscount')) {

//     function priceAfterDiscount($product)
//     {
//         $currentPrice = $product->current_price;
//         $mrpPrice = $product->mrp_price;
//         $discountType = $product->discount_type;
//         $discountAmount = $product->discount_amount;
//         $hasActiveCampaign = $product->hasActiveCampaign();
//         $activeCampaign = $hasActiveCampaign ? $product->getActiveCampaign() : null;

//         $existingDiscount = 0;

//         // Calculate existing discount based on product discount type
//         if ($discountType === 'percentage') {
//             $existingDiscount = ($discountAmount / 100) * $mrpPrice;
//         } elseif ($discountType === 'amount') {
//             $existingDiscount = $discountAmount;
//         }

//         // Calculate final discounted price including campaign discount if applicable
//         if ($hasActiveCampaign && $activeCampaign) {
//             if ($activeCampaign->discount_type === 'percent') {
//                 $campaignDiscountAmount = ($activeCampaign->discount / 100) * $currentPrice;
//             } else {
//                 $campaignDiscountAmount = $activeCampaign->discount;
//             }

//             $finalDiscountedPrice = $mrpPrice - ($existingDiscount + $campaignDiscountAmount);
//         } else {
//             $finalDiscountedPrice = $mrpPrice - $existingDiscount;
//         }

//         // Ensure final price doesn't go below zero
//         return max($finalDiscountedPrice, 0);
//     }
// }



if (!function_exists('priceAfterDiscount')) {
    function priceAfterDiscount($product)
    {
        if (!$product instanceof \App\Models\Product) {
            throw new InvalidArgumentException('Expected an instance of Product model.');
        }

        $currentPrice = $product->current_price;
        $mrpPrice = $product->mrp_price;
        $discountType = $product->discount_type;
        $discountAmount = $product->discount_amount;

        // Check if there is an active campaign
        $hasActiveCampaign = $product->hasActiveCampaign();
        $activeCampaign = $hasActiveCampaign ? $product->getActiveCampaign() : null;

        $existingDiscount = 0;

        // Calculate existing discount based on product discount type
        if ($discountType == 'percentage') {
            $existingDiscount = ($discountAmount / 100) * $mrpPrice;
        } elseif ($discountType == 'amount') {
            $existingDiscount = $discountAmount;
        }

        // Calculate final discounted price including campaign discount if applicable
        if ($hasActiveCampaign && $activeCampaign) {
         
            if ($activeCampaign->discount_type->value == 'percent') {
                
                $discount=($currentPrice/100)*$activeCampaign->discount;
             
                $campaignDiscountAmount = $discount;
                //$campaignDiscountAmount = ($activeCampaign->discount / 100) * $currentPrice;
            } else {
                $campaignDiscountAmount = $activeCampaign->discount;
            }

            $finalDiscountedPrice = $mrpPrice - ($existingDiscount + $campaignDiscountAmount);
        } else {
            $finalDiscountedPrice = $mrpPrice - $existingDiscount;
        }

        // Apply active Discount offer (if any) on top of base discounts (product + campaign).
        $finalDiscountedPrice = applyActiveDiscountOffer($product, $finalDiscountedPrice);

        // Round to whole taka so cart, order items, subtotal and stock rows share one amount.
        // Ensure final price doesn't go below zero
        return max(round($finalDiscountedPrice), 0);
    }
}

if (!function_exists('applyActiveDiscountOffer')) {
    function applyActiveDiscountOffer($product, $basePrice)
    {
        $offer = activeDiscountOfferForProduct($product);
        if (!$offer || !$offer->discount) {
            return $basePrice;
        }

        $value = (float) ($offer->discount->discount_value ?? 0);
        if ($value <= 0) {
            return $basePrice;
        }

        $discountAmount = 0.0;
        if ($offer->discount->discount_type === 'fixed') {
            $discountAmount = $value;
        } else {
            $discountAmount = ($value / 100) * $basePrice;
        }

        return max($basePrice - $discountAmount, 0);
    }
}

if (!function_exists('activeDiscountOfferForProduct')) {
    function activeDiscountOfferForProduct($product)
    {
        static $offersCache = null;
        static $productOfferCache = [];
        static $productCategoryIdsCache = [];

        $productId = $product->id ?? null;
        if ($productId && array_key_exists($productId, $productOfferCache)) {
            return $productOfferCache[$productId];
        }

        if ($offersCache === null) {
            $now = now();
            $offersCache = \App\Models\Offer::query()
                ->where('is_active', 1)
                ->where('offer_type', 'discount')
                ->where('start_date', '<=', $now)
                ->where('end_date', '>=', $now)
                ->with([
                    'discount.products:offer_discount_id,product_id',
                    'discount.categories:offer_discount_id,category_id',
                ])
                ->latest()
                ->get();
        }

        $bestOffer = null;
        $bestPrice = null;
        $basePrice = null;

        // Compute base price once to pick the best offer when multiple offers apply.
        // Use product MRP minus its own/campaign discounts (already done by priceAfterDiscount caller),
        // but when called directly we just compare discounts by applying on the passed base price in applyActiveDiscountOffer.
        // Here we only choose applicability; pricing is computed by applyActiveDiscountOffer.

        foreach ($offersCache as $offer) {
            if (!$offer->discount) {
                continue;
            }

            $appliesTo = $offer->discount->applies_to ?? 'all_products';
            $isApplicable = false;

            if ($appliesTo === 'all_products') {
                $isApplicable = true;
            } elseif ($appliesTo === 'specific_products') {
                $ids = $offer->discount->products->pluck('product_id')->filter()->all();
                $isApplicable = $productId ? in_array($productId, $ids) : false;
            } elseif ($appliesTo === 'specific_categories') {
                $offerCategoryIds = $offer->discount->categories->pluck('category_id')->filter()->all();

                if ($productId && !array_key_exists($productId, $productCategoryIdsCache)) {
                    if (method_exists($product, 'relationLoaded') && $product->relationLoaded('categories')) {
                        $productCategoryIdsCache[$productId] = $product->categories->pluck('id')->all();
                    } else {
                        $productCategoryIdsCache[$productId] = $product->categories()->pluck('categories.id')->all();
                    }
                }

                $productCategoryIds = $productId ? ($productCategoryIdsCache[$productId] ?? []) : [];
                $isApplicable = !empty(array_intersect($offerCategoryIds, $productCategoryIds));
            }

            if (!$isApplicable) {
                continue;
            }

            // If multiple discount offers apply, choose the one that yields the lowest price.
            // We approximate using the product's base MRP (minus its own/campaign discounts is handled later),
            // but selection based on percentage/fixed value is still consistent for most cases.
            $candidateBase = $basePrice;
            if ($candidateBase === null) {
                $candidateBase = (float) ($product->mrp_price ?? 0);
                $basePrice = $candidateBase;
            }

            $value = (float) ($offer->discount->discount_value ?? 0);
            if ($value <= 0) {
                continue;
            }

            $candidateDiscount = $offer->discount->discount_type === 'fixed'
                ? $value
                : ($value / 100) * $candidateBase;

            $candidatePrice = max($candidateBase - $candidateDiscount, 0);

            if ($bestPrice === null || $candidatePrice < $bestPrice) {
                $bestPrice = $candidatePrice;
                $bestOffer = $offer;
            }
        }

        if ($productId) {
            $productOfferCache[$productId] = $bestOffer;
        }

        return $bestOffer;
    }
}

if (!function_exists('activeGiftOfferForProduct')) {
    function activeGiftOfferForProduct($product)
    {
        static $giftMap = null;

        $productId = $product instanceof \App\Models\Product ? ($product->id ?? null) : null;
        if (!$productId) {
            return null;
        }

        if ($giftMap === null) {
            $now = now();

            $offers = \App\Models\Offer::query()
                ->where('is_active', 1)
                ->whereIn('offer_type', ['gift', 'bundle'])
                ->where('start_date', '<=', $now)
                ->where('end_date', '>=', $now)
                ->with([
                    'gift.buyProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                    'gift.freeProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                    'giftItems.buyProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                    'giftItems.freeProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                ])
                ->latest()
                ->get();

            $giftMap = [];
            foreach ($offers as $offer) {
                if ($offer->offer_type === 'gift') {
                    if (!$offer->gift || empty($offer->gift->buy_product_id)) {
                        continue;
                    }
                    // If multiple offers map to same product, keep the latest.
                    $giftMap[(int) $offer->gift->buy_product_id] = $offer;
                } elseif ($offer->offer_type === 'bundle') {
                    $firstItem = $offer->giftItems->first();
                    if (!$firstItem || empty($firstItem->buy_product_id)) {
                        continue;
                    }
                    $giftMap[(int) $firstItem->buy_product_id] = $offer;
                }
            }
        }

        return $giftMap[$productId] ?? null;
    }
}

if (!function_exists('activeGiftOfferForProductId')) {
    function activeGiftOfferForProductId($productId)
    {
        if (!$productId) {
            return null;
        }

        // Reuse the cached map by calling the model-based helper on a minimal Product instance.
        $product = new \App\Models\Product();
        $product->id = (int) $productId;

        return activeGiftOfferForProduct($product);
    }
}

if (!function_exists('giftPreviewForProduct')) {
    function giftPreviewForProduct($product)
    {
        $offer = activeGiftOfferForProduct($product);
        if (!$offer) {
            return null;
        }

        if ($offer->offer_type === 'gift' && $offer->gift) {
            $gift = $offer->gift;

            $buyQty = (int) ($gift->buy_quantity ?? 1);
            $freeQty = (int) ($gift->free_quantity ?? 1);
            $giftType = $gift->gift_type ?? 'same_product';

            if ($giftType === 'same_product') {
                return [
                    'type' => 'same_product',
                    'buy_qty' => $buyQty,
                    'free_qty' => $freeQty,
                    'label' => "{$buyQty}+{$freeQty}",
                ];
            }

            // different_product
            $freeProduct = $gift->freeProduct;
            if (!$freeProduct || ($freeProduct->status ?? 0) != 1) {
                return [
                    'type' => 'different_product',
                    'buy_qty' => $buyQty,
                    'free_qty' => $freeQty,
                    'label' => "{$buyQty}+{$freeQty}",
                    'free_product' => null,
                ];
            }

            return [
                'type' => 'different_product',
                'buy_qty' => $buyQty,
                'free_qty' => $freeQty,
                'label' => "{$buyQty}+{$freeQty}",
                'free_product' => $freeProduct,
            ];
        }

        if ($offer->offer_type === 'bundle') {
            $firstItem = $offer->giftItems->first();
            if (!$firstItem) {
                return null;
            }
            $buyQty = (int) ($firstItem->buy_quantity ?? 1);

            $items = [];
            foreach ($offer->giftItems as $item) {
                $freeProduct = $item->freeProduct;
                if ($freeProduct && $freeProduct->status == 1) {
                    $items[] = [
                        'free_product' => $freeProduct,
                        'free_qty' => (int) ($item->free_quantity ?? 1),
                    ];
                }
            }

            if (empty($items)) {
                return null;
            }

            $totalFreeQty = array_sum(array_column($items, 'free_qty'));
            return [
                'type' => 'bundle',
                'buy_qty' => $buyQty,
                'items' => $items,
                'label' => "{$buyQty}+{$totalFreeQty}",
            ];
        }

        return null;
    }
}

if (!function_exists('giftPreviewForProductId')) {
    function giftPreviewForProductId($productId)
    {
        if (!$productId) {
            return null;
        }

        $product = new \App\Models\Product();
        $product->id = (int) $productId;

        return giftPreviewForProduct($product);
    }
}



if (!function_exists('calculateDiscount')) {

    function calculateDiscount($product)
    {
        $mrpPrice = $product->mrp_price;
        $finalDiscountedPrice = priceAfterDiscount($product);

        $discountAmount = $mrpPrice - $finalDiscountedPrice;
        $discountPercentage = ($discountAmount / $mrpPrice) * 100;

        return [
            'discountAmount' => round($discountAmount),
            'discountPercentage' => round($discountPercentage)
        ];
    }
}





if (!function_exists('calculateCouponDiscount')) {

    function calculateCouponDiscount($cartSubtotal, $coupon, $cartItems)
    {
        $couponDiscount = 0;

        if ($coupon->c_type === 'cart_base') {

            // Check cart subtotal for cart_base coupon
            if ($cartSubtotal < $coupon->min_buy) {
                $difference = $coupon->min_buy - $cartSubtotal;
                return ['error' => 'Cart subtotal is less than the minimum buy value. You need an additional ৳' . $difference . ' to apply this coupon.', 'status' => 422];
            }

            // Calculate the discount
            if ($coupon->discount_type === 'amount') {
                $couponDiscount = $coupon->discount;
                if ($couponDiscount > $coupon->max_discount) {
                    $couponDiscount = $coupon->max_discount;
                }
            } elseif ($coupon->discount_type === 'percent') {
                $couponDiscount = ($cartSubtotal * ($coupon->discount / 100));
                if ($couponDiscount > $coupon->max_discount) {
                    $couponDiscount = $coupon->max_discount;
                }
            }
        } elseif ($coupon->c_type === 'product_base') {

            $couponProducts = $coupon->products;

            $matchingProducts = [];
            $matchingProductsSubtotal = 0;

            foreach ($cartItems as $item) {

                if ($couponProducts->contains($item['id'])) {

                    $matchingProducts[] = $item['id'];


                    $matchingProductsSubtotal += $item['current_price'] * $item['quantity'];
                }
            }

            if (empty($matchingProducts)) {
                return ['error' => 'Add exact item(s) in cart to apply this coupon.', 'status' => 422];
            }

            // Calculate the discount for matching products
            if ($coupon->discount_type === 'amount') {
                $couponDiscount = $coupon->discount;
                if ($couponDiscount > $coupon->max_discount) {
                    $couponDiscount = $coupon->max_discount;
                }
                if ($couponDiscount > $matchingProductsSubtotal) {
                    $couponDiscount = $matchingProductsSubtotal;
                }
            } elseif ($coupon->discount_type === 'percent') {

                $couponDiscount = ($matchingProductsSubtotal * ($coupon->discount / 100));

                if ($couponDiscount > $coupon->max_discount) {
                    $couponDiscount = $coupon->max_discount;
                }
            }
        }

        return ['discount_amount' => number_format($couponDiscount, 2), 'status' => 200];
    }
}





function hasActiveCoupons()
{
    return Coupon::where('status', 1)
                 ->whereDate('start_date', '<=', now())
                 ->whereDate('end_date', '>=', now())
                 ->exists();
}



// function hasActiveCoupons()
// {
//     return Coupon::where('end_date', '>', now())->count() > 0;
// }



if (!function_exists('calculateAverageRating')) {
    function calculateAverageRating($item)
    {

        $totalReviews = $item->reviews()->count();

        if ($totalReviews === 0) {
            return 0;
        }

        $sumRatings = $item->reviews()->sum('rating');
        $averageRating = $sumRatings / $totalReviews;

        return round($averageRating, 1);
    }
}

function replaceQuotes($text) {
    // Initialize a flag to alternate between opening and closing quotes
    $isOpeningQuote = true;

    // Use a callback function with preg_replace_callback
    $result = preg_replace_callback('/"/', function($matches) use (&$isOpeningQuote) {
        if ($isOpeningQuote) {
            $isOpeningQuote = false;
            return '“';  // Opening quote
        } else {
            $isOpeningQuote = true;
            return '”';  // Closing quote
        }
    }, $text);

    return $result;
}


function convertToBengaliNumber($number) {
    
    $englishNumbers = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $bengaliNumbers = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    
    return str_replace($englishNumbers, $bengaliNumbers, $number);
}




if (!function_exists('getFreeShippingMethodsForProduct')) {
    function getFreeShippingMethodsForProduct($productId)
    {
        if (!$productId) return [];

        static $productShippingMethodsCache = [];
        if (isset($productShippingMethodsCache[$productId])) {
            return $productShippingMethodsCache[$productId];
        }

        $now = now();
        $offers = \App\Models\Offer::where('is_active', 1)
            ->where('offer_type', 'shipping')
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->with('shipping.products')
            ->get();

        $methods = [];
        foreach ($offers as $offer) {
            if (!$offer->shipping) continue;
            $applies = false;
            if ($offer->shipping->shipping_applies_to === 'all_products') {
                $applies = true;
            } else {
                $ids = $offer->shipping->products->pluck('product_id')->all();
                if (in_array($productId, $ids)) {
                    $applies = true;
                }
            }
            if ($applies) {
                $methods[] = $offer->shipping->free_shipping_on ?? 'all_methods';
            }
        }

        $productShippingMethodsCache[$productId] = array_unique($methods);
        return $productShippingMethodsCache[$productId];
    }
}

if (!function_exists('isFreeShippingProduct')) {
    function isFreeShippingProduct($productId)
    {
        if (!$productId) return false;

        static $freeShippingState = null;
        if ($freeShippingState === null) {
            $now = now();
            $offers = \App\Models\Offer::where('is_active', 1)
                ->where('offer_type', 'shipping')
                ->where('start_date', '<=', $now)
                ->where('end_date', '>=', $now)
                ->with('shipping.products')
                ->get();

            $ids = [];
            $allProducts = false;
            foreach ($offers as $offer) {
                if (!$offer->shipping) continue;
                if ($offer->shipping->shipping_applies_to === 'all_products') {
                    $allProducts = true;
                    break;
                }
                $ids = array_merge($ids, $offer->shipping->products->pluck('product_id')->all());
            }
            $freeShippingState = ['all' => $allProducts, 'ids' => array_unique($ids)];
        }

        if ($freeShippingState['all'] ?? false) return true;
        return in_array($productId, $freeShippingState['ids'] ?? []);
    }
}


if (!function_exists('isProductInWishlist')) {
    /**
     * Check if a product is in the authenticated user's wishlist.
     *
     * @param int $productId
     * @return bool
     */
    function isProductInWishlist($productId)
    {
        if (Auth::check()) {
            // Check if the product exists in the user's wishlist
            return Auth::user()->wishlist()->where('product_id', $productId)->exists();
        }
        return false;
    }
}

if (!function_exists('getActiveCoupon')) {
    /**
     * Get the latest active coupon hint.
     *
     * @return \App\Models\Coupon|null
     */
    function getActiveCoupon()
    {
        return \App\Models\Coupon::where('status', 1)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->latest()
            ->first();
    }
}


if (!function_exists('bkashCartWeightBasedShipping')) {
    function bkashCartWeightBasedShipping()
    {
        $cartItems = app(\App\Services\CartService::class)->getCart();

        return app(\App\Services\ShippingChargeService::class)
            ->calculateForItems($cartItems, 'bkash')['shipping_charge'];
    }
}



if (!function_exists('getCartWeightBasedShipping')) {
    function getCartWeightBasedShipping()
    {
        $cartItems = app(\App\Services\CartService::class)->getCart();

        return app(\App\Services\ShippingChargeService::class)
            ->calculateForItems($cartItems, 'cod')['shipping_charge'];
    }
}

if (!function_exists('product_viewer_count')) {
    /**
     * Track and count unique product viewers in the last 5 minutes.
     * 
     * @param int $productId
     * @return int
     */
    function product_viewer_count($productId)
    {
        $sessionId = session()->getId();
        $now = time();

        // Use updateOrCreate for the specific product and session
        \App\Models\Counter::updateOrCreate(
            [
                'product_id' => $productId,
                'session_id' => $sessionId
            ],
            [
                'last_seen' => $now
            ]
        );

        // Return count of unique sessions for this product in the last 5 minutes (300 seconds)
        return \App\Models\Counter::where('product_id', $productId)
            ->where('last_seen', '>=', $now - 300)
            ->count();
    }
}
