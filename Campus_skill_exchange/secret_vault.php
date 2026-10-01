<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Secret Vault — Hand Recognition</title>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700;900&family=Plus+Jakarta+Sans:wght@500;700&display=swap" rel="stylesheet">

<!-- MediaPipe Hand Tracking Libraries -->
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/hands/hands.js" crossorigin="anonymous"></script>

<style>
:root {
  --cyan: #00f2fe;
  --purple: #7928ca;
  --bg-dark: #02040a;
}

* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
body { width: 100vw; height: 100vh; background: var(--bg-dark); color: #fff; display: flex; justify-content: center; align-items: center; overflow: hidden; }

.vault-card {
  width: min(550px, 92vw);
  background: rgba(7, 11, 22, 0.9);
  border: 1px solid rgba(0, 242, 254, 0.3);
  border-radius: 24px;
  padding: 30px;
  text-align: center;
  box-shadow: 0 0 50px rgba(0, 242, 254, 0.15);
  position: relative;
}

h2 { font: 900 22px Orbitron; color: var(--cyan); letter-spacing: 2px; margin-bottom: 6px; }
p.sub { font-size: 13px; color: #64748b; margin-bottom: 20px; }

.scanner-box {
  position: relative;
  width: 100%;
  height: 300px;
  border-radius: 16px;
  overflow: hidden;
  border: 2px solid rgba(0, 242, 254, 0.4);
  background: #000;
}

video { display: none; }
canvas { width: 100%; height: 100%; transform: scaleX(-1); }

.laser-grid {
  position: absolute;
  inset: 0;
  background: linear-gradient(rgba(0, 242, 254, 0.1) 1px, transparent 1px), linear-gradient(90deg, rgba(0, 242, 254, 0.1) 1px, transparent 1px);
  background-size: 20px 20px;
  pointer-events: none;
}

#statusText {
  margin-top: 18px;
  font: 800 13px Orbitron;
  letter-spacing: 1.5px;
  color: var(--cyan);
}

.secret-content {
  display: none;
  margin-top: 20px;
  padding: 20px;
  background: rgba(0, 242, 254, 0.05);
  border: 1px solid var(--cyan);
  border-radius: 12px;
}
</style>
</head>
<body>

<div class="vault-card">
  <h2>SECRET VAULT NODE</h2>
  <p class="sub">SHOW OPEN PALM (✋) TO UNLOCK</p>

  <div class="scanner-box">
    <div class="laser-grid"></div>
    <video id="webcam"></video>
    <canvas id="outputCanvas"></canvas>
  </div>

  <div id="statusText">INITIALIZING HAND TRACKER...</div>

  <!-- Locked Content -->
  <div class="secret-content" id="secretBox">
    <h3 style="color: #00ff88; font-family: Orbitron;">🔓 ACCESS GRANTED</h3>
    <p style="margin-top: 8px; font-size: 14px;">Welcome to the Hidden Skill Network Node!</p>
  </div>
</div>

<script>
const video = document.getElementById('webcam');
const canvas = document.getElementById('outputCanvas');
const ctx = canvas.getContext('2d');
const statusText = document.getElementById('statusText');
const secretBox = document.getElementById('secretBox');

let isUnlocked = false;

function onResults(results) {
  canvas.width = video.videoWidth;
  canvas.height = video.videoHeight;

  ctx.save();
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  ctx.drawImage(results.image, 0, 0, canvas.width, canvas.height);

  if (results.multiHandLandmarks && results.multiHandLandmarks.length > 0) {
    for (const landmarks of results.multiHandLandmarks) {
      // Draw Skeleton Lines
      drawConnectors(ctx, landmarks, HAND_CONNECTIONS, {color: '#00f2fe', lineWidth: 3});
      drawLandmarks(ctx, landmarks, {color: '#7928ca', lineWidth: 1, radius: 4});

      // Simple Gesture Detection (Open Palm Check)
      const isOpenPalm = landmarks[8].y < landmarks[6].y && 
                         landmarks[12].y < landmarks[10].y && 
                         landmarks[16].y < landmarks[14].y && 
                         landmarks[20].y < landmarks[18].y;

      if (isOpenPalm && !isUnlocked) {
        isUnlocked = true;
        statusText.textContent = "PALM VERIFIED: ACCESS GRANTED!";
        statusText.style.color = "#00ff88";
        secretBox.style.display = "block";
      }
    }
  } else if (!isUnlocked) {
    statusText.textContent = "SEARCHING FOR HAND GESTURE...";
    statusText.style.color = "#00f2fe";
  }
  ctx.restore();
}

const hands = new Hands({
  locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/hands/${file}`
});

hands.setOptions({
  maxNumHands: 1,
  modelComplexity: 1,
  minDetectionConfidence: 0.7,
  minTrackingConfidence: 0.7
});

hands.onResults(onResults);

const camera = new Camera(video, {
  onFrame: async () => {
    await hands.send({image: video});
  },
  width: 640,
  height: 480
});

camera.start().then(() => {
  statusText.textContent = "CAMERA READY: SHOW OPEN PALM ✋";
});
</script>

</body>
</html>