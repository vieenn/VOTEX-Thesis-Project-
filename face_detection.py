# face_detection.py
import sys
import cv2
import os

def detect_face(image_path):
    """Detect if there's a face in the image"""
    try:
        # Load the image
        image = cv2.imread(image_path)
        if image is None:
            print("ERROR:Could not load image")
            return False
        
        # Convert to grayscale for face detection
        gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
        
        # Load face detection classifier
        face_cascade = cv2.CascadeClassifier(cv2.data.haarcascades + 'haarcascade_frontalface_default.xml')
        
        # Detect faces
        faces = face_cascade.detectMultiScale(
            gray,
            scaleFactor=1.1,
            minNeighbors=5,
            minSize=(30, 30),
            flags=cv2.CASCADE_SCALE_IMAGE
        )
        
        # Check if any faces were detected
        if len(faces) > 0:
            print(f"FACE_DETECTED:1")
            print(f"FACES_FOUND:{len(faces)}")
            return True
        else:
            print("FACE_DETECTED:0")
            return False
            
    except Exception as e:
        print(f"ERROR:{str(e)}")
        return False

if __name__ == "__main__":
    if len(sys.argv) != 2:
        print("ERROR:Please provide image path")
        sys.exit(1)
    
    image_path = sys.argv[1]
    if not os.path.exists(image_path):
        print("ERROR:Image file not found")
        sys.exit(1)
    
    success = detect_face(image_path)
    sys.exit(0 if success else 1)