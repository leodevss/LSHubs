// iOS Safari won't apply :active/:hover to <a> and other elements on tap
// unless something is listening for touch events -- this no-op listener is
// the standard workaround, needed for the Hub Digital button press feedback
// to actually show up on iPhones.
document.addEventListener('touchstart', function () {}, { passive: true });
