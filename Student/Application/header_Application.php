<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Votex Application</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css">
</head>
<body>
    
    <style>
    * {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
  display: flex;
  background: linear-gradient(135deg, #f5f7ff 0%, #e8eaf6 100%);
  min-height: 100vh;
}

aside {
  background: linear-gradient(180deg, #1a237e 0%, #283593 100%);
  color: white;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 20px 0;
  position: sticky;
  top: 0;
  height: 101vh;
  overflow-y: auto;
  width: 270px;
  box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
  transition: left 0.3s ease;
}

aside > div {
  padding: 0 30px;
}

aside a {
  display: block;
  color: white;
  text-decoration: none;
  padding: 12px 15px;
  margin: 5px 0;
  border-radius: 8px;
  transition: all 0.3s;
  position: relative;
  overflow: hidden;
}

aside a:hover, aside a.active {
  background: rgba(255, 255, 255, 0.15);
  transform: translateX(5px);
}

aside a::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  height: 100%;
  width: 3px;
  background: #ffc107;
  transform: scaleY(0);
  transition: transform 0.3s;
}

aside a.active::before {
  transform: scaleY(1);
}

aside a i {
  margin-right: 10px;
  width: 20px;
  text-align: center;
}

/* ===== MAIN CONTENT WITH TRANSITIONS ===== */
main {
  flex: 1;
  padding: 30px;
  overflow-y: auto;
  opacity: 0;
  transform: translateY(20px);
  animation: fadeInUp 0.6s ease forwards;
}

@keyframes fadeInUp {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Stagger animations for main content */
h1 {
  color: #1a237e;
  margin-bottom: 20px;
  font-size: 28px;
  opacity: 0;
  transform: translateY(-20px);
  animation: slideInDown 0.5s ease 0.2s forwards;
}

.form-type-selector {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin-bottom: 20px;
  opacity: 0;
  transform: translateY(10px);
  animation: fadeInUp 0.5s ease 0.3s forwards;
}

.form-section {
  display: none;
  opacity: 0;
  transform: translateY(20px);
  transition: opacity 0.3s ease, transform 0.3s ease;
}

.form-section.active {
  display: block;
  opacity: 1;
  transform: translateY(0);
}

/* Additional animation keyframes */
@keyframes slideInDown {
  from {
    opacity: 0;
    transform: translateY(-30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes slideInLeft {
  from {
    opacity: 0;
    transform: translateX(-30px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(30px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

h2 {
  color: #3949ab;
  margin-bottom: 20px;
  font-size: 22px;
  opacity: 0;
  transform: translateX(-20px);
  animation: slideInLeft 0.5s ease 0.4s forwards;
}

h3 {
  color: #3949ab;
  margin-bottom: 15px;
  font-size: 18px;
}

form {
  background: white;
  padding: 25px;
  border-radius: 8px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  max-width: 700px;
  margin: 0 auto;
  transition: transform 0.3s ease;
  opacity: 0;
  transform: translateY(20px);
  animation: fadeInUp 0.6s ease 0.5s forwards;
}

form:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

/* Stagger animations for form elements */
form h2 {
  opacity: 0;
  transform: translateY(-10px);
  animation: slideInDown 0.5s ease 0.6s forwards;
}

label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
  color: #333;
  opacity: 0;
  transform: translateX(-10px);
  animation: slideInLeft 0.4s ease forwards;
}

/* Stagger labels */
form label:nth-child(1) { animation-delay: 0.7s; }
form label:nth-child(2) { animation-delay: 0.75s; }
form label:nth-child(3) { animation-delay: 0.8s; }
form label:nth-child(4) { animation-delay: 0.85s; }

input, select, textarea {
  width: 100%;
  padding: 12px;
  margin-bottom: 1.2rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 16px;
  opacity: 0;
  transform: translateX(10px);
  animation: slideInRight 0.4s ease forwards;
}

/* Stagger inputs */
input:nth-child(1) { animation-delay: 0.7s; }
input:nth-child(2) { animation-delay: 0.75s; }
select:nth-child(1) { animation-delay: 0.8s; }
select:nth-child(2) { animation-delay: 0.85s; }

textarea {
  min-height: 100px;
  resize: vertical;
}

.form-row {
  display: flex;
  gap: 20px;
  opacity: 0;
  transform: translateY(10px);
  animation: fadeInUp 0.5s ease 0.8s forwards;
}

.form-row > div {
  flex: 1;
}

button {
  background: #3f51b5;
  color: white;
  border: none;
  padding: 12px 25px;
  border-radius: 5px;
  cursor: pointer;
  font-size: 16px;
  font-weight: 500;
  transition: all 0.3s ease;
}

button:hover {
  background: #303f9f;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

button:disabled {
  background: #9e9e9e;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

/* ===== FORM TYPE SELECTOR ===== */
.form-type-selector {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin-bottom: 20px;
}

.form-type-btn {
  padding: 10px 20px;
  border: 2px solid #3f51b5;
  background: white;
  color: #3f51b5;
  border-radius: 5px;
  cursor: pointer;
  font-weight: bold;
  transition: all 0.3s ease;
}

.form-type-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.form-type-btn.active {
  background: #3f51b5;
  color: white;
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.form-type-btn:disabled {
  border-color: #9e9e9e;
  color: #9e9e9e;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.cancel-btn {
  background: #f44336;
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 5px;
  cursor: pointer;
  margin-right: 10px;
  transition: all 0.3s ease;
}

.cancel-btn:hover {
  background: #d32f2f;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(244, 67, 54, 0.3);
}

.buttons-container {
  display: flex;
  justify-content: center;
  margin-top: 20px;
  opacity: 0;
  transform: translateY(20px);
  animation: fadeInUp 0.5s ease 0.9s forwards;
}

/* ===== IMAGE UPLOAD ===== */
.image-upload-container {
  margin: 20px 0;
  text-align: center;
  opacity: 0;
  transform: translateY(10px);
  animation: fadeInUp 0.5s ease 0.7s forwards;
}

.image-upload-label {
  display: block;
  font-size: 0.95rem;
  margin-bottom: 0.25rem;
  color: #3a3a3a;
  text-align: left;
}

.image-upload-box {
  border: 2px dashed #e5e7eb;
  border-radius: 8px;
  padding: 20px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
}

.image-upload-box:hover {
  border-color: #3f51b5;
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.image-upload-box i {
  font-size: 2rem;
  color: #9ca3af;
  margin-bottom: 10px;
}

.image-upload-box p {
  margin: 5px 0;
  color: #6b7280;
  font-size: 0.875rem;
}

.image-preview {
  margin-top: 15px;
  display: none;
  max-width: 200px;
  margin-left: auto;
  margin-right: auto;
  position: relative;
  opacity: 0;
  transform: scale(0.8);
  animation: scaleIn 0.3s ease forwards;
}

@keyframes scaleIn {
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.image-preview img {
  max-width: 100%;
  max-height: 200px;
  border-radius: 4px;
}

.remove-image {
  display: block;
  margin-top: 5px;
  color: #f44336;
  cursor: pointer;
  font-size: 0.75rem;
  text-decoration: underline;
  transition: color 0.3s ease;
}

.remove-image:hover {
  color: #d32f2f;
}

/* ===== RESPONSE MESSAGE ===== */
.response-message {
  padding: 15px;
  border-radius: 5px;
  margin-bottom: 20px;
  text-align: center;
  font-weight: 500;
  opacity: 0;
  transform: translateY(-10px);
  animation: slideInDown 0.5s ease 0.3s forwards;
}

.response-success {
  background: #dff0d8;
  color: #3c763d;
  border: 1px solid #d6e9c6;
}

.response-error {
  background: #f2dede;
  color: #a94442;
  border: 1px solid #ebccd1;
}

/* ===== MODAL ===== */
.modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 1000;
  justify-content: center;
  align-items: center;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.modal.show {
  opacity: 1;
}

.modal-content {
  background-color: white;
  padding: 25px;
  border-radius: 8px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
  max-width: 500px;
  width: 90%;
  text-align: center;
  transform: scale(0.9) translateY(20px);
  opacity: 0;
  transition: all 0.3s ease;
}

.modal.show .modal-content {
  transform: scale(1) translateY(0);
  opacity: 1;
}

.modal-buttons {
  margin-top: 20px;
  display: flex;
  justify-content: center;
  gap: 15px;
}

.modal-btn {
  padding: 10px 20px;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.3s ease;
}

.modal-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.modal-btn-primary {
  background-color: #3f51b5;
  color: white;
}

.modal-btn-secondary {
  background-color: #f44336;
  color: white;
}

.loading {
  opacity: 0.7;
  pointer-events: none;
}

/* ===== ALREADY SUBMITTED ===== */
.already-submitted {
  text-align: center;
  padding: 40px;
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  max-width: 700px;
  margin: 0 auto;
  opacity: 0;
  transform: translateY(20px);
  animation: fadeInUp 0.6s ease 0.5s forwards;
}

.already-submitted i {
  font-size: 64px;
  color: #4caf50;
  margin-bottom: 20px;
  opacity: 0;
  transform: scale(0.8);
  animation: scaleIn 0.6s ease 0.7s forwards;
}

.already-submitted h2 {
  color: #1a237e;
  margin-bottom: 15px;
  opacity: 0;
  transform: translateY(-10px);
  animation: slideInDown 0.5s ease 0.8s forwards;
}

.already-submitted p {
  color: #666;
  margin-bottom: 20px;
  opacity: 0;
  transform: translateY(10px);
  animation: fadeInUp 0.5s ease 0.9s forwards;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
  .form-row {
    flex-direction: column;
    gap: 0;
  }
  
  .buttons-container {
    flex-direction: column;
    gap: 10px;
  }
  
  .cancel-btn {
    margin-right: 0;
  }
  
  /* Mobile animations */
  main {
    animation-duration: 0.4s;
    transform: translateY(10px);
  }
  
  h1, h2, .form-type-selector, form, .already-submitted {
    animation-duration: 0.4s;
  }
  
  .form-section {
    transform: translateY(15px);
  }
}

/* === Responsive Hamburger Menu === */
.hamburger {
  display: none;
  position: sticky;
  top: 0px;
  left: 15px;
  font-size: 28px;
  background: #1a237e;
  color: white;
  padding: 8px 12px;
  border-radius: 0px 0px 5px 5px;
  cursor: pointer;
  z-index: 1100;
  transition: all 0.3s ease;
}

.hamburger:hover {
  background: #1a237e;
  transform: translateY(-1px);
}

/* Show hamburger on small screens */
@media (max-width: 768px) {
  .hamburger {
    display: block;
  }

  body {
    flex-direction: column;
  }

  aside {
    position: fixed;
    top: 0;
    left: -250px;
    width: 250px;
    height: 100%;
    transition: left 0.3s ease;
    z-index: 1000;
  }

  aside.active {
    left: 0;
  }

  main {
    margin-top: 60px;
    padding: 20px;
  }
}

/* Separate top and bottom sections inside sidebar */
aside {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

/* Ensure the bottom part (settings/logout) sticks to bottom on mobile */
@media (max-width: 768px) {
  aside {
    padding-top: 60px; /* space for header area */
  }

  aside > div:first-child {
    flex-grow: 1; /* pushes bottom section to bottom */
  }

  aside > div:last-child {
    border-top: 1px solid rgba(255,255,255,0.2);
    padding-top: 10px;
    margin-top: auto;
  }

  /* Style tweaks for nav links */
  aside nav a {
    display: flex;
    align-items: center;
  }

  /* Optional: nicer look for mobile sidebar */
  aside.active {
    box-shadow: 3px 0 10px rgba(0,0,0,0.3);
  }
}

/* Reduced motion support for accessibility */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
  
  main,
  h1, h2, h3,
  .form-type-selector,
  .form-section,
  form,
  .image-upload-container,
  .response-message,
  .already-submitted,
  .buttons-container,
  .modal,
  .modal-content {
    opacity: 1;
    transform: none;
    animation: none;
  }
  
  button:hover,
  .form-type-btn:hover,
  .cancel-btn:hover,
  .modal-btn:hover,
  .image-upload-box:hover {
    transform: none;
  }
}

/* Smooth transitions for hover effects */
button,
.form-type-btn,
.cancel-btn,
.modal-btn,
.image-upload-box,
.remove-image,
form {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
    </style>
    
      <div class="hamburger" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
  </div>

  
<aside>
  <div>
    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 3rem;">
  <img src="../../LOGO/sec-logo.png" alt="SEC Logo" style="height:48px;width:auto;">
  <span style="color: white; font-weight: bold; font-size: 16px;">VOTEX</span>
  </div>
    <nav>
      <a href="../Dashboard Student/dashboard_Student.php"><i class="fas fa-home"></i> Dashboard</a>
      <a href="../Partylist/partylist.php"><i class="fas fa-users"></i> Candidates</a>
      <a href="#" class="active"><i class="fas fa-file-alt"></i> Application</a>
      <a href="../Result Student/result_Student.php"><i class="fas fa-chart-bar"></i> Results</a>
    </nav>
  </div>
  <div>
    <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
    <a href="studentlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</aside>