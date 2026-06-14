import { initializeApp } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-app.js";
import { gettAuth ,GoogleAuthProvider ,signInWithPopup } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-auth.js";

const firebaseConfig = {
    apiKey: "AIzaSyDfos2AEVEAKt6x4G4rI3fAT0krM8QPyWc",
    authDomain: "login-e7e0c.firebaseapp.com",
    projectId: "login-e7e0c",
    storageBucket: "login-e7e0c.firebasestorage.app",
    messagingSenderId: "1024207487596",
    appId: "1:1024207487596:web:674ee0ec6de42586aa0e49"
  };


  const app = initializeApp(firebaseConfig);
  const auth = gettAuth(app);
  auth.languageCode = 'en'
  const provider = new GoogleAuthProvider();

  const googleLogin = document.getElementById("google-login-btn");
  googleLogin.addEventListener("click", function() {
  signInWithPopup(auth, provider)
  .then((result) => {
    const credential = GoogleAuthProvider.credentialFromResult(result);
    const user = result.user;
    console.log(user);
    window.location.href = "../dashboard.html";

  }).catch((error) => {
    const errorCode = error.code;
    const errorMessage = error.message;
  });

  });