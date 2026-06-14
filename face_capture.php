<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    
    // Check if face image data was sent
    if (isset($_POST['face_image_data'])) {
        $imageData = $_POST['face_image_data'];
        
        // Convert base64 to temporary file
        $tempImagePath = tempnam(sys_get_temp_dir(), 'face_') . '.png';
        
        // Clean the base64 data
        $imageData = str_replace('data:image/png;base64,', '', $imageData);
        $imageData = str_replace(' ', '+', $imageData);
        $imageBinary = base64_decode($imageData);
        
        // Save temporary file
        file_put_contents($tempImagePath, $imageBinary);
        
        // FACE DETECTION USING RENDER API
        $faceDetectionResult = detectFaceViaAPI($imageBinary);
        
        // Clean up temporary file
        unlink($tempImagePath);
        
        if (!$faceDetectionResult['success']) {
            echo json_encode([
                'success' => false, 
                'message' => 'Face detection service unavailable. Please try again later.'
            ]);
            exit();
        }
        
        if (!$faceDetectionResult['face_detected']) {
            echo json_encode([
                'success' => false, 
                'message' => $faceDetectionResult['message'] ?? 'No face detected in the image. Please ensure your face is clearly visible and try again.'
            ]);
            exit();
        }
        
        // Store the base64 image data in session for later use during registration
        $_SESSION['face_image_data'] = $_POST['face_image_data'];
        $_SESSION['face_email'] = $email;
        
        echo json_encode([
            'success' => true, 
            'message' => 'Face captured successfully! You can now register.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No image data received.']);
    }
    exit();
}

/**
 * Detect if there's a face in the image using Render API
 */
function detectFaceViaAPI($imageBinary) {
    try {
        // YOUR RENDER API URL
        $apiUrl = 'https://face-detection-production-6eed.up.railway.app/detect'; // Make sure to add /detect endpoint
        
        // Prepare the data for API - convert binary to base64
        $base64Image = base64_encode($imageBinary);
        $postData = json_encode([
            'image' => $base64Image
        ]);
        
        // Initialize cURL
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($postData)
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        // Log for debugging
        error_log("Face Detection API - HTTP Code: $httpCode, Response: $response");
        
        // Check if request was successful
        if ($httpCode === 200 && $response) {
            $result = json_decode($response, true);
            
            // Return the API response directly
            if (isset($result['success']) && $result['success'] === true) {
                return [
                    'success' => true,
                    'face_detected' => $result['face_detected'] ?? false,
                    'message' => $result['message'] ?? ''
                ];
            } else {
                return [
                    'success' => false,
                    'face_detected' => false,
                    'message' => $result['message'] ?? 'Face detection failed'
                ];
            }
        } else {
            error_log("Face detection API error - HTTP Code: $httpCode, Error: $curlError");
            return [
                'success' => false,
                'face_detected' => false,
                'message' => 'Face detection service unavailable'
            ];
        }
        
    } catch (Exception $e) {
        error_log("Face detection API exception: " . $e->getMessage());
        return [
            'success' => false,
            'face_detected' => false,
            'message' => 'Face detection service error'
        ];
    }
}

/**
 * Legacy function - kept for backward compatibility
 */
function detectFace($imagePath) {
    if (file_exists($imagePath)) {
        $imageBinary = file_get_contents($imagePath);
        $result = detectFaceViaAPI($imageBinary);
        return $result['face_detected'] ?? false;
    }
    return false;
}
?>