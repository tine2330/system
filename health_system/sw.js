function triggerAlarm() {
    const alertSound = document.getElementById('alertSound');
    // Start the looping sound
    
    // Show the flashing siren overlay
    const overlay = document.getElementById('emergencyOverlay');
    overlay.style.display = 'flex'; 
}

function stopSiren() {
    const alertSound = document.getElementById('alertSound');
    alertSound.pause();
    alertSound.currentTime = 0;
    document.getElementById('emergencyOverlay').style.display = 'none';
    location.reload(); 
}