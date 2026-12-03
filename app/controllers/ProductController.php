
<?php

require_once 'config/database.php';
require_once 'app/models/Product.php';

$product = new Product($pdo);
$action = $_GET['action'] ?? 'index';

//////////////////////////////////////////////////////////
/* Find the project root folder */
$projectRoot = __DIR__;

while (
    !(
        is_file($projectRoot . '/app/models/Product.php') &&
        is_dir($projectRoot . '/public')
    )
) {
    $parent = dirname($projectRoot);

    if ($parent === $projectRoot) {
        die('ERROR: Cannot find the project root folder.');
    }

    $projectRoot = $parent;
}

/* Set the correct image upload folder */
$imageFolder = $projectRoot . '/public/shop/images/';

/* Create the folder if it does not exist */
if (!is_dir($imageFolder)) {
    if (!mkdir($imageFolder, 0755, true) && !is_dir($imageFolder)) {
        die('ERROR: Could not create image folder: ' . $imageFolder);
    }
}

/* Check if PHP can write to the folder */
if (!is_writable($imageFolder)) {
    die('ERROR: Image folder is not writable: ' . $imageFolder);
}

///////////////////////////////////////////////////////////////

// Handle image upload

function uploadProductImage($imageFolder)
{
    if (
        !isset($_FILES['image']) ||
        $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    $file = $_FILES['image'];

    // Check the upload error
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception(
            'PHP upload error code: ' . $file['error']
        );
    }

    // Check file size
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('Image must not exceed 5 MB.');
    }

    // Check that the temporary file exists
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception('The uploaded temporary file is invalid.');
    }

    // Check the actual image type
    $imageInfo = getimagesize($file['tmp_name']);

    if ($imageInfo === false) {
        throw new Exception('Please upload a valid image.');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    $mimeType = $imageInfo['mime'];

    if (!isset($allowedTypes[$mimeType])) {
        throw new Exception(
            'Only JPG, PNG, and WEBP images are allowed.'
        );
    }

    // Generate a unique filename
    $filename = bin2hex(random_bytes(16))
        . '.'
        . $allowedTypes[$mimeType];

    // Build the absolute destination path
    $destination = $imageFolder . $filename;


    // Move the uploaded file into public/shop/images
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $lastError = error_get_last();

        file_put_contents(
            __DIR__ . '/upload-debug.txt',
            "MOVE FAILED\n" .
            "PHP error: " . ($lastError['message'] ?? 'No PHP error reported') .
            "\nDestination: " . $destination . "\n\n",
            FILE_APPEND
        );

        throw new Exception(
            'Could not save the image. Check upload-debug.txt for the destination and PHP error.'
        );
    }

    // Confirm the file was saved
    if (!is_file($destination)) {
        throw new Exception(
            'The image move completed, but the destination file cannot be found.'
        );
    }

    // Return the relative path stored in the database
    return 'shop/images/' . $filename;
}

///////////////////////////////////////////////////////////////

// Handle multiple additional product images

function uploadAdditionalProductImages($imageFolder)
{
    if (
        !isset($_FILES['additional_images']) ||
        empty($_FILES['additional_images']['name'][0])
    ) {
        return [];
    }

    $files = $_FILES['additional_images'];
    $uploadedImages = [];

    // Limit additional images to 5
    if (count($files['name']) > 5) {
        throw new Exception(
            'You can upload a maximum of 5 additional images.'
        );
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    foreach ($files['name'] as $index => $name) {

        if ($files['error'][$index] !== UPLOAD_ERR_OK) {
            throw new Exception(
                'One of the additional images could not be uploaded.'
            );
        }

        if ($files['size'][$index] > 5 * 1024 * 1024) {
            throw new Exception(
                'Each additional image must not exceed 5 MB.'
            );
        }

        $tmpName = $files['tmp_name'][$index];

        if (!is_uploaded_file($tmpName)) {
            throw new Exception(
                'An additional image is invalid.'
            );
        }

        $imageInfo = getimagesize($tmpName);

        if ($imageInfo === false) {
            throw new Exception(
                'Please upload valid additional images.'
            );
        }

        $mimeType = $imageInfo['mime'];

        if (!isset($allowedTypes[$mimeType])) {
            throw new Exception(
                'Only JPG, PNG, and WEBP images are allowed.'
            );
        }

        $filename = bin2hex(random_bytes(16))
            . '.'
            . $allowedTypes[$mimeType];

        $destination = $imageFolder . $filename;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new Exception(
                'Could not save an additional product image.'
            );
        }

        $uploadedImages[] = 'shop/images/' . $filename;
    }

    return $uploadedImages;
}

///////////////////////////////////////////////////////////////

switch ($action) {

    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
               $data = $_POST;

// Upload the main product image.
$data['image'] = uploadProductImage($imageFolder);

// Upload additional gallery images.
$additionalImages = uploadAdditionalProductImages($imageFolder);

// Create the product.
$product->create($data);

// Get the newly created product ID.
$productId = (int) $pdo->lastInsertId();

// Save additional images linked to the product.
$product->addAdditionalImages(
    $productId,
    $additionalImages
);

header('Location: products.php');
exit;

            } catch (Exception $e) {
                $error_message = $e->getMessage();
            }
        }

        include 'app/views/products/create.php';
        break;

    case 'edit':
        $id = (int) ($_GET['id'] ?? 0);
        $item = $product->getById($id);

        if (!$item) {
            header('Location: products.php');
            exit;
        }
        
        // Handle deletion of an additional product image.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_additional_image'])
) {
    try {
        $imageId = (int) $_POST['delete_additional_image'];

        // Find the selected image belonging to this product.
        $stmt = $pdo->prepare("
            SELECT image_path
            FROM product_images
            WHERE image_id = ?
            AND product_id = ?
        ");

        $stmt->execute([$imageId, $id]);
        $galleryImage = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($galleryImage) {
            $deleted = $product->deleteAdditionalImage(
                $imageId,
                $id
            );

            if ($deleted) {
                $imagePath = $projectRoot . '/public/' .
                    ltrim($galleryImage['image_path'], '/');

                if (is_file($imagePath)) {
                    unlink($imagePath);
                }
            }
        }

        header('Location: products.php?action=edit&id=' . $id);
        exit;

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
               $data = $_POST;

// Keep the current main image if no new image is uploaded.
$newImage = uploadProductImage($imageFolder);

$data['image'] = $newImage ?? $item['image'];

// Upload additional gallery images.
$additionalImages = uploadAdditionalProductImages($imageFolder);

// Update product information.
$product->update($id, $data);

// Save newly uploaded additional images.
$product->addAdditionalImages(
    $id,
    $additionalImages
);

////////////////////////////////////////////////
                // Delete the previous image only after a successful update
                
if (
    $newImage &&
    !empty($item['image']) &&
    strpos($item['image'], 'shop/images/') === 0
) {
    $oldImagePath = $projectRoot . '/public/' . $item['image'];

    if (is_file($oldImagePath)) {
        unlink($oldImagePath);
    }
}

///////////////////////////////////////////////////

                header('Location: products.php');
                exit;

            } catch (Exception $e) {
                $error_message = $e->getMessage();
            }
        }
        
        $additionalImages = $product->getAdditionalImages($id);

        include 'app/views/products/edit.php';
        break;

  
case 'delete':
    $product->deactivate((int) ($_GET['id'] ?? 0));
    header('Location: products.php');
    exit;

case 'activate':
    $product->activate((int) ($_GET['id'] ?? 0));
    header('Location: products.php');
    exit;


//////////////////////////////////////////////    

default:
    $category = $_GET['category'] ?? '';
    $search = trim($_GET['search'] ?? '');
    $status = $_GET['status'] ?? '';

    $allowedCategories = [
        'Wooden Utensils',
        'Wooden Sticks',
        'Food Accessories',
        'Uncategorized'
    ];

    $allowedStatuses = [
        'Active',
        'Inactive'
    ];

    if (!in_array($category, $allowedCategories, true)) {
        $category = '';
    }

    if (!in_array($status, $allowedStatuses, true)) {
        $status = '';
    }

    $filters = [
        'search' => $search,
        'category' => $category,
        'status' => $status
    ];

    $products = $product->getAll($filters);

    include 'app/views/products/index.php';
    break;

    ///////////////////////////////////////////////

}
