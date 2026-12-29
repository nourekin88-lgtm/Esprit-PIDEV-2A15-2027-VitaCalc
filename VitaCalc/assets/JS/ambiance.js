(() => {
    const canvas = document.querySelector('.ambient-dots');
    const dots = canvas?.getContext('2d');
    if (!dots) return;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let width;
    let height;
    let particles;
    let frame;
    let previousTime;

    function random(min, max) {
        return min + Math.random() * (max - min);
    }

    function wrap(value, size) {
        const margin = 4;
        return value < -margin ? size + margin : value > size + margin ? -margin : value;
    }

    function draw(time) {
        const elapsed = previousTime === undefined ? 0 : Math.min((time - previousTime) / 1000, 0.04);
        previousTime = time;
        dots.clearRect(0, 0, width, height);
        for (const particle of particles) {
            if (Math.random() < elapsed * 0.8) particle.turn = random(-1.3, 1.3);
            particle.angle += particle.turn * elapsed;
            particle.x = wrap(particle.x + Math.cos(particle.angle) * particle.speed * elapsed, width);
            particle.y = wrap(particle.y + Math.sin(particle.angle) * particle.speed * elapsed, height);
            dots.beginPath();
            dots.fillStyle = '#174d33';
            dots.globalAlpha = particle.opacity;
            dots.arc(particle.x, particle.y, particle.radius, 0, Math.PI * 2);
            dots.fill();
        }
        if (!reduceMotion.matches) frame = requestAnimationFrame(draw);
    }

    function refreshDots() {
        cancelAnimationFrame(frame);
        previousTime = undefined;
        width = canvas.clientWidth;
        height = canvas.clientHeight;
        const scale = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        dots.setTransform(scale, 0, 0, scale, 0, 0);
        const count = Math.min(18, Math.max(4, Math.round(width * height / 60000)));
        particles = Array.from({ length: count }, () => ({
            x: random(0, width), y: random(0, height), angle: random(0, Math.PI * 2),
            radius: random(1.2, 3.1), opacity: random(0.32, 0.62),
            speed: random(12, 30), turn: random(-1, 1),
        }));
        draw(performance.now());
    }

    window.addEventListener('resize', refreshDots);
    reduceMotion.addEventListener('change', refreshDots);
    refreshDots();
})();
