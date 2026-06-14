face veri

from flask import Flask, request, jsonify
from flask_cors import CORS
import os
import logging
import mysql.connector
import face_recognition
import numpy as np

# Configure logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

app = Flask(__name__)
CORS(app)

# Configuration - MAKE SURE THIS PATH IS CORRECT
FACE_IMAGES_DIR = 'face_images'
os.makedirs(FACE_IMAGES_DIR, exist_ok=True)

# Database configuration
DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'votex'
}

def get_db_connection():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        return conn
    except mysql.connector.Error as e:
        logger.error(f"Database connection error: {e}")
        return None

def get_student_by_email(email):
    """Get student data and face image filename from database by email"""
    conn = get_db_connection()
    if conn is None:
        return None
    
    try:
        cursor = conn.cursor(dictionary=True)
        cursor.execute(
            "SELECT id, email, firstName, lastName, face_image FROM student WHERE email = %s",
            (email,)
        )
        student = cursor.fetchone()
        cursor.close()
        conn.close()
        
        if student:
            logger.info(f"Found student: {student['email']} with face_image: {student.get('face_image')}")
        else:
            logger.warning(f"No student found with email: {email}")
            
        return student
    except Exception as e:
        logger.error(f"Error fetching student data: {e}")
        return None

def get_face_encoding_for_student(student):
    """Get face encoding for a specific student from their face image file"""
    if not student or not student.get('face_image'):
        logger.warning(f"No face image registered for student: {student.get('email') if student else 'Unknown'}")
        return None
    
    face_filename = student['face_image']
    face_file_path = os.path.join(FACE_IMAGES_DIR, face_filename)
    
    logger.info(f"Looking for face image at: {face_file_path}")
    logger.info(f"Absolute path: {os.path.abspath(face_file_path)}")
    
    # Check if file exists
    if not os.path.exists(face_file_path):
        logger.error(f"Face image file not found: {face_file_path}")
        # List files in face_images directory for debugging
        if os.path.exists(FACE_IMAGES_DIR):
            available_files = os.listdir(FACE_IMAGES_DIR)
            logger.info(f"Available files in {FACE_IMAGES_DIR}: {available_files}")
        else:
            logger.error(f"Face images directory does not exist: {FACE_IMAGES_DIR}")
        return None
    
    try:
        # Load and encode face
        logger.info(f"Loading face image: {face_filename}")
        enrolled_image = face_recognition.load_image_file(face_file_path)
        enrolled_encodings = face_recognition.face_encodings(enrolled_image)
        
        if len(enrolled_encodings) > 0:
            logger.info(f"Successfully encoded face for: {student['email']}")
            return enrolled_encodings[0]
        else:
            logger.warning(f"No face found in enrolled image: {face_filename}")
            return None
            
    except Exception as e:
        logger.error(f"Error encoding face {face_filename}: {e}")
        return None

@app.route('/verify-face', methods=['POST'])
def verify_face():
    try:
        logger.info("=== FACE VERIFICATION STARTED ===")
        
        # Get email from form data
        email = request.form.get('email')
        if not email:
            logger.error("No email provided")
            return jsonify({
                'success': False, 
                'verified': False, 
                'message': 'Email is required for verification'
            }), 400
        
        logger.info(f"Verifying face for email: {email}")
        
        if 'face_image' not in request.files:
            logger.error("No face image provided")
            return jsonify({
                'success': False, 
                'verified': False, 
                'message': 'No image provided'
            }), 400
        
        file = request.files['face_image']
        logger.info(f"Received image file: {file.filename}")
        
        # Step 1: Get student data from database
        student = get_student_by_email(email)
        if not student:
            logger.error(f"Student not found in database: {email}")
            return jsonify({
                'success': True,
                'verified': False,
                'message': 'Student not found'
            })
        
        if not student.get('face_image'):
            logger.error(f"No face image registered for student: {email}")
            return jsonify({
                'success': True,
                'verified': False,
                'message': 'No face enrollment found for student'
            })
        
        logger.info(f"Student found: {student['firstName']} {student['lastName']}")
        logger.info(f"Registered face image: {student['face_image']}")
        
        # Step 2: Get enrolled face encoding from database reference
        enrolled_encoding = get_face_encoding_for_student(student)
        if enrolled_encoding is None:
            return jsonify({
                'success': True,
                'verified': False,
                'message': 'Could not process enrolled face image'
            })
        
        # Step 3: Process uploaded image
        try:
            logger.info("Processing uploaded image...")
            uploaded_image = face_recognition.load_image_file(file.stream)
            uploaded_encodings = face_recognition.face_encodings(uploaded_image)
            
            if len(uploaded_encodings) == 0:
                logger.warning("No face detected in uploaded image")
                return jsonify({
                    'success': True, 
                    'verified': False, 
                    'message': 'No face detected in the image'
                })
            
            if len(uploaded_encodings) > 1:
                logger.warning("Multiple faces detected in uploaded image")
                return jsonify({
                    'success': True, 
                    'verified': False, 
                    'message': 'Multiple faces detected'
                })
            
            uploaded_encoding = uploaded_encodings[0]
            logger.info("Uploaded image processed successfully")
            
        except Exception as e:
            logger.error(f"Error processing uploaded image: {e}")
            return jsonify({
                'success': False, 
                'verified': False, 
                'message': 'Invalid image format'
            }), 400
        
        # Step 4: Compare faces
        try:
            logger.info("Comparing faces...")
            # Compare faces
            matches = face_recognition.compare_faces(
                [enrolled_encoding], 
                uploaded_encoding,
                tolerance=0.6
            )
            
            if matches[0]:
                face_distance = face_recognition.face_distance(
                    [enrolled_encoding], 
                    uploaded_encoding
                )[0]
                
                confidence = (1 - face_distance) * 100
                
                if confidence >= 60:
                    logger.info(f"Face verified: {student['email']} ({confidence:.1f}%)")
                    
                    return jsonify({
                        'success': True,
                        'verified': True,
                        'message': f'Identity verified! (Confidence: {confidence:.1f}%)',
                        'student_id': student['id'],
                        'email': student['email'],
                        'firstname': student['firstName'],
                        'lastname': student['lastName'],
                        'confidence': round(confidence, 2)
                    })
                else:
                    logger.info(f"Face match but low confidence: {student['email']} ({confidence:.1f}%)")
                    return jsonify({
                        'success': True,
                        'verified': False,
                        'message': f'Face matched but confidence too low ({confidence:.1f}%)'
                    })
            else:
                logger.info(f"Face not recognized for: {student['email']}")
                return jsonify({
                    'success': True,
                    'verified': False,
                    'message': 'Face not recognized'
                })
                
        except Exception as e:
            logger.error(f"Error comparing faces: {e}")
            return jsonify({
                'success': False, 
                'verified': False, 
                'message': 'Error during face comparison'
            }), 500
        
    except Exception as e:
        logger.error(f"Verification error: {e}")
        return jsonify({
            'success': False, 
            'verified': False, 
            'message': 'Server error during verification'
        }), 500

@app.route('/check-face-enrollment', methods=['GET'])
def check_face_enrollment():
    """Check if a student has face enrollment"""
    email = request.args.get('email')
    if not email:
        return jsonify({
            'success': False,
            'message': 'Email parameter is required'
        }), 400
    
    student = get_student_by_email(email)
    if student:
        face_file_path = os.path.join(FACE_IMAGES_DIR, student['face_image'])
        file_exists = os.path.exists(face_file_path)
        
        return jsonify({
            'success': True,
            'enrolled': True,
            'file_exists': file_exists,
            'student': student
        })
    else:
        return jsonify({
            'success': True,
            'enrolled': False,
            'message': 'No face enrollment found'
        })

@app.route('/status', methods=['GET'])
def status():
    """Status endpoint"""
    conn = get_db_connection()
    student_count = 0
    enrolled_count = 0
    if conn:
        try:
            cursor = conn.cursor()
            cursor.execute("SELECT COUNT(*) FROM student")
            student_count = cursor.fetchone()[0]
            
            cursor.execute("SELECT COUNT(*) FROM student WHERE face_image IS NOT NULL AND face_image != ''")
            enrolled_count = cursor.fetchone()[0]
            cursor.close()
            conn.close()
        except Exception as e:
            logger.error(f"Error counting students: {e}")
    
    folder_files = len([f for f in os.listdir(FACE_IMAGES_DIR) if os.path.isfile(os.path.join(FACE_IMAGES_DIR, f))]) if os.path.exists(FACE_IMAGES_DIR) else 0
    
    return jsonify({
        'status': 'running',
        'total_students': student_count,
        'students_with_faces': enrolled_count,
        'files_in_face_folder': folder_files,
        'face_images_path': os.path.abspath(FACE_IMAGES_DIR)
    })

if __name__ == '__main__':
    print("🚀 Starting Face Verification API")
    print("🔍 Face Recognition: ACTIVE")
    print("📁 Face images directory:", os.path.abspath(FACE_IMAGES_DIR))
    print("🗄️ Database:", DB_CONFIG['database'])
    print("📋 Available endpoints:")
    print("   - POST http://localhost:5000/verify-face")
    print("   - GET  http://localhost:5000/check-face-enrollment")
    print("   - GET  http://localhost:5000/status")
    print("")
    print("⚡ Press Ctrl+C to stop the server")
    
    app.run(debug=True, host='0.0.0.0', port=5000)