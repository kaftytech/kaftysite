const scriptURL =
  "https://script.google.com/macros/s/AKfycbz7CRL3o6XS7rRQ11CHbSoHlhii6DxnRDH4zTMoqeluzGQ1XtlfHJ18h1hbzdaf4bpS/exec";
const form = document.forms["google-sheet"];
const captchaCanvas = document.getElementById("captchaCanvas");
const refreshCaptchaBtn = document.getElementById("refreshCaptcha");
const captchaInput = document.getElementById("captchaInput");
const formStatus = document.getElementById("formStatus");
const submitBtn = document.getElementById("submitBtn");

let currentCaptcha = "";

function generateFallbackCaptcha() {
  const alphabet = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  let code = "";
  for (let i = 0; i < 6; i++) {
    code += alphabet.charAt(Math.floor(Math.random() * alphabet.length));
  }
  return code;
}

function drawCaptcha(code) {
  if (!captchaCanvas) return;
  const ctx = captchaCanvas.getContext("2d");
  const { width, height } = captchaCanvas;

  ctx.clearRect(0, 0, width, height);
  ctx.fillStyle = "#f1f5f9";
  ctx.fillRect(0, 0, width, height);

  // Interference lines
  for (let i = 0; i < 5; i++) {
    ctx.strokeStyle = i % 2 === 0 ? "rgba(44, 62, 80, 0.25)" : "rgba(230, 126, 34, 0.3)";
    ctx.lineWidth = 1.2;
    ctx.beginPath();
    ctx.moveTo(Math.random() * width, Math.random() * height);
    ctx.lineTo(Math.random() * width, Math.random() * height);
    ctx.stroke();
  }

  // Noise dots
  for (let i = 0; i < 30; i++) {
    ctx.fillStyle = "rgba(30, 41, 59, 0.22)";
    ctx.fillRect(Math.random() * width, Math.random() * height, 1.5, 1.5);
  }

  // Characters
  const colors = ["#1e293b", "#2c3e50", "#c2410c", "#0f766e"];
  const step = (width - 24) / code.length;
  for (let i = 0; i < code.length; i++) {
    ctx.save();
    const x = 14 + i * step + step * 0.35;
    const y = height / 2 + (Math.random() * 8 - 4);
    const angle = (Math.random() - 0.5) * 0.45;
    ctx.translate(x, y);
    ctx.rotate(angle);
    ctx.font = "bold 22px monospace";
    ctx.fillStyle = colors[i % colors.length];
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    ctx.fillText(code[i], 0, 0);
    ctx.restore();
  }
}

async function loadCaptcha() {
  try {
    const res = await fetch("./api/captcha.php", { cache: "no-store" });
    if (!res.ok) throw new Error("Failed to load CAPTCHA");
    const data = await res.json();
    if (!data.code) throw new Error("Invalid CAPTCHA response");
    currentCaptcha = String(data.code).toUpperCase();
  } catch {
    currentCaptcha = generateFallbackCaptcha();
  }
  drawCaptcha(currentCaptcha);
}

function setStatus(message, type) {
  if (!formStatus) return;
  formStatus.textContent = message;
  formStatus.className = "formStatus" + (type ? ` ${type}` : "");
}

if (refreshCaptchaBtn) {
  refreshCaptchaBtn.addEventListener("click", () => {
    if (captchaInput) captchaInput.value = "";
    loadCaptcha();
  });
}

if (form) {
  loadCaptcha();

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    setStatus("", "");

    const enteredCaptcha = captchaInput ? captchaInput.value.trim().toUpperCase() : "";
    if (!enteredCaptcha || enteredCaptcha !== currentCaptcha) {
      setStatus("Invalid CAPTCHA code. Please try again.", "error");
      if (captchaInput) {
        captchaInput.value = "";
        captchaInput.focus();
      }
      await loadCaptcha();
      return;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = "Sending...";
    }

    try {
      if (window.location.protocol === "file:") {
        throw new Error("Please open this site through a PHP server (e.g. php -S localhost:8000), not as a local file.");
      }

      const formData = new FormData(form);
      const response = await fetch("./api/contact.php", {
        method: "POST",
        body: formData,
        credentials: "same-origin",
      });

      const contentType = response.headers.get("content-type") || "";
      if (!contentType.includes("application/json")) {
        throw new Error("PHP backend is not running. Start a PHP server (e.g. php -S localhost:8000) or deploy to Apache/cPanel.");
      }

      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Unable to send your message.");
      }

      // Mirror submission to Google Sheets without blocking user feedback
      fetch(scriptURL, { method: "POST", body: formData }).catch(() => {});

      form.reset();
      setStatus(result.message || "Thanks for contacting us! We will reach out soon.", "success");
    } catch (error) {
      const msg = error instanceof TypeError
        ? "Cannot reach ./api/contact.php. Run this site on a PHP server (e.g. php -S localhost:8000) instead of file:// or Live Server."
        : (error.message || "Something went wrong. Please try again.");
      setStatus(msg, "error");
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = "Send";
      }
      await loadCaptcha();
    }
  });
}

window.addEventListener("load", () => {
  document.getElementsByClassName("topLoders")[0].style.display = "none";
  document.getElementsByClassName("homeContainer")[0].style.display = "block";
});
